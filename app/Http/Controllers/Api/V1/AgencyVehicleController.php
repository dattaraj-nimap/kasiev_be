<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAgencyVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Agency;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AgencyVehicleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request);
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:available,assigned,maintenance,retired'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $vehicles = Vehicle::query()
            ->where('organisation_id', $agency->organisation_id)
            ->where('agency_id', $agency->getKey())
            ->with(['agency:id,name', 'activeLease.driver.user:id,name', 'currentAgencyAssignment'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $vehicleQuery) use ($search): void {
                    $vehicleQuery->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('vin', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return VehicleResource::collection($vehicles);
    }

    public function show(Request $request, Vehicle $vehicle): VehicleResource
    {
        $agency = $this->currentAgency($request);
        abort_unless($vehicle->agency_id === $agency->getKey(), 404);

        return new VehicleResource($vehicle->load(['agency:id,name', 'activeLease.driver.user:id,name', 'currentAgencyAssignment']));
    }

    public function update(UpdateAgencyVehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        $agency = $this->currentAgency($request);
        abort_unless($vehicle->agency_id === $agency->getKey(), 404);
        $values = $request->validated();
        abort_if($values === [], 422, 'Provide at least one vehicle field to update.');

        DB::transaction(function () use ($request, $agency, $vehicle, $values): void {
            $lockedVehicle = Vehicle::query()->whereKey($vehicle->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedVehicle->agency_id === $agency->getKey(), 404);
            abort_unless(! $lockedVehicle->activeLease()->exists(), 409, 'A vehicle with an active lease cannot change inventory status.');
            $lockedVehicle->update($values);
            $this->recordAudit($request, $lockedVehicle, 'vehicle.updated', ['updated_fields' => array_keys($values)]);
        });

        return new VehicleResource($vehicle->refresh()->load(['agency:id,name', 'activeLease.driver.user:id,name', 'currentAgencyAssignment']));
    }

    private function currentAgency(Request $request): Agency
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $membership = $user->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn (Builder $query) => $query->where('code', 'manage_drivers'))
            ->with('agency')
            ->first();

        abort_unless($membership?->agency instanceof Agency, 403, 'This account cannot manage agency vehicle inventory.');
        abort_unless($membership->agency->status === 'active', 403, 'This agency account is not active.');

        return $membership->agency;
    }

    /** @param array<string, mixed> $metadata */
    private function recordAudit(Request $request, Vehicle $vehicle, string $event, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $vehicle->organisation_id,
            'agency_id' => $vehicle->agency_id,
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => Vehicle::class,
            'subject_id' => $vehicle->getKey(),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
