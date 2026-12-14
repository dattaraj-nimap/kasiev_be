<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetAgencyOwnerPasswordRequest;
use App\Http\Requests\UpdateAgencyOwnerRequest;
use App\Http\Requests\UpdateAgencyRequest;
use App\Http\Requests\UpdateAgencyStatusRequest;
use App\Http\Resources\AgencyResource;
use App\Models\Agency;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAgencyManagementController extends Controller
{
    public function update(UpdateAgencyRequest $request, Agency $agency): AgencyResource
    {
        $this->ensureAgencyBelongsToOrganisation($agency);
        $values = $request->validated();
        abort_if($values === [], 422, 'Provide at least one agency field to update.');

        DB::transaction(function () use ($request, $agency, $values): void {
            $agency->update($values);
            $this->recordAudit($request, $agency, Agency::class, $agency->getKey(), 'agency.updated', [
                'updated_fields' => array_keys($values),
            ]);
        });

        return $this->agencyResource($agency->refresh());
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
