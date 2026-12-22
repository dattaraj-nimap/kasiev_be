<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClaimWorkspaceUserInvitationRequest;
use App\Models\Agency;
use App\Models\Membership;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceUserInvitation;
use App\Notifications\StaffAccountInvitationNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WorkspaceUserInvitationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);
        $membership = $actor->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn (Builder $query) => $query->where('code', 'manage_agency_users'))
            ->with('agency')
            ->first();
        $agency = $membership?->agency;
        abort_unless($agency instanceof Agency && $agency->status === 'active', 403, 'An active agency account with staff management permission is required.');

        $values = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'lastName' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['agent-manager', 'collection-agent'])],
            'region' => ['required', 'string', 'max:150', Rule::exists('regions', 'name')->where('active', true)],
            'contact' => ['nullable', 'string', 'max:30'],
            'employeeId' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:150'],
            'jobTitle' => ['nullable', 'string', 'max:150'],
            'branch' => ['nullable', 'string', 'max:150'],
            'manager' => ['nullable', 'string', 'max:150'],
            'timezone' => ['nullable', 'string', 'max:150'],
            'preferredLanguages' => ['required', 'array', 'min:1'],
            'preferredLanguages.*' => ['required', Rule::in(['Kiswahili', 'English', 'French'])],
            'locked' => ['sometimes', Rule::in(['No', 'Yes'])],
            'notes' => ['nullable', 'string', 'max:700'],
        ]);

        $email = mb_strtolower(trim($values['email']));
        abort_if(
            WorkspaceUserInvitation::query()
                ->where('email', $email)
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->exists(),
            409,
            'A valid staff invitation already exists for this email address.',
        );

        $role = Role::query()->whereNull('organisation_id')->where('slug', $values['role'])->firstOrFail();
        $region = Region::query()->where('name', $values['region'])->where('active', true)->firstOrFail();
        $invitationCode = Str::random(64);
        $locales = array_values(array_unique(array_map(fn (string $language): string => $this->locale($language), $values['preferredLanguages'])));
        $invitation = WorkspaceUserInvitation::query()->create([
            'organisation_id' => $agency->organisation_id,
            'agency_id' => $agency->getKey(),
            'invited_by_user_id' => $actor->getAuthIdentifier(),
            'name' => trim($values['name']),
            'last_name' => isset($values['lastName']) ? trim($values['lastName']) : null,
            'email' => $email,
            'phone' => isset($values['contact']) ? trim($values['contact']) : null,
            'role_slug' => $role->slug,
            'region_id' => $region->getKey(),
            'employee_id' => $values['employeeId'] ?? null,
            'organization' => $agency->name,
            'department' => $values['department'] ?? null,
            'job_title' => $values['jobTitle'] ?? null,
            'branch' => $values['branch'] ?? null,
            'manager' => $values['manager'] ?? null,
            'timezone' => $values['timezone'] ?? 'Africa/Dar_es_Salaam',
            'preferred_locales' => $locales,
            'account_locked' => ($values['locked'] ?? 'No') === 'Yes',
            'notes' => $values['notes'] ?? null,
            'token_hash' => hash('sha256', $invitationCode),
            'expires_at' => now()->addDays(7),
        ]);

        $invitationUrl = rtrim((string) config('services.kasiev.frontend_url'), '/').'/staff-enrollment.php?code='.urlencode($invitationCode);
        try {
            Notification::route('mail', $email)->notify(new StaffAccountInvitationNotification($invitation->name, $role->name, $invitationUrl));
        } catch (\Throwable $exception) {
            $invitation->delete();
            Log::error('Agency staff invitation email could not be sent.', [
                'invitation_id' => $invitation->getKey(),
                'recipient' => $email,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'The invitation email could not be sent. Check the mail configuration and try again.'], 503);
        }

        DB::table('audit_events')->insert([
            'organisation_id' => $agency->organisation_id,
            'agency_id' => $agency->getKey(),
            'actor_id' => $actor->getAuthIdentifier(),
            'event' => 'workspace.staff_invited',
            'subject_type' => WorkspaceUserInvitation::class,
            'subject_id' => $invitation->getKey(),
            'metadata' => json_encode(['role' => $role->slug], JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Invitation sent. The account will be created after the invited user sets a password.',
            'data' => ['email' => $email, 'role' => $role->name, 'expires_at' => $invitation->expires_at?->toISOString()],
        ], 201);
    }

    public function show(string $code): JsonResponse
    {
        $invitation = $this->findInvitation($code);
        $roleName = Role::query()->whereNull('organisation_id')->where('slug', $invitation->role_slug)->value('name');

        return response()->json(['data' => [
            'name' => $invitation->name,
            'role' => $roleName,
            'expires_at' => $invitation->expires_at?->toISOString(),
        ]]);
    }

    public function claim(ClaimWorkspaceUserInvitationRequest $request): JsonResponse
    {
        $values = $request->validated();
        $invitation = $this->findInvitation($values['enrollment_code']);

        $user = DB::transaction(function () use ($request, $invitation): User {
            $lockedInvitation = WorkspaceUserInvitation::query()->whereKey($invitation->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(
                $lockedInvitation->accepted_at === null
                    && $lockedInvitation->token_hash !== null
                    && $lockedInvitation->expires_at?->isFuture(),
                410,
                'This invitation has expired or has already been used.',
            );
            abort_if(User::query()->where('email', $lockedInvitation->email)->exists(), 409, 'An account already exists for this email address.');

            $role = Role::query()->whereNull('organisation_id')->where('slug', $lockedInvitation->role_slug)->firstOrFail();
            $region = Region::query()->whereKey($lockedInvitation->region_id)->where('active', true)->firstOrFail();
            $agency = $lockedInvitation->agency_id
                ? Agency::query()->whereKey($lockedInvitation->agency_id)->where('status', 'active')->firstOrFail()
                : null;
            $user = User::query()->create([
                'name' => $lockedInvitation->name,
                'last_name' => $lockedInvitation->last_name,
                'employee_id' => $lockedInvitation->employee_id,
                'email' => $lockedInvitation->email,
                'phone' => $lockedInvitation->phone,
                'password' => $request->validated('password'),
                'status' => 'active',
                'preferred_locale' => $lockedInvitation->preferred_locales[0] ?? 'sw',
                'preferred_locales' => $lockedInvitation->preferred_locales,
                'organization' => $lockedInvitation->organization,
                'department' => $lockedInvitation->department,
                'job_title' => $lockedInvitation->job_title,
                'branch' => $lockedInvitation->branch,
                'manager' => $lockedInvitation->manager,
                'timezone' => $lockedInvitation->timezone ?: 'Africa/Dar_es_Salaam',
                'account_locked' => $lockedInvitation->account_locked,
                'region_id' => $region->getKey(),
                'notes' => $lockedInvitation->notes,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $membership = Membership::query()->create([
                'user_id' => $user->getKey(),
                'organisation_id' => $lockedInvitation->organisation_id,
                'agency_id' => $agency?->getKey(),
                'status' => 'active',
                'joined_at' => now(),
            ]);
            $membership->roles()->attach($role);

            $lockedInvitation->update(['accepted_at' => now(), 'token_hash' => null]);
            DB::table('audit_events')->insert([
                'organisation_id' => $lockedInvitation->organisation_id,
                'agency_id' => $lockedInvitation->agency_id,
                'actor_id' => $user->getKey(),
                'event' => 'workspace.staff_invitation_claimed',
                'subject_type' => Membership::class,
                'subject_id' => $membership->getKey(),
                'metadata' => json_encode(['role' => $role->slug], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $user;
        });

        return response()->json(['message' => 'Your password is set and your account is ready. You can now sign in.', 'data' => ['email' => $user->email]], 201);
    }

    private function findInvitation(string $code): WorkspaceUserInvitation
    {
        return WorkspaceUserInvitation::query()
            ->where('token_hash', hash('sha256', $code))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();
    }

    private function locale(string $language): string
    {
        return match ($language) {
            'Kiswahili' => 'sw',
            'French' => 'fr',
            default => 'en',
        };
    }
}
