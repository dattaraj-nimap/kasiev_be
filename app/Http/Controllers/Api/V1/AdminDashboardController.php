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
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $organisation = Organisation::query()->firstOrFail();
        $timezone = $organisation->timezone ?: 'Africa/Dar_es_Salaam';
        $today = CarbonImmutable::now($timezone)->toDateString();
        $dayStartUtc = CarbonImmutable::now($timezone)->startOfDay()->utc();
        $dayEndUtc = CarbonImmutable::now($timezone)->endOfDay()->utc();

        $paymentsReviewedToday = Payment::query()
            ->where('organisation_id', $organisation->getKey())
            ->where('status', 'paid')
            ->whereBetween('reviewed_at', [$dayStartUtc, $dayEndUtc]);
        $pendingPayments = Payment::query()
            ->where('organisation_id', $organisation->getKey())
            ->where('status', 'pending');
        $dueInstallments = Installment::query()
            ->where('status', 'due')
            ->whereHas('lease', fn ($query) => $query->where('organisation_id', $organisation->getKey()));

        $activity = DB::table('audit_events')
            ->leftJoin('users', 'users.id', '=', 'audit_events.actor_id')
            ->leftJoin('agencies', 'agencies.id', '=', 'audit_events.agency_id')
            ->where('audit_events.organisation_id', $organisation->getKey())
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
            ]);

        return response()->json([
            'data' => [
                'as_of' => $today,
                'currency' => $organisation->currency,
                'agencies' => [
                    'total' => Agency::query()->where('organisation_id', $organisation->getKey())->count(),
                    'active' => Agency::query()->where('organisation_id', $organisation->getKey())->where('status', 'active')->count(),
                    'pending' => Agency::query()->where('organisation_id', $organisation->getKey())->where('status', 'pending')->count(),
                ],
                'drivers' => [
                    'total' => Driver::query()->where('organisation_id', $organisation->getKey())->count(),
                    'active' => Driver::query()->where('organisation_id', $organisation->getKey())->where('status', 'active')->count(),
                    'awaiting_verification' => Driver::query()
                        ->where('organisation_id', $organisation->getKey())
                        ->where('verification_status', 'pending')
                        ->count(),
                ],
                'active_leases' => Lease::query()
                    ->where('organisation_id', $organisation->getKey())
                    ->where('status', 'active')
                    ->count(),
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
                    'agencies' => Application::query()
                        ->where('organisation_id', $organisation->getKey())
                        ->where('type', 'agent')
                        ->where('status', 'review')
                        ->count(),
                    'drivers' => Application::query()
                        ->where('organisation_id', $organisation->getKey())
                        ->where('type', 'driver')
                        ->where('status', 'review')
                        ->count(),
                ],
                'open_support_requests' => SupportRequest::query()
                    ->where('organisation_id', $organisation->getKey())
                    ->where('status', 'open')
                    ->count(),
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
            ],
        ]);
    }
}
