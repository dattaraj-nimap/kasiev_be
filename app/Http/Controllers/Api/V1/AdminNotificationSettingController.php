<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\DynamicEventNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminNotificationSettingController extends Controller
{
    public function index(): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();
        NotificationSetting::seedForOrganisation((int) $organisation->getKey());

        $settings = NotificationSetting::query()
            ->where('organisation_id', $organisation->getKey())
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => [
                'settings' => $settings,
                'recipient_scope_options' => [
                    ['value' => 'superadmin_review_team', 'label' => 'Superadmin / review team'],
                    ['value' => 'applicant', 'label' => 'Applicant'],
                    ['value' => 'agency_and_superadmin', 'label' => 'Reviewing agency / Superadmin'],
                    ['value' => 'driver_and_submitting_agency', 'label' => 'Driver & submitting agency'],
                    ['value' => 'driver', 'label' => 'Driver only'],
                    ['value' => 'affected_user_and_agency_admin', 'label' => 'Affected user & agency admin'],
                    ['value' => 'driver_and_agency_staff', 'label' => 'Driver & agency staff'],
                    ['value' => 'driver_and_agency_collections', 'label' => 'Driver & agency collection staff'],
                    ['value' => 'driver_and_agency_finance', 'label' => 'Driver & agency finance staff'],
                    ['value' => 'agency_collections', 'label' => 'Agency collection staff'],
                    ['value' => 'superadmin_and_support_officers', 'label' => 'Superadmin & Support Officers'],
                    ['value' => 'assigned_support_officer', 'label' => 'Assigned Support Officer'],
                    ['value' => 'requester_and_assigned_officer', 'label' => 'Requester & assigned officer'],
                    ['value' => 'agency_and_review_team', 'label' => 'Agency & reviewing team'],
                    ['value' => 'agency_requester', 'label' => 'Agency requester'],
                    ['value' => 'assigned_reviewer', 'label' => 'Assigned reviewer / team'],
                    ['value' => 'submitting_person_or_agency', 'label' => 'Submitting person or agency'],
                ],
            ],
        ]);
    }

    public function updateBulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.id' => ['required', 'integer', 'exists:notification_settings,id'],
            'settings.*.is_inapp_enabled' => ['required', 'boolean'],
            'settings.*.is_email_enabled' => ['required', 'boolean'],
            'settings.*.is_sms_enabled' => ['sometimes', 'boolean'],
            'settings.*.recipient_scope' => ['required', 'string', 'max:80'],
            'settings.*.custom_emails' => ['nullable', 'string', 'max:1000'],
            'settings.*.inapp_title_template' => ['nullable', 'string', 'max:200'],
            'settings.*.inapp_body_template' => ['nullable', 'string', 'max:2000'],
            'settings.*.email_subject_template' => ['nullable', 'string', 'max:200'],
            'settings.*.email_body_template' => ['nullable', 'string', 'max:5000'],
            'settings.*.sms_body_template' => ['nullable', 'string', 'max:500'],
            'settings.*.placeholders' => ['nullable', 'array'],
            'settings.*.placeholders.*' => ['string', 'max:80'],
        ]);

        $organisation = Organisation::query()->firstOrFail();
        $updated = 0;

        foreach ($validated['settings'] as $item) {
            $row = NotificationSetting::query()
                ->where('organisation_id', $organisation->getKey())
                ->whereKey($item['id'])
                ->first();

            if (!$row) {
                continue;
            }

            $row->update([
                'is_inapp_enabled' => (bool) $item['is_inapp_enabled'],
                'is_email_enabled' => (bool) $item['is_email_enabled'],
                'is_sms_enabled' => (bool) ($item['is_sms_enabled'] ?? $row->is_sms_enabled),
                'recipient_scope' => $item['recipient_scope'],
                'custom_emails' => $item['custom_emails'] ?? null,
                'inapp_title_template' => $item['inapp_title_template'] ?? $row->inapp_title_template,
                'inapp_body_template' => $item['inapp_body_template'] ?? $row->inapp_body_template,
                'email_subject_template' => $item['email_subject_template'] ?? $row->email_subject_template,
                'email_body_template' => $item['email_body_template'] ?? $row->email_body_template,
                'sms_body_template' => $item['sms_body_template'] ?? $row->sms_body_template,
                'placeholders' => $item['placeholders'] ?? $row->placeholders,
            ]);
            $updated++;
        }

        return response()->json([
            'message' => $updated === 1 ? 'Template updated.' : 'Notification settings saved.',
            'data' => NotificationSetting::query()
                ->where('organisation_id', $organisation->getKey())
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function resetDefaults(): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();

        foreach (NotificationSetting::defaultPresets() as $preset) {
            NotificationSetting::query()->updateOrCreate(
                [
                    'organisation_id' => $organisation->getKey(),
                    'event_key' => $preset['event_key'],
                ],
                $preset + ['organisation_id' => $organisation->getKey()]
            );
        }

        return response()->json([
            'message' => 'All notification settings reset to defaults.',
            'data' => NotificationSetting::query()
                ->where('organisation_id', $organisation->getKey())
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function sendTest(Request $request, int $id): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();
        $setting = NotificationSetting::query()
            ->where('organisation_id', $organisation->getKey())
            ->findOrFail($id);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $channels = [];
        if ($setting->is_inapp_enabled || $setting->is_email_enabled) {
            $channels[] = 'database';
        }
        if ($setting->is_email_enabled) {
            $channels[] = 'mail';
        }

        if ($channels === []) {
            return response()->json(['message' => 'Enable In-App or Email for this event before sending a test.'], 422);
        }

        $sample = [
            '{agency_name}' => 'Arusha Green Rides Ltd',
            '{application_code}' => 'AGT-001',
            '{email}' => $user->email,
            '{applicant_name}' => $user->name,
            '{decision}' => 'approved',
            '{decision_note}' => 'All required documents verified.',
            '{driver_name}' => 'Juma Amani',
            '{driver_code}' => 'DRV-001',
            '{enrollment_code}' => 'ENR-123456',
            '{enrollment_url}' => url('/driver-enrollment.php'),
            '{user_name}' => $user->name,
            '{role_name}' => 'Agent Staff',
            '{action_label}' => 'Account created',
            '{lease_number}' => 'LEASE-001',
            '{vehicle}' => 'T517EBN · MM Cargo E3',
            '{amount}' => '700,000',
            '{installment_number}' => '1',
            '{due_date}' => now()->addDays(2)->format('d-M-Y'),
            '{reference}' => 'PAY-2026-001',
            '{review_note}' => 'Confirmed.',
            '{topic}' => 'Battery / Charging',
            '{message}' => 'Sample support request message.',
            '{ticket_code}' => 'SUP-000001',
            '{ticket_name}' => 'Charging station inquiry',
            '{assignee_name}' => $user->name,
            '{status}' => 'resolved',
            '{resolution_note}' => 'Resolved by support.',
            '{quotation_number}' => 'QTN-001',
            '{record_type}' => 'Vehicle handover',
            '{record_code}' => 'HND-001',
        ];

        $subject = strtr((string) ($setting->email_subject_template ?: $setting->event_name), $sample);
        $emailBody = strtr((string) ($setting->email_body_template ?: $setting->event_name), $sample);

        $user->notify(new DynamicEventNotification(
            $channels,
            $setting->event_key,
            $subject,
            $emailBody,
            $subject,
            $emailBody,
        ));

        return response()->json([
            'message' => 'Test email dispatched to ' . $user->email . '.',
        ]);
    }
}

