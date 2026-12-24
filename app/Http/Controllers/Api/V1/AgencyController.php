<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgencyResource;
use App\Models\Agency;
use App\Models\Organisation;
use App\Support\RecordCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AgencyController extends Controller
{
    public function driverRegistrationOptions(): JsonResponse
    {
        $organisationId = Organisation::query()->value('id');

        abort_if($organisationId === null, 404, 'The KasiEV organisation has not been configured.');

        $agencies = Agency::query()
            ->where('organisation_id', $organisationId)
            ->where('status', 'active')
            ->with('region:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'region_id']);

        return response()->json([
            'data' => $agencies->map(fn (Agency $agency): array => [
                'id' => $agency->id,
                'agentCode' => RecordCode::for('agencies', $agency->id),
                'name' => $agency->name,
                'region' => $agency->region ? [
                    'id' => $agency->region->id,
                    'name' => $agency->region->name,
                ] : null,
            ]),
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:active,inactive,suspended,approved'],
            'region_id' => ['sometimes', 'integer', 'exists:regions,id'],
            'risk_level' => ['sometimes', 'in:Low,Medium,High'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $organisationId = Organisation::query()->value('id');

        abort_if($organisationId === null, 404, 'The KasiEV organisation has not been configured.');

        $agencies = Agency::query()
            ->where('organisation_id', $organisationId)
            ->with([
                'region:id,name',
                'memberships' => fn ($query) => $query->where('status', 'active'),
                'memberships.user:id,name,email',
                'memberships.roles:id,name,slug',
            ])
            ->withCount('drivers')
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status === 'approved' ? 'active' : $status))
            ->when($filters['region_id'] ?? null, fn ($query, int $regionId) => $query->where('region_id', $regionId))
            ->when($filters['risk_level'] ?? null, fn ($query, string $riskLevel) => $query->where('risk_level', $riskLevel))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('onboarding_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('onboarding_date', '<=', $date))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('business_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return AgencyResource::collection($agencies);
    }

    public function show(Agency $agency): AgencyResource
    {
        $this->ensureAgencyBelongsToKasiEv($agency);

        return new AgencyResource($agency->load([
            'region:id,name',
            'memberships' => fn ($query) => $query->where('status', 'active'),
            'memberships.user:id,name,email',
            'memberships.roles:id,name,slug',
        ])->loadCount('drivers'));
    }

    private function ensureAgencyBelongsToKasiEv(Agency $agency): void
    {
        $organisationId = Organisation::query()->value('id');

        abort_unless($agency->organisation_id === $organisationId, 404);
    }
}
