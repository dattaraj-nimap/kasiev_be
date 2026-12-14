<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgencyResource;
use App\Http\Resources\DriverResource;
use App\Models\Agency;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AgencyWorkspaceController extends Controller
{
    public function show(Request $request): AgencyResource
    {
        $agency = $this->currentAgency($request);

        return new AgencyResource($agency->load([
            'region:id,name',
            'memberships' => fn ($query) => $query->where('status', 'active'),
            'memberships.user:id,name,email',
            'memberships.roles:id,name,slug',
        ])->loadCount('drivers'));
    }

    public function drivers(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:active,inactive,suspended'],
            'verification_status' => ['sometimes', 'in:pending,verified,rejected'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $agency = $this->currentAgency($request);

        $drivers = Driver::query()
            ->where('agency_id', $agency->getKey())
            ->with(['user:id,name,email,phone', 'region:id,name'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['verification_status'] ?? null, fn ($query, string $status) => $query->where('verification_status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('driver_number', 'like', "%{$search}%")
                        ->orWhere('license_number', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('id', 'desc')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return DriverResource::collection($drivers);
    }

    public function driver(Request $request, Driver $driver): DriverResource
    {
        $agency = $this->currentAgency($request);
        abort_unless($driver->agency_id === $agency->getKey(), 404);

        return new DriverResource($driver->load(['user:id,name,email,phone', 'region:id,name']));
    }

    private function currentAgency(Request $request): Agency
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $membership = $user->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn ($query) => $query->where('code', 'manage_drivers'))
            ->with('agency')
            ->first();

        abort_unless($membership?->agency instanceof Agency, 403, 'This account is not linked to an agency.');
        abort_unless($membership->agency->status === 'active', 403, 'This agency account is not active.');

        return $membership->agency;
    }
}
