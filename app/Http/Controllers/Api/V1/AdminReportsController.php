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
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminReportsController extends Controller
{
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
