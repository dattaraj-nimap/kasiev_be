<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetAgencyOwnerPasswordRequest;
use App\Http\Requests\UpdateAgencyOwnerRequest;
use App\Http\Requests\UpdateAgencyRequest;
use App\Http\Requests\UpdateAgencyStatusRequest;
use App\Http\Resources\AgencyResource;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\User;
use App\Support\SimplePdfDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAgencyManagementController extends Controller
{
    public function audit(Agency $agency): JsonResponse
    {
        $this->ensureAgencyBelongsToOrganisation($agency);

        $application = Application::query()
            ->where('organisation_id', $agency->organisation_id)
            ->where('agency_id', $agency->getKey())
            ->where('type', 'agent')
            ->first(['id', 'review_note']);

        $events = DB::table('audit_events')
            ->leftJoin('users', 'users.id', '=', 'audit_events.actor_id')
            ->where('audit_events.organisation_id', $agency->organisation_id)
            ->where(function ($query) use ($agency, $application): void {
                $query->where(function ($agencyEvents) use ($agency): void {
                    $agencyEvents->where('audit_events.subject_type', Agency::class)
                        ->where('audit_events.subject_id', $agency->getKey());
                });

                if ($application) {
                    $query->orWhere(function ($applicationEvents) use ($application): void {
                        $applicationEvents->where('audit_events.subject_type', Application::class)
                            ->where('audit_events.subject_id', $application->getKey());
                    });
                }
            })
            ->orderBy('audit_events.created_at')
            ->orderBy('audit_events.id')
            ->get([
                'audit_events.event',
                'audit_events.metadata',
                'audit_events.created_at',
                'users.name as actor_name',
            ])
            ->map(function (object $event) use ($application): array {
                $metadata = json_decode($event->metadata ?? '{}', true) ?: [];
                [$action, $before, $after] = match ($event->event) {
                    'agent_application.submitted' => ['Application submitted', '—', 'In review'],
                    'agent_application.approved' => ['Application approved', 'In review', 'Approved'],
                    'agent_application.rejected' => ['Application rejected', 'In review', 'Rejected'],
                    'agency.status_changed' => ['Agency status changed', $metadata['from'] ?? '—', $metadata['to'] ?? '—'],
                    'agency.updated' => ['Agency details updated', '—', '—'],
                    'agency.owner_updated' => ['Agency owner updated', '—', '—'],
                    default => [$event->event, $metadata['before'] ?? '—', $metadata['after'] ?? '—'],
                };

                return [
                    'date' => $event->created_at,
                    'actor' => $event->actor_name ?: ($event->event === 'agent_application.submitted' ? 'Applicant' : '—'),
                    'action' => $action,
                    'before' => $before,
                    'after' => $after,
                    'notes' => $metadata['notes'] ?? $metadata['note'] ?? ($event->event === 'agent_application.rejected' ? $application?->review_note : null),
                ];
            });

        return response()->json(['data' => $events]);
    }

    public function pdf(Agency $agency): Response
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $agency->load('region:id,name');

        return SimplePdfDocument::download('agent-'.$agency->getKey().'.pdf', [
            'Agent / Agency record', 'ID: '.$agency->getKey(), 'Name: '.$agency->name,
            'Status: '.$agency->status, 'Business type: '.($agency->business_type ?? ''),
            'Business ID: '.($agency->business_id ?? ''), 'Tax ID: '.($agency->tax_id ?? ''),
            'License: '.($agency->license_number ?? ''), 'Registration authority: '.($agency->registration_authority ?? ''),
            'Permit reference: '.($agency->permit_reference ?? ''), 'Permit expiry: '.$agency->permit_expiry?->toDateString(),
            'Region: '.($agency->region?->name ?? ''), 'District: '.($agency->district ?? ''), 'Ward: '.($agency->ward ?? ''),
            'Contact: '.($agency->contact_name ?? ''), 'Phone: '.($agency->phone ?? ''), 'Email: '.($agency->email ?? ''),
            'Address: '.($agency->address ?? ''), 'Onboarding date: '.$agency->onboarding_date?->toDateString(),
            'Risk: '.($agency->risk_level ?? ''), 'Rating: '.($agency->rating ?? ''), 'Notes: '.($agency->notes ?? ''),
        ]);
    }

    public function update(UpdateAgencyRequest $request, Agency $agency): AgencyResource
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $values = $request->validated();
        abort_if($values === [], 422, 'Provide at least one agency field to update.');
        $attachment = $values['attachment'] ?? null;
        unset($values['attachment']);

        DB::transaction(function () use ($request, $agency, $values, $attachment): void {
            if ($attachment) {
                if ($agency->attachment_path) {
                    Storage::disk('local')->delete($agency->attachment_path);
                }
                $values['attachment_path'] = $attachment->store('agent-documents', 'local');
                $values['attachment_name'] = $attachment->getClientOriginalName();
            }
            $agency->update($values);
            $this->recordAudit($request, $agency, Agency::class, $agency->getKey(), 'agency.updated', [
                'updated_fields' => array_keys($values),
            ]);
        });

        return $this->agencyResource($agency->refresh());
    }

    public function attachment(Agency $agency): StreamedResponse
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        abort_unless($agency->attachment_path, 404);

        return Storage::disk('local')->download($agency->attachment_path, $agency->attachment_name ?? 'agent-document');
    }

    public function updateStatus(UpdateAgencyStatusRequest $request, Agency $agency): AgencyResource
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $currentStatus = $agency->status;
        $newStatus = $request->validated('status');
        abort_if($currentStatus === $newStatus, 409, 'The agency already has this status.');

        DB::transaction(function () use ($request, $agency, $currentStatus, $newStatus): void {
            $agency->update(['status' => $newStatus]);
            $this->recordAudit($request, $agency, Agency::class, $agency->getKey(), 'agency.status_changed', [
                'from' => $currentStatus,
                'to' => $newStatus,
            ]);
        });

        return $this->agencyResource($agency->refresh());
    }

    public function owner(Request $request, Agency $agency): JsonResponse
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $membership = $this->ownerMembership($agency);

        return response()->json([
            'data' => [
                'id' => $membership->user->getKey(),
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'phone' => $membership->user->phone,
                'status' => $membership->status,
                'joined_at' => $membership->joined_at?->toISOString(),
            ],
        ]);
    }

    public function updateOwner(UpdateAgencyOwnerRequest $request, Agency $agency): JsonResponse
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $membership = $this->ownerMembership($agency);
        $values = $request->validated();
        abort_if($values === [], 422, 'Provide at least one owner field to update.');

        DB::transaction(function () use ($request, $agency, $membership, $values): void {
            $userChanges = [];
            foreach (['name', 'email', 'phone'] as $field) {
                if (array_key_exists($field, $values)) {
                    $userChanges[$field] = $values[$field];
                }
            }

            if ($userChanges !== []) {
                $membership->user->update($userChanges);
            }

            if (isset($values['membership_status'])) {
                $membership->update(['status' => $values['membership_status']]);

                if ($values['membership_status'] === 'suspended') {
                    $membership->user->tokens()->delete();
                }
            }

            $this->recordAudit($request, $agency, User::class, $membership->user_id, 'agency.owner_updated', [
                'updated_fields' => array_keys($values),
            ]);
        });

        return response()->json([
            'message' => 'Agency owner account updated.',
            'data' => $this->ownerData($membership->refresh()->load('user')),
        ]);
    }

    public function resetOwnerPassword(ResetAgencyOwnerPasswordRequest $request, Agency $agency): JsonResponse
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $membership = $this->ownerMembership($agency);

        DB::transaction(function () use ($request, $agency, $membership): void {
            $membership->user->update(['password' => $request->validated('password')]);
            $membership->user->tokens()->delete();
            $this->recordAudit($request, $agency, User::class, $membership->user_id, 'agency.owner_password_reset', []);
        });

        return response()->json(['message' => 'Agency owner password reset. Existing sign-in tokens have been revoked.']);
    }

    private function agencyResource(Agency $agency): AgencyResource
    {
        return new AgencyResource($agency->load([
            'region:id,name',
            'memberships',
            'memberships.user:id,name,email',
            'memberships.roles:id,name,slug',
        ])->loadCount('drivers'));
    }

    private function ownerMembership(Agency $agency): Membership
    {
        return Membership::query()
            ->where('agency_id', $agency->getKey())
            ->where('organisation_id', $agency->organisation_id)
            ->whereHas('roles', fn ($query) => $query->where('slug', 'agent-admin-owner'))
            ->with(['user', 'roles'])
            ->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function ownerData(Membership $membership): array
    {
        return [
            'id' => $membership->user->getKey(),
            'name' => $membership->user->name,
            'email' => $membership->user->email,
            'phone' => $membership->user->phone,
            'status' => $membership->status,
            'joined_at' => $membership->joined_at?->toISOString(),
        ];
    }

    private function ensureAgencyBelongsToOrganisation(Agency $agency): void
    {
        abort_unless($agency->organisation_id === Organisation::query()->value('id'), 404);
    }

    /** @param array<string, mixed> $metadata */
    private function recordAudit(
        Request $request,
        Agency $agency,
        string $subjectType,
        int $subjectId,
        string $event,
        array $metadata,
    ): void {
        DB::table('audit_events')->insert([
            'organisation_id' => $agency->organisation_id,
            'agency_id' => $agency->getKey(),
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
