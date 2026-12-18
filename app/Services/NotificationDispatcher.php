<?php

namespace App\Services;

use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\DynamicEventNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class NotificationDispatcher
{
    /**
     * @param array<string, scalar|null> $data
     * @param array{
     *   agency_id?: int|null,
     *   users?: iterable<User>,
     *   emails?: iterable<string>,
     *   action_url?: string|null
     * } $targets
     */
    public static function send(string $eventKey, int $organisationId, array $data = [], array $targets = []): void
    {
        try {
            if (! NotificationSetting::query()->where('organisation_id', $organisationId)->exists()) {
                NotificationSetting::seedForOrganisation($organisationId);
            }

            $setting = NotificationSetting::query()
                ->where('organisation_id', $organisationId)
                ->where('event_key', $eventKey)
                ->first();

            if (! $setting) {
                return;
            }

            $channels = [];
            if ($setting->is_inapp_enabled || $setting->is_email_enabled) {
                $channels[] = 'database';
            }
            if ($setting->is_email_enabled) {
                $channels[] = 'mail';
            }
            if ($channels === []) {
                return;
            }

            $organisation = \App\Models\Organisation::query()->find($organisationId);
            $mergedData = array_merge([
                'date' => now()->format('d-M-Y'),
                'organisation_name' => $organisation?->name ?? 'ENERSCI',
            ], $data);

            $inappTitle = self::interpolate($setting->inapp_title_template ?: $setting->event_name, $mergedData);
            $inappBody = self::interpolate($setting->inapp_body_template ?: $setting->event_name, $mergedData);
            $emailSubject = self::interpolate($setting->email_subject_template ?: $inappTitle, $mergedData);
            $emailBody = self::interpolate($setting->email_body_template ?: $inappBody, $mergedData);
            $actionUrl = $targets['action_url'] ?? null;

            $users = self::resolveUsers($setting, $organisationId, $targets);
            foreach ($users as $user) {
                $user->notify(new DynamicEventNotification(
                    $channels,
                    $eventKey,
                    $inappTitle,
                    $inappBody,
                    $emailSubject,
                    $emailBody,
                    $actionUrl
                ));
            }

            if ($setting->is_email_enabled) {
                $userEmails = $users->pluck('email')->filter()->map(fn ($e) => strtolower((string) $e))->all();
                $extraEmails = collect($targets['emails'] ?? [])
                    ->merge(self::parseCustomEmails($setting->custom_emails))
                    ->map(fn ($e) => trim((string) $e))
                    ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
                    ->reject(fn ($e) => in_array(strtolower($e), $userEmails, true))
                    ->unique();

                foreach ($extraEmails as $email) {
                    Notification::route('mail', $email)->notify(new DynamicEventNotification(
                        ['mail'],
                        $eventKey,
                        $inappTitle,
                        $inappBody,
                        $emailSubject,
                        $emailBody,
                        $actionUrl
                    ));
                }
            }
        } catch (\Throwable) {
            // Never fail core business operations due to notification/SMTP issues.
        }
    }

    /**
     * @param array<string, scalar|null> $data
     */
    private static function interpolate(string $template, array $data): string
    {
        $replace = [];
        foreach ($data as $key => $value) {
            $token = str_starts_with((string) $key, '{') ? (string) $key : '{' . $key . '}';
            $replace[$token] = trim((string) ($value ?? ''));
        }

        return trim(strtr($template, $replace));
    }

    /**
     * @param array{agency_id?: int|null, users?: iterable<User>} $targets
     * @return Collection<int, User>
     */
    private static function resolveUsers(NotificationSetting $setting, int $organisationId, array $targets): Collection
    {
        $users = collect($targets['users'] ?? [])->filter(fn ($u) => $u instanceof User);
        $agencyId = isset($targets['agency_id']) ? (int) $targets['agency_id'] : null;

        $roleSlugs = match ($setting->recipient_scope) {
            'superadmin_review_team' => ['superadmin', 'management', 'verification-officer', 'sales-officer'],
            'superadmin_and_support_officers' => ['superadmin', 'support-officer'],
            'agency_and_superadmin' => ['superadmin', 'agency-admin', 'agency-staff'],
            'agency_staff', 'driver_and_agency_staff', 'agency_collections', 'driver_and_agency_collections', 'driver_and_agency_finance', 'agency_requester' => ['agency-admin', 'agency-staff'],
            'affected_user_and_agency_admin' => ['agency-admin'],
            'assigned_reviewer', 'agency_and_review_team' => ['superadmin', 'verification-officer', 'sales-officer', 'agency-admin'],
            default => [],
        };

        if ($roleSlugs !== []) {
            $orgSlugs = array_values(array_intersect($roleSlugs, ['superadmin', 'management', 'verification-officer', 'sales-officer', 'support-officer', 'finance-officer', 'fleet-supervisor', 'auditor']));
            $agencySlugs = array_values(array_intersect($roleSlugs, ['agency-admin', 'agency-staff']));

            if ($orgSlugs !== []) {
                $orgUsers = User::query()
                    ->where('status', 'active')
                    ->whereHas('memberships', fn ($q) => $q
                        ->where('organisation_id', $organisationId)
                        ->where('status', 'active')
                        ->whereNull('agency_id')
                        ->whereHas('roles', fn ($rq) => $rq->whereIn('slug', $orgSlugs)))
                    ->get();
                $users = $users->merge($orgUsers);
            }

            if ($agencySlugs !== [] && $agencyId) {
                $agencyUsers = User::query()
                    ->where('status', 'active')
                    ->whereHas('memberships', fn ($q) => $q
                        ->where('organisation_id', $organisationId)
                        ->where('agency_id', $agencyId)
                        ->where('status', 'active')
                        ->whereHas('roles', fn ($rq) => $rq->whereIn('slug', $agencySlugs)))
                    ->get();
                $users = $users->merge($agencyUsers);
            }
        }

        return $users->unique('id')->values();
    }

    /** @return list<string> */
    private static function parseCustomEmails(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', $raw) ?: [])));
    }
}

