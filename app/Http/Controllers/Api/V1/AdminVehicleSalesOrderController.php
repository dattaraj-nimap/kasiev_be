<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VehicleSalesOrderResource;
use App\Models\Organisation;
use App\Models\VehicleSalesOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminVehicleSalesOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'agency_id' => ['sometimes', 'integer'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organisationId = Organisation::query()->value('id');

        return VehicleSalesOrderResource::collection(
            VehicleSalesOrder::query()
                ->where('organisation_id', $organisationId)
                ->with(['agency:id,name', 'quotation.items.agencyAssignments.vehicle'])
                ->when(isset($filters['agency_id']), fn (Builder $query) => $query->where('agency_id', $filters['agency_id']))
                ->latest('id')
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        );
    }

    public function show(VehicleSalesOrder $salesOrder): VehicleSalesOrderResource
    {
        abort_unless($salesOrder->organisation_id === Organisation::query()->value('id'), 404);

        return new VehicleSalesOrderResource($salesOrder->load(['agency:id,name', 'quotation.items.agencyAssignments.vehicle']));
    }
}
