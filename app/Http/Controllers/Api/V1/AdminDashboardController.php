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
use Carbon\CarbonImmutable;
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
                'code' => $row->code ?: ('SUP-' . $row->id),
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
                    ? trim(($lease->vehicle->registration_number ?: '') . ($lease->vehicle->model ? ' · ' . $lease->vehicle->model : ''))
                    : '—';

                return [
                    'id' => $lease->id,
                    'lease_number' => $lease->lease_number ?: ('LEASE-' . $lease->id),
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
}
