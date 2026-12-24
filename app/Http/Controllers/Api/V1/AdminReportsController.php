<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReportRequest;
use App\Http\Resources\AdminArrearsResource;
use App\Models\Agency;
use App\Models\Installment;
use App\Models\Organisation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminReportsController extends Controller
{
    /** Data source for the Reports UI selector and shared preview table. */
    public function screen(Request $request, string $type): JsonResponse
    {
        abort_unless(in_array($type, ['collections', 'arrears', 'agreements', 'agents', 'vehicles', 'drivers'], true), 404);
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:150'], 'status' => ['sometimes', 'string', 'max:40'],
            'region' => ['sometimes', 'string', 'max:100'], 'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $orgId = Organisation::query()->firstOrFail()->getKey();
        $query = match ($type) {
            'collections' => DB::table('payments')->leftJoin('drivers', 'drivers.id', '=', 'payments.driver_id')->leftJoin('users', 'users.id', '=', 'drivers.user_id')->leftJoin('regions', 'regions.id', '=', 'drivers.region_id')->where('payments.organisation_id', $orgId)->selectRaw("payments.id, CONCAT('PAY-', LPAD(payments.id, 6, '0')) as code, COALESCE(users.name, 'Unknown driver') as name, regions.name as region, payments.amount, payments.submitted_at as report_date, payments.status"),
            'arrears' => DB::table('installments')->join('leases', 'leases.id', '=', 'installments.lease_id')->join('drivers', 'drivers.id', '=', 'leases.driver_id')->leftJoin('users', 'users.id', '=', 'drivers.user_id')->leftJoin('regions', 'regions.id', '=', 'drivers.region_id')->where('leases.organisation_id', $orgId)->where('installments.status', 'due')->whereDate('installments.due_date', '<', now()->toDateString())->selectRaw("installments.id, CONCAT('INS-', LPAD(installments.id, 6, '0')) as code, COALESCE(users.name, 'Unknown driver') as name, regions.name as region, installments.amount, installments.due_date as report_date, installments.status"),
            'agreements' => DB::table('leases')->join('drivers', 'drivers.id', '=', 'leases.driver_id')->leftJoin('users', 'users.id', '=', 'drivers.user_id')->leftJoin('regions', 'regions.id', '=', 'drivers.region_id')->where('leases.organisation_id', $orgId)->selectRaw("leases.id, CONCAT('LE-', LPAD(leases.id, 6, '0')) as code, COALESCE(users.name, 'Unknown driver') as name, regions.name as region, leases.total_amount as amount, leases.start_date as report_date, leases.status"),
            'agents' => DB::table('applications')->leftJoin('agencies', 'agencies.id', '=', 'applications.agency_id')->where('applications.organisation_id', $orgId)->where('applications.type', 'agent')->selectRaw("applications.id, CONCAT('AGT-', LPAD(applications.id, 6, '0')) as code, COALESCE(agencies.name, JSON_UNQUOTE(JSON_EXTRACT(applications.details, '$.name')), 'Agent application') as name, NULL as region, 0 as amount, COALESCE(applications.submitted_at, applications.created_at) as report_date, applications.status"),
            'vehicles' => DB::table('vehicles')->leftJoin('regions', 'regions.id', '=', 'vehicles.region_id')->where('vehicles.organisation_id', $orgId)->selectRaw("vehicles.id, CONCAT('VEH-', LPAD(vehicles.id, 6, '0')) as code, CONCAT(COALESCE(vehicles.manufacturer, ''), ' ', vehicles.model, ' Â· ', vehicles.registration_number) as name, vehicles.category, regions.name as region, COALESCE(vehicles.amount, 0) as amount, vehicles.created_at as report_date, vehicles.status"),
            'drivers' => DB::table('drivers')->leftJoin('users', 'users.id', '=', 'drivers.user_id')->leftJoin('regions', 'regions.id', '=', 'drivers.region_id')->where('drivers.organisation_id', $orgId)->selectRaw("drivers.id, CONCAT('DRV-', LPAD(drivers.id, 6, '0')) as code, COALESCE(users.name, drivers.driver_number, 'Driver') as name, regions.name as region, 0 as amount, drivers.created_at as report_date, drivers.verification_status as status"),
        };
        $query = DB::query()->fromSub($query, 'report_rows');
        $query->when($filters['search'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('code', 'like', '%'.$v.'%')->orWhere('name', 'like', '%'.$v.'%')))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['region'] ?? null, fn ($q, $v) => $q->where('region', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('report_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('report_date', '<=', $v));
        $rows = $query->orderByDesc('report_date')->paginate($filters['per_page'] ?? 25)->withQueryString();

        return response()->json(['type' => $type, 'filters' => $filters, 'data' => collect($rows->items())->map(fn ($row): array => [
            'id' => $row->id, 'code' => $row->code, 'name' => trim($row->name), 'region' => $row->region,
            'amount' => number_format((float) $row->amount, 2, '.', ''), 'currency' => 'TZS',
            'date' => $row->report_date, 'status' => $row->status,
        ]), 'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total()]]);
    }

    public function collections(AdminReportRequest $request): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();
        [$from, $to] = $this->reportPeriod($request, $organisation->timezone ?: 'Africa/Dar_es_Salaam');
        $agencyId = $request->integer('agency_id') ?: null;
        $this->ensureAgencyIsInOrganisation($agencyId, $organisation->getKey());

        $agencyRows = DB::table('agencies')
            ->leftJoin('payments', function (JoinClause $join) use ($organisation, $from, $to): void {
                $join->on('payments.agency_id', '=', 'agencies.id')
                    ->where('payments.organisation_id', $organisation->getKey())
                    ->whereBetween('payments.submitted_at', [
                        $from->startOfDay()->utc(),
                        $to->endOfDay()->utc(),
                    ]);
            })
            ->where('agencies.organisation_id', $organisation->getKey())
            ->when($agencyId, fn ($query, int $id) => $query->where('agencies.id', $id))
            ->select('agencies.id as agency_id', 'agencies.name as agency_name')
            ->selectRaw('COUNT(payments.id) as payment_count')
            ->selectRaw("SUM(CASE WHEN payments.status = 'paid' THEN 1 ELSE 0 END) as confirmed_count")
            ->selectRaw("SUM(CASE WHEN payments.status = 'pending' THEN 1 ELSE 0 END) as pending_count")
            ->selectRaw("SUM(CASE WHEN payments.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
            ->selectRaw("SUM(CASE WHEN payments.status = 'paid' THEN payments.amount ELSE 0 END) as confirmed_amount")
            ->selectRaw("SUM(CASE WHEN payments.status = 'pending' THEN payments.amount ELSE 0 END) as pending_amount")
            ->groupBy('agencies.id', 'agencies.name')
            ->orderBy('agencies.name')
            ->get();

        return response()->json([
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'agency_id' => $agencyId,
            ],
            'summary' => [
                'payment_count' => (int) $agencyRows->sum('payment_count'),
                'confirmed_count' => (int) $agencyRows->sum('confirmed_count'),
                'pending_count' => (int) $agencyRows->sum('pending_count'),
                'rejected_count' => (int) $agencyRows->sum('rejected_count'),
                'confirmed_amount' => number_format((float) $agencyRows->sum('confirmed_amount'), 2, '.', ''),
                'pending_amount' => number_format((float) $agencyRows->sum('pending_amount'), 2, '.', ''),
                'currency' => $organisation->currency,
            ],
            'data' => $agencyRows->map(fn ($row): array => [
                'agency_id' => $row->agency_id,
                'agency_name' => $row->agency_name,
                'payment_count' => (int) $row->payment_count,
                'confirmed_count' => (int) $row->confirmed_count,
                'pending_count' => (int) $row->pending_count,
                'rejected_count' => (int) $row->rejected_count,
                'confirmed_amount' => number_format((float) $row->confirmed_amount, 2, '.', ''),
                'pending_amount' => number_format((float) $row->pending_amount, 2, '.', ''),
            ]),
        ]);
    }

    public function arrears(AdminReportRequest $request): AnonymousResourceCollection
    {
        $organisation = Organisation::query()->firstOrFail();
        $asOf = now($organisation->timezone ?: 'Africa/Dar_es_Salaam')->toDateString();
        $filters = $request->validated();
        $agencyId = $request->integer('agency_id') ?: null;
        $this->ensureAgencyIsInOrganisation($agencyId, $organisation->getKey());

        $overdueInstallments = Installment::query()
            ->where('status', 'due')
            ->whereDate('due_date', '<', $asOf)
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('due_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('due_date', '<=', $to))
            ->whereHas('lease', function ($query) use ($organisation, $agencyId): void {
                $query->where('organisation_id', $organisation->getKey())
                    ->when($agencyId, fn ($leaseQuery, int $id) => $leaseQuery->where('agency_id', $id));
            });

        $overdueCount = (clone $overdueInstallments)->count();
        $overdueAmount = (clone $overdueInstallments)->sum('amount');
        $installments = $overdueInstallments
            ->with([
                'lease:id,agency_id,driver_id,lease_number',
                'lease.agency:id,name',
                'lease.driver:id,user_id,driver_number',
                'lease.driver.user:id,name,phone',
            ])
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 30))
            ->withQueryString();

        return AdminArrearsResource::collection($installments)->additional([
            'as_of' => $asOf,
            'filters' => [
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
                'agency_id' => $agencyId,
            ],
            'summary' => [
                'overdue_installment_count' => $overdueCount,
                'overdue_amount' => number_format((float) $overdueAmount, 2, '.', ''),
                'currency' => $organisation->currency,
            ],
        ]);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function reportPeriod(AdminReportRequest $request, string $timezone): array
    {
        $today = CarbonImmutable::now($timezone);
        $from = isset($request->validated()['from'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $request->validated('from'), $timezone)
            : $today->startOfMonth();
        $to = isset($request->validated()['to'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $request->validated('to'), $timezone)
            : $today;

        return [$from, $to];
    }

    private function ensureAgencyIsInOrganisation(?int $agencyId, int $organisationId): void
    {
        if ($agencyId !== null) {
            Agency::query()
                ->where('organisation_id', $organisationId)
                ->findOrFail($agencyId);
        }
    }
}
