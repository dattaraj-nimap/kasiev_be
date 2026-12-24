<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Driver;
use App\Models\Installment;
use App\Models\Lease;
use App\Models\Organisation;
use App\Models\Payment;
use App\Models\SupportRequest;
use App\Models\Vehicle;
use App\Models\VehicleQuotation;
use App\Support\RecordCode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();

        return response()->json([
            'data' => $this->buildPayload($organisation, null, true),
        ]);
    }

    public function workspace(Request $request): JsonResponse
    {
        $user = $request->user();
        $membership = $user?->memberships()
            ->with('roles:id,slug')
            ->where('status', 'active')
            ->orderByRaw('agency_id IS NULL DESC')
            ->first();

        if (! $membership || $membership->roles->contains('slug', 'driver')) {
            return response()->json(['message' => 'Workspace dashboard is not available for this account.'], 403);
        }

        $organisation = Organisation::query()->find($membership->organisation_id) ?? Organisation::query()->firstOrFail();
        $agencyId = $membership->agency_id ? (int) $membership->agency_id : null;

        if ($membership->roles->contains('slug', 'support-officer') && ! $membership->roles->contains('slug', 'superadmin')) {
            return response()->json([
                'data' => $this->buildSupportPayload($organisation, $user?->name ?? ''),
            ]);
        }

        return response()->json([
            'data' => $this->buildPayload($organisation, $agencyId, $agencyId === null),
        ]);
    }

    private function buildSupportPayload(Organisation $organisation, string $userName): array
    {
        $orgId = (int) $organisation->getKey();
        $timezone = $organisation->timezone ?: 'Africa/Dar_es_Salaam';
        $now = CarbonImmutable::now($timezone);

        $ticketsBase = DB::table('support_tickets')->where('organisation_id', $orgId);
        $openStatuses = ['open', 'in_progress'];

        $monthlyTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $now->subMonthsNoOverflow($i);
            $startUtc = $monthDate->startOfMonth()->utc();
            $endUtc = $monthDate->endOfMonth()->utc();
            $count = (clone $ticketsBase)
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->count();
            $monthlyTrend[] = [
                'month' => $monthDate->format('M'),
                'amount' => $count,
            ];
        }

        $recentTickets = (clone $ticketsBase)
            ->leftJoin('agencies', 'agencies.id', '=', 'support_tickets.agency_id')
            ->orderByDesc('support_tickets.id')
            ->limit(5)
            ->get([
                'support_tickets.id',
                'support_tickets.code',
                'support_tickets.name',
                'support_tickets.priority',
                'support_tickets.assignee',
                'support_tickets.due_date',
                'support_tickets.status',
                'agencies.name as agency_name',
            ])
            ->map(fn ($row): array => [
                'id' => $row->id,
                'code' => $row->code ?: RecordCode::for('support', $row->id),
                'name' => $row->name ?: '—',
                'agency' => $row->agency_name ?: '—',
                'priority' => $row->priority ?: 'normal',
                'assignee' => $row->assignee ?: 'Unassigned',
                'due_date' => $row->due_date,
                'status' => $row->status ?: 'open',
            ])
            ->values();

        return [
            'as_of' => $now->toDateString(),
            'scope' => 'support',
            'support_stats' => [
                'open_tickets' => (clone $ticketsBase)->whereIn('status', $openStatuses)->count(),
                'assigned_to_me' => $userName !== ''
                    ? (clone $ticketsBase)->where('assignee', $userName)->whereIn('status', $openStatuses)->count()
                    : 0,
                'high_priority' => (clone $ticketsBase)->whereIn('priority', ['high', 'urgent'])->whereIn('status', $openStatuses)->count(),
                'closed_total' => (clone $ticketsBase)->whereIn('status', ['resolved', 'closed'])->count(),
                'unassigned_tickets' => (clone $ticketsBase)
                    ->where(fn ($q) => $q->whereNull('assignee')->orWhere('assignee', ''))
                    ->whereIn('status', $openStatuses)
                    ->count(),
                'open_driver_requests' => SupportRequest::query()
                    ->where('organisation_id', $orgId)
                    ->where('status', 'open')
                    ->count(),
            ],
            'monthly_trend' => $monthlyTrend,
            'recent_tickets' => $recentTickets,
        ];
    }

    private function buildPayload(Organisation $organisation, ?int $agencyId, bool $includeAuditActivity): array
    {
        $orgId = (int) $organisation->getKey();
        $timezone = $organisation->timezone ?: 'Africa/Dar_es_Salaam';
        $now = CarbonImmutable::now($timezone);
        $today = $now->toDateString();
        $dayStartUtc = $now->startOfDay()->utc();
        $dayEndUtc = $now->endOfDay()->utc();

        $paymentsReviewedToday = Payment::query()
            ->where('organisation_id', $orgId)
            ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
            ->where('status', 'paid')
            ->whereBetween('reviewed_at', [$dayStartUtc, $dayEndUtc]);
        $pendingPayments = Payment::query()
            ->where('organisation_id', $orgId)
            ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
            ->where('status', 'pending');
        $confirmedCollectionsTotal = Payment::query()
            ->where('organisation_id', $orgId)
            ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
            ->where('status', 'paid')
            ->sum('amount');
        $dueInstallments = Installment::query()
            ->where('status', 'due')
            ->whereHas('lease', fn ($query) => $query
                ->where('organisation_id', $orgId)
                ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId)));
        $agentDashboard = $agencyId === null ? null : $this->buildAgentDashboardData($orgId, $agencyId, $now);
        $agentAdminQueue = $agencyId === null ? null : [
            'payments_awaiting_review' => $agentDashboard['awaiting_review']['count'] ?? 0,
            'overdue_installments' => (clone $dueInstallments)->whereDate('due_date', '<', $today)->count(),
            'unassigned_arrears' => DB::table('arrears_records')
                ->where('organisation_id', $orgId)
                ->where('agency_id', $agencyId)
                ->where('status', 'open')
                ->whereNull('assigned_to_user_id')
                ->count(),
            'collector_follow_ups_due' => DB::table('arrears_records')
                ->where('organisation_id', $orgId)
                ->where('agency_id', $agencyId)
                ->where('status', 'assigned')
                ->whereNotNull('assigned_to_user_id')
                ->whereNotNull('next_contact')
                ->whereDate('next_contact', '<=', $today)
                ->count(),
            'open_support_items' => DB::table('support_tickets')
                ->where('organisation_id', $orgId)
                ->where('agency_id', $agencyId)
                ->where('status', 'open')
                ->count() + SupportRequest::query()
                ->where('organisation_id', $orgId)
                ->where('agency_id', $agencyId)
                ->where('status', 'open')
                ->count(),
        ];

        $activity = $includeAuditActivity
            ? DB::table('audit_events')
                ->leftJoin('users', 'users.id', '=', 'audit_events.actor_id')
                ->leftJoin('agencies', 'agencies.id', '=', 'audit_events.agency_id')
                ->where('audit_events.organisation_id', $orgId)
                ->orderByDesc('audit_events.created_at')
                ->orderByDesc('audit_events.id')
                ->limit(10)
                ->get([
                    'audit_events.id',
                    'audit_events.event',
                    'audit_events.subject_type',
                    'audit_events.subject_id',
                    'audit_events.metadata',
                    'audit_events.created_at',
                    'users.id as actor_id',
                    'users.name as actor_name',
                    'agencies.id as agency_id',
                    'agencies.name as agency_name',
                ])
            : collect();

        $monthlyTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $monthDate = $now->subMonthsNoOverflow($i);
            $startUtc = $monthDate->startOfMonth()->utc();
            $endUtc = $monthDate->endOfMonth()->utc();
            $amount = (float) Payment::query()
                ->where('organisation_id', $orgId)
                ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
                ->where('status', 'paid')
                ->where(function ($q) use ($startUtc, $endUtc): void {
                    $q->whereBetween('reviewed_at', [$startUtc, $endUtc])
                        ->orWhere(function ($q2) use ($startUtc, $endUtc): void {
                            $q2->whereNull('reviewed_at')->whereBetween('created_at', [$startUtc, $endUtc]);
                        });
                })
                ->sum('amount');

            $monthlyTrend[] = [
                'month' => $monthDate->format('M'),
                'amount' => round($amount, 2),
            ];
        }

        $recentLeases = Lease::query()
            ->with(['driver:id,user_id,driver_number', 'driver.user:id,name', 'agency:id,name', 'vehicle:id,registration_number,manufacturer,model'])
            ->where('organisation_id', $orgId)
            ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (Lease $lease): array {
                $vehicleLabel = $lease->vehicle
                    ? trim(($lease->vehicle->registration_number ?: '').($lease->vehicle->model ? ' · '.$lease->vehicle->model : ''))
                    : '—';

                return [
                    'id' => $lease->id,
                    'code' => RecordCode::for('agreements', $lease->id),
                    'lease_number' => $lease->lease_number ?: RecordCode::for('agreements', $lease->id),
                    'driver' => $lease->driver?->user?->name ?: ($lease->driver?->driver_number ?: '—'),
                    'agency' => $lease->agency?->name ?: '—',
                    'vehicle' => $vehicleLabel ?: '—',
                    'amount' => number_format((float) $lease->total_amount, 2, '.', ''),
                    'start_date' => $lease->start_date ? (string) $lease->start_date->toDateString() : ($lease->agreement_date ? (string) $lease->agreement_date->toDateString() : null),
                    'status' => $lease->status ?: 'active',
                ];
            })
            ->values();

        return [
            'as_of' => $today,
            'currency' => $organisation->currency ?: 'TZS',
            'scope' => $agencyId ? 'agency' : 'organisation',
            'agencies' => [
                'total' => Agency::query()->where('organisation_id', $orgId)->when($agencyId, fn ($q) => $q->whereKey($agencyId))->count(),
                'active' => Agency::query()->where('organisation_id', $orgId)->when($agencyId, fn ($q) => $q->whereKey($agencyId))->where('status', 'active')->count(),
                'pending' => Agency::query()->where('organisation_id', $orgId)->when($agencyId, fn ($q) => $q->whereKey($agencyId))->where('status', 'pending')->count(),
            ],
            'vehicles' => [
                'total' => Vehicle::query()->where('organisation_id', $orgId)->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->count(),
            ],
            'drivers' => [
                'total' => Driver::query()->where('organisation_id', $orgId)->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->count(),
                'active' => Driver::query()->where('organisation_id', $orgId)->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))->where('status', 'active')->count(),
                'awaiting_verification' => Driver::query()
                    ->where('organisation_id', $orgId)
                    ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
                    ->where('verification_status', 'pending')
                    ->count(),
            ],
            'active_leases' => Lease::query()
                ->where('organisation_id', $orgId)
                ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
                ->where('status', 'active')
                ->count(),
            'confirmed_collections_total' => number_format((float) $confirmedCollectionsTotal, 2, '.', ''),
            'collections_today' => [
                'confirmed_count' => (clone $paymentsReviewedToday)->count(),
                'confirmed_amount' => number_format((float) (clone $paymentsReviewedToday)->sum('amount'), 2, '.', ''),
                'pending_count' => (clone $pendingPayments)->count(),
                'pending_amount' => number_format((float) (clone $pendingPayments)->sum('amount'), 2, '.', ''),
            ],
            'installments' => [
                'due_today_count' => (clone $dueInstallments)->whereDate('due_date', $today)->count(),
                'due_today_amount' => number_format((float) (clone $dueInstallments)->whereDate('due_date', $today)->sum('amount'), 2, '.', ''),
                'overdue_count' => (clone $dueInstallments)->whereDate('due_date', '<', $today)->count(),
                'overdue_amount' => number_format((float) (clone $dueInstallments)->whereDate('due_date', '<', $today)->sum('amount'), 2, '.', ''),
            ],
            'applications_awaiting_review' => [
                'agencies' => $agencyId ? 0 : Application::query()
                    ->where('organisation_id', $orgId)
                    ->where('type', 'agent')
                    ->where('status', 'review')
                    ->count(),
                'drivers' => Application::query()
                    ->where('organisation_id', $orgId)
                    ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
                    ->where('type', 'driver')
                    ->where('status', 'review')
                    ->count(),
            ],
            'quotations_draft' => VehicleQuotation::query()
                ->where('organisation_id', $orgId)
                ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
                ->where('status', 'draft')
                ->count(),
            'open_support_requests' => SupportRequest::query()
                ->where('organisation_id', $orgId)
                ->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
                ->where('status', 'open')
                ->count(),
            'agent_dashboard' => $agentDashboard,
            'agent_admin_queue' => $agentAdminQueue,
            'monthly_trend' => $monthlyTrend,
            'recent_leases' => $recentLeases,
            'recent_activity' => $activity->map(fn ($event): array => [
                'id' => $event->id,
                'event' => $event->event,
                'subject_type' => $event->subject_type,
                'subject_id' => $event->subject_id,
                'metadata' => $event->metadata ? json_decode($event->metadata, true) : [],
                'actor' => $event->actor_id ? ['id' => $event->actor_id, 'name' => $event->actor_name] : null,
                'agency' => $event->agency_id ? ['id' => $event->agency_id, 'name' => $event->agency_name] : null,
                'created_at' => $event->created_at,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAgentDashboardData(int $organisationId, int $agencyId, CarbonImmutable $now): array
    {
        $today = $now->toDateString();
        $nextSevenDays = $now->addDays(7)->toDateString();
        $driverName = "COALESCE(users.name, drivers.driver_number, 'Driver')";

        $overdueDrivers = DB::table('installments')
            ->join('leases', 'leases.id', '=', 'installments.lease_id')
            ->join('drivers', 'drivers.id', '=', 'leases.driver_id')
            ->leftJoin('users', 'users.id', '=', 'drivers.user_id')
            ->where('leases.organisation_id', $organisationId)
            ->where('leases.agency_id', $agencyId)
            ->whereDate('installments.due_date', '<', $today)
            ->where(function (QueryBuilder $query): void {
                $query->where('installments.status', 'due')
                    ->orWhere(function (QueryBuilder $paidLate): void {
                        $paidLate->where('installments.status', 'paid')
                            ->whereNotNull('installments.paid_at')
                            ->whereRaw('DATE(installments.paid_at) > installments.due_date');
                    });
            })
            ->groupBy('drivers.id', 'drivers.driver_number', 'users.name')
            ->orderByDesc('overdue_count')
            ->orderByDesc('overdue_amount')
            ->limit(5)
            ->get([
                'drivers.id as driver_id',
                DB::raw($driverName.' as driver_name'),
                DB::raw('COUNT(installments.id) as overdue_count'),
                DB::raw("SUM(CASE WHEN installments.status = 'due' THEN installments.amount ELSE 0 END) as overdue_amount"),
                DB::raw('MIN(installments.due_date) as oldest_due_date'),
            ])
            ->map(fn (object $row): array => [
                'driver_id' => (int) $row->driver_id,
                'driver_name' => $row->driver_name,
                'overdue_count' => (int) $row->overdue_count,
                'overdue_amount' => number_format((float) $row->overdue_amount, 2, '.', ''),
                'oldest_due_date' => $row->oldest_due_date,
            ])
            ->values();

        $onTimeExpression = 'SUM(CASE WHEN DATE(installments.paid_at) <= installments.due_date THEN 1 ELSE 0 END)';
        $onTimeDrivers = DB::table('installments')
            ->join('leases', 'leases.id', '=', 'installments.lease_id')
            ->join('drivers', 'drivers.id', '=', 'leases.driver_id')
            ->leftJoin('users', 'users.id', '=', 'drivers.user_id')
            ->where('leases.organisation_id', $organisationId)
            ->where('leases.agency_id', $agencyId)
            ->where('installments.status', 'paid')
            ->whereNotNull('installments.paid_at')
            ->whereDate('installments.due_date', '<=', $today)
            ->groupBy('drivers.id', 'drivers.driver_number', 'users.name')
            ->havingRaw('COUNT(installments.id) >= 3')
            ->havingRaw('COUNT(installments.id) = '.$onTimeExpression)
            ->orderByDesc('paid_count')
            ->limit(5)
            ->get([
                'drivers.id as driver_id',
                DB::raw($driverName.' as driver_name'),
                DB::raw('COUNT(installments.id) as paid_count'),
                DB::raw($onTimeExpression.' as on_time_count'),
            ])
            ->map(fn (object $row): array => [
                'driver_id' => (int) $row->driver_id,
                'driver_name' => $row->driver_name,
                'paid_count' => (int) $row->paid_count,
                'on_time_count' => (int) $row->on_time_count,
                'on_time_percentage' => 100,
            ])
            ->values();

        $dueSoon = DB::table('installments')
            ->join('leases', 'leases.id', '=', 'installments.lease_id')
            ->join('drivers', 'drivers.id', '=', 'leases.driver_id')
            ->leftJoin('users', 'users.id', '=', 'drivers.user_id')
            ->where('leases.organisation_id', $organisationId)
            ->where('leases.agency_id', $agencyId)
            ->where('installments.status', 'due')
            ->whereBetween('installments.due_date', [$today, $nextSevenDays])
            ->orderBy('installments.due_date')
            ->orderBy('installments.installment_number')
            ->limit(5)
            ->get([
                'installments.id',
                'installments.installment_number',
                'installments.due_date',
                'installments.amount',
                'drivers.id as driver_id',
                DB::raw($driverName.' as driver_name'),
            ])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'installment_number' => (int) $row->installment_number,
                'driver_id' => (int) $row->driver_id,
                'driver_name' => $row->driver_name,
                'due_date' => $row->due_date,
                'amount' => number_format((float) $row->amount, 2, '.', ''),
            ])
            ->values();

        $awaitingReview = Payment::query()
            ->with('driver.user:id,name')
            ->where('organisation_id', $organisationId)
            ->where('agency_id', $agencyId)
            ->whereIn('status', ['pending', 'received'])
            ->whereNotNull('driver_submitted_at')
            ->whereDate('due_through', '<=', $today)
            ->where(function (Builder $query): void {
                $query->where('payment_method', '!=', 'pesapal')
                    ->orWhere('pesapal_status', 'COMPLETED');
            });
        $dueThroughToday = Installment::query()
            ->with('lease.driver.user:id,name')
            ->where('status', 'due')
            ->whereDate('due_date', '<=', $today)
            ->whereHas('lease', fn (Builder $query) => $query
                ->where('organisation_id', $organisationId)
                ->where('agency_id', $agencyId));
        $paymentRows = fn (Builder $query, string $dateField, string $sort): array => $query
            ->orderBy($dateField, $sort)
            ->limit(5)
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => (int) $payment->getKey(),
                'driver_name' => $payment->driver?->user?->name ?: 'Driver',
                'amount' => number_format((float) $payment->amount, 2, '.', ''),
                'reference' => $payment->reference ?: RecordCode::for('payments', $payment->getKey()),
                'date' => ($payment->{$dateField} ?? $payment->submitted_at)?->toISOString(),
                'due_date' => $payment->due_through?->toDateString(),
                'due_status' => $payment->due_through?->toDateString() < $today ? 'overdue' : 'due_today',
            ])
            ->all();

        $confirmedToday = Payment::query()
            ->with('driver.user:id,name')
            ->where('organisation_id', $organisationId)
            ->where('agency_id', $agencyId)
            ->where('status', 'paid')
            ->whereNotNull('reviewed_at')
            ->whereBetween('reviewed_at', [$now->startOfDay()->utc(), $now->endOfDay()->utc()]);
        $confirmedTodayItems = $paymentRows(clone $confirmedToday, 'reviewed_at', 'desc');
        $awaitingReviewItems = $paymentRows(clone $awaitingReview, 'submitted_at', 'asc');
        $dueThroughTodayItems = (clone $dueThroughToday)
            ->orderBy('due_date')
            ->orderBy('installment_number')
            ->get()
            ->map(fn (Installment $installment): array => [
                'id' => (int) $installment->getKey(),
                'driver_id' => (int) $installment->lease->driver_id,
                'driver_name' => $installment->lease->driver?->user?->name ?: 'Driver',
                'amount' => number_format((float) $installment->amount, 2, '.', ''),
                'due_date' => $installment->due_date?->toDateString(),
                'due_status' => $installment->due_date?->toDateString() < $today ? 'overdue' : 'due_today',
            ])
            ->all();

        $activity = collect();
        Payment::query()
            ->with('driver.user:id,name')
            ->where('organisation_id', $organisationId)
            ->where('agency_id', $agencyId)
            ->where('status', 'paid')
            ->whereNotNull('reviewed_at')
            ->orderByDesc('reviewed_at')
            ->limit(5)
            ->get()
            ->each(fn (Payment $payment) => $activity->push([
                'type' => 'payment',
                'id' => (int) $payment->getKey(),
                'label' => 'Payment confirmed',
                'detail' => ($payment->driver?->user?->name ?: 'Driver').' · TZS '.number_format((float) $payment->amount, 0),
                'occurred_at' => $payment->reviewed_at?->toISOString(),
            ]));

        DB::table('arrears_records')
            ->join('users', 'users.id', '=', 'arrears_records.assigned_to_user_id')
            ->where('arrears_records.organisation_id', $organisationId)
            ->where('arrears_records.agency_id', $agencyId)
            ->whereNotNull('arrears_records.assigned_to_user_id')
            ->where('arrears_records.status', 'assigned')
            ->orderByDesc('arrears_records.updated_at')
            ->limit(5)
            ->get(['arrears_records.id', 'arrears_records.name', 'arrears_records.updated_at', 'users.name as collector_name'])
            ->each(fn (object $record) => $activity->push([
                'type' => 'arrears',
                'id' => (int) $record->id,
                'label' => 'Arrears assigned',
                'detail' => $record->name.' · '.$record->collector_name,
                'occurred_at' => CarbonImmutable::parse($record->updated_at)->toISOString(),
            ]));

        DB::table('support_tickets')
            ->where('organisation_id', $organisationId)
            ->where('agency_id', $agencyId)
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get(['id', 'code', 'name', 'status', 'audit', 'updated_at'])
            ->each(function (object $ticket) use ($activity): void {
                $audit = json_decode($ticket->audit ?: '[]', true);
                $lastEvent = is_array($audit) && $audit !== [] ? end($audit) : [];
                $activity->push([
                    'type' => 'support',
                    'id' => (int) $ticket->id,
                    'label' => 'Support ticket updated',
                    'detail' => ($ticket->code ?: RecordCode::for('support', $ticket->id)).' · '.($ticket->name ?: 'Support ticket'),
                    'occurred_at' => (is_array($lastEvent) ? ($lastEvent['date'] ?? null) : null) ?? CarbonImmutable::parse($ticket->updated_at)->toISOString(),
                ]);
            });

        $recentActivity = $activity
            ->sortByDesc(fn (array $item): int => strtotime($item['occurred_at'] ?? '') ?: 0)
            ->take(5)
            ->values();

        return [
            'overdue_drivers' => $overdueDrivers,
            'on_time_drivers' => $onTimeDrivers,
            'awaiting_review' => [
                'count' => (clone $awaitingReview)->count(),
                'amount' => number_format((float) (clone $awaitingReview)->sum('amount'), 2, '.', ''),
                'items' => $awaitingReviewItems,
            ],
            'due_soon' => $dueSoon,
            'recent_activity' => $recentActivity,
            'confirmed_today' => [
                'count' => (clone $confirmedToday)->count(),
                'amount' => number_format((float) (clone $confirmedToday)->sum('amount'), 2, '.', ''),
                'items' => $confirmedTodayItems,
            ],
            'pending_payments' => [
                'count' => (clone $dueThroughToday)->count(),
                'amount' => number_format((float) (clone $dueThroughToday)->sum('amount'), 2, '.', ''),
                'items' => $dueThroughTodayItems,
            ],
        ];
    }
}
