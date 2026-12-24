<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDriverLeaseRequest;
use App\Http\Resources\LeaseResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SupportRequestResource;
use App\Models\Agency;
use App\Models\Driver;
use App\Models\Installment;
use App\Models\Lease;
use App\Models\Organisation;
use App\Models\Payment;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationDispatcher;
use App\Services\PesapalClient;
use App\Support\RecordCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgencyDriverOperationsController extends Controller
{
    public function createLeaseForAgency(
        StoreDriverLeaseRequest $request,
        Driver $driver,
    ): JsonResponse {
        $agency = $this->currentAgency($request, 'manage_drivers');
        $this->ensureDriverBelongsToAgency($driver, $agency);

        return $this->createLease($request, $agency, $driver);
    }

    public function createLeaseForSuperadmin(
        StoreDriverLeaseRequest $request,
        Agency $agency,
        Driver $driver,
    ): JsonResponse {
        $this->ensureSuperadmin($request);
        $this->ensureAgencyBelongsToOrganisation($agency);
        abort_unless($driver->agency_id === $agency->getKey(), 404);
        abort_unless($agency->status === 'active' && $driver->status === 'active', 409, 'The agency and driver must be active.');

        return $this->createLease($request, $agency, $driver);
    }

    public function leases(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request, 'manage_drivers');
        $filters = $request->validate([
            'status' => ['sometimes', 'in:pending,approved,active,completed'],
            'driver_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'string', 'max:180'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $leases = $this->agencyLeaseQuery($agency)
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(isset($filters['driver_id']), fn (Builder $query) => $query->where('driver_id', $filters['driver_id']))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $leaseQuery) use ($search): void {
                    $leaseQuery->where('lease_number', 'like', "%{$search}%")
                        ->orWhereHas('driver.user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vehicle', fn (Builder $vehicleQuery) => $vehicleQuery->where('registration_number', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return LeaseResource::collection($leases);
    }

    public function showLease(Request $request, Lease $lease): LeaseResource
    {
        $agency = $this->currentAgency($request, 'manage_drivers');

        return new LeaseResource($this->agencyLeaseQuery($agency)->findOrFail($lease->getKey()));
    }

    public function completeLease(Request $request, Lease $lease): JsonResponse
    {
        $agency = $this->currentAgency($request, 'manage_drivers');
        abort_unless($lease->agency_id === $agency->getKey(), 404);

        $lease = DB::transaction(function () use ($request, $agency, $lease): Lease {
            $lockedLease = Lease::query()->whereKey($lease->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedLease->agency_id === $agency->getKey(), 404);
            abort_unless($lockedLease->status === 'active', 409, 'Only active leases can be completed.');

            $installments = $lockedLease->installments()->lockForUpdate()->get();
            abort_unless(
                $installments->count() === $lockedLease->installment_count
                    && $installments->every(fn (Installment $installment): bool => $installment->status === 'paid'),
                409,
                'All lease installments must be paid before completing the lease.',
            );
            abort_unless(
                ! $lockedLease->payments()->where('status', 'pending')->exists(),
                409,
                'A pending payment must be reviewed before completing the lease.',
            );

            $vehicle = Vehicle::query()
                ->where('agency_id', $agency->getKey())
                ->whereKey($lockedLease->vehicle_id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($vehicle->status === 'assigned', 409, 'The lease vehicle is not currently assigned to a driver.');
            abort_unless(
                ! $vehicle->leases()
                    ->where('status', 'active')
                    ->whereKeyNot($lockedLease->getKey())
                    ->exists(),
                409,
                'The vehicle has another active lease.',
            );

            $lockedLease->update(['status' => 'completed']);
            $vehicle->update(['status' => 'available']);
            $this->recordAudit($request, 'driver.lease_completed', $lockedLease, [
                'vehicle_id' => $vehicle->getKey(),
                'installments_paid' => $installments->count(),
            ]);

            return $lockedLease->load('vehicle');
        });

        return response()->json([
            'message' => 'Lease completed and vehicle is available for another driver.',
            'data' => new LeaseResource($lease),
        ]);
    }

    public function pendingPayments(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request, 'manage_collections');

        return PaymentResource::collection(
            Payment::query()
                ->where('agency_id', $agency->getKey())
                ->where('status', 'pending')
                ->where(function (Builder $query): void {
                    $query->where('payment_method', '!=', 'pesapal')
                        ->orWhereNotNull('driver_submitted_at');
                })
                ->with(['lease:id,lease_number', 'driver.user:id,name,phone'])
                ->latest('submitted_at')
                ->paginate(30)
                ->withQueryString(),
        );
    }

    public function missedInstallments(Request $request): JsonResponse
    {
        $agency = $this->currentAgency($request, 'manage_collections');
        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $missed = Installment::query()
            ->where('status', 'due')
            ->whereDate('due_date', '<', $today)
            ->whereHas('lease', fn ($query) => $query->where('agency_id', $agency->getKey()))
            ->with(['lease:id,driver_id,agency_id', 'lease.driver:id,user_id,driver_number', 'lease.driver.user:id,name,phone'])
            ->orderBy('due_date')
            ->get();

        return response()->json([
            'data' => $missed->map(fn (Installment $installment): array => [
                'installment_id' => $installment->id,
                'installment_number' => $installment->installment_number,
                'due_date' => $installment->due_date->toDateString(),
                'amount' => $installment->amount,
                'driver' => [
                    'id' => $installment->lease->driver->id,
                    'driver_number' => $installment->lease->driver->driver_number,
                    'name' => $installment->lease->driver->user?->name,
                    'phone' => $installment->lease->driver->user?->phone,
                ],
            ]),
        ]);
    }

    public function supportRequests(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request, 'manage_drivers');

        return SupportRequestResource::collection(
            SupportRequest::query()
                ->where('agency_id', $agency->getKey())
                ->with('driver.user:id,name,phone')
                ->latest()
                ->paginate(30)
                ->withQueryString(),
        );
    }

    public function supportRequestPhoto(Request $request, SupportRequest $supportRequest): StreamedResponse
    {
        $agency = $this->currentAgency($request, 'manage_drivers');
        abort_unless($supportRequest->agency_id === $agency->getKey(), 404);
        abort_unless(
            $supportRequest->photo_path !== null
                && Storage::disk('local')->exists($supportRequest->photo_path),
            404,
            'Support request photo not found.',
        );

        return Storage::disk('local')->download($supportRequest->photo_path);
    }

    public function closeSupportRequest(Request $request, SupportRequest $supportRequest): JsonResponse
    {
        $agency = $this->currentAgency($request, 'manage_drivers');
        abort_unless($supportRequest->agency_id === $agency->getKey(), 404);
        abort_unless($supportRequest->status === 'open', 409, 'This support request is already closed.');

        $supportRequest->update(['status' => 'closed']);

        return response()->json([
            'message' => 'Support request closed.',
            'data' => new SupportRequestResource($supportRequest),
        ]);
    }

    public function approvePayment(Request $request, Payment $payment, PesapalClient $pesapal): JsonResponse
    {
        $agency = $this->currentAgency($request, 'manage_collections');
        abort_unless($payment->agency_id === $agency->getKey(), 404);
        abort_unless($payment->source === 'driver_app', 409, 'Only driver-submitted payments need review.');
        abort_unless($payment->status === 'pending', 409, 'Only pending payments can be approved.');
        if ($payment->payment_method === 'pesapal') {
            abort_unless($payment->driver_submitted_at && $payment->pesapal_tracking_id, 409, 'The driver must submit the completed Pesapal payment for review first.');
            $localSimulation = app()->environment('local');
            if ($localSimulation && ! str_starts_with((string) $payment->pesapal_tracking_id, 'LOCAL-TEST-')) {
                $payment->update([
                    'pesapal_tracking_id' => 'LOCAL-TEST-'.Str::upper(Str::random(24)),
                    'pesapal_status' => 'COMPLETED',
                    'pesapal_checkout_url' => null,
                ]);
            }
            if (! $localSimulation) {
                $providerStatus = $pesapal->transactionStatus($payment->pesapal_tracking_id);
                abort_unless(
                    ($providerStatus['merchant_reference'] ?? null) === $payment->reference
                        && number_format((float) ($providerStatus['amount'] ?? 0), 2, '.', '') === number_format((float) $payment->amount, 2, '.', '')
                        && strtoupper((string) ($providerStatus['currency'] ?? '')) === 'TZS'
                        && strtoupper((string) ($providerStatus['payment_status_description'] ?? '')) === 'COMPLETED',
                    409,
                    'Pesapal has not confirmed this payment as completed.',
                );
            }
        }

        $payment = DB::transaction(function () use ($request, $payment): Payment {
            $lease = Lease::query()->whereKey($payment->lease_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'pending', 409, 'This payment has already been processed.');
            if ($payment->payment_method === 'pesapal' && $payment->installment_id) {
                abort_unless($payment->driver_submitted_at && $payment->pesapal_status === 'COMPLETED', 409, 'The Pesapal payment must be completed and submitted by the driver first.');
                $installment = Installment::query()
                    ->whereKey($payment->installment_id)
                    ->where('lease_id', $lease->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $dueInstallments = $lease->installments()
                    ->where('status', 'due')
                    ->whereDate('due_date', '<=', now('Africa/Dar_es_Salaam')->toDateString())
                    ->orderBy('due_date')
                    ->orderBy('installment_number')
                    ->lockForUpdate()
                    ->get();
                $firstDueInstallment = $dueInstallments->first(fn (Installment $row): bool => (float) $row->paid_amount < (float) $row->amount);
                abort_unless($installment->status === 'due'
                    && $installment->due_date->toDateString() <= now('Africa/Dar_es_Salaam')->toDateString()
                    && $firstDueInstallment?->is($installment), 409, 'An earlier installment must be paid first.');
                $availableDue = $dueInstallments->sum(fn (Installment $row): float => max(0, (float) $row->amount - (float) $row->paid_amount));
                abort_unless((float) $payment->amount > 0 && (float) $payment->amount <= $availableDue, 409, 'The payment is greater than the remaining overdue and today balance.');

                $remainingPayment = (float) $payment->amount;
                $coveredCount = 0;
                $allocationHistory = [];
                foreach ($dueInstallments as $dueInstallment) {
                    $outstanding = max(0, (float) $dueInstallment->amount - (float) $dueInstallment->paid_amount);
                    if ($outstanding <= 0) {
                        continue;
                    }
                    $applied = min($remainingPayment, $outstanding);
                    $paidAmount = round((float) $dueInstallment->paid_amount + $applied, 2);
                    $isComplete = $paidAmount >= (float) $dueInstallment->amount;
                    $allocationHistory[] = [
                        'installment_id' => (int) $dueInstallment->getKey(),
                        'installment_number' => (int) $dueInstallment->installment_number,
                        'due_date' => $dueInstallment->due_date->toDateString(),
                        'balance_before' => number_format($outstanding, 2, '.', ''),
                        'amount_applied' => number_format($applied, 2, '.', ''),
                        'balance_after' => number_format(max(0, (float) $dueInstallment->amount - $paidAmount), 2, '.', ''),
                        'status' => $isComplete ? 'paid' : 'partial',
                    ];
                    $dueInstallment->update([
                        'paid_amount' => $paidAmount,
                        'status' => $isComplete ? 'paid' : 'due',
                        'paid_at' => $isComplete ? now() : null,
                    ]);
                    $remainingPayment = round($remainingPayment - $applied, 2);
                    $coveredCount++;
                    if ($remainingPayment <= 0) {
                        break;
                    }
                }
                abort_unless($remainingPayment <= 0, 409, 'The installment balances changed. Review the driver account before confirming.');
                $payment->update([
                    'status' => 'paid',
                    'installments_covered' => $coveredCount,
                    'installment_allocation' => $allocationHistory,
                    'pesapal_status' => 'COMPLETED',
                    'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
                    'reviewed_at' => now(),
                ]);
                $this->recordAudit($request, 'driver.payment_approved', $payment, []);

                return $payment->load('lease:id,lease_number');
            }

            $installments = Installment::query()
                ->where('lease_id', $payment->lease_id)
                ->where('status', 'due')
                ->whereDate('due_date', '<=', $payment->due_through->toDateString())
                ->lockForUpdate()
                ->get();
            abort_unless(
                $installments->count() === $payment->installments_covered
                    && number_format((float) $installments->sum(fn (Installment $installment): float => (float) $installment->amount), 2, '.', '')
                        === number_format((float) $payment->amount, 2, '.', ''),
                409,
                'The installments covered by this payment have changed. Review the driver account before confirming.',
            );
            $allocationHistory = $installments->map(fn (Installment $installment): array => [
                'installment_id' => (int) $installment->getKey(),
                'installment_number' => (int) $installment->installment_number,
                'due_date' => $installment->due_date->toDateString(),
                'balance_before' => number_format((float) $installment->amount, 2, '.', ''),
                'amount_applied' => number_format((float) $installment->amount, 2, '.', ''),
                'balance_after' => '0.00',
                'status' => 'paid',
            ])->all();

            $payment->update([
                'status' => 'paid',
                'installment_allocation' => $allocationHistory,
                'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
                'reviewed_at' => now(),
            ]);
            Installment::query()
                ->whereKey($installments->modelKeys())
                ->update(['status' => 'paid', 'paid_at' => now()]);
            $this->recordAudit($request, 'driver.payment_approved', $payment, []);

            return $payment->load('lease:id,lease_number');
        });

        $payment->loadMissing('driver.user');
        NotificationDispatcher::send('payment_reviewed', (int) $payment->organisation_id, [
            'driver_name' => $payment->driver?->user?->name ?? 'Driver',
            'reference' => $payment->reference ?: RecordCode::for('payments', $payment->id),
            'amount' => number_format((float) $payment->amount, 0),
            'decision' => 'approved',
            'review_note' => 'Confirmed and installment marked paid.',
        ], [
            'agency_id' => $payment->agency_id,
            'users' => $payment->driver?->user ? [$payment->driver->user] : [],
        ]);

        return response()->json([
            'message' => 'Payment confirmed and installment marked paid.',
            'data' => new PaymentResource($payment),
        ]);
    }

    public function rejectPayment(Request $request, Payment $payment): JsonResponse
    {
        $agency = $this->currentAgency($request, 'manage_collections');
        abort_unless($payment->agency_id === $agency->getKey(), 404);
        abort_unless($payment->status === 'pending', 409, 'Only pending payments can be returned.');
        $validated = $request->validate(['review_note' => ['required', 'string', 'max:2000']]);

        $payment->update([
            'status' => 'rejected',
            'review_note' => $validated['review_note'],
            'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
            'reviewed_at' => now(),
        ]);
        $this->recordAudit($request, 'driver.payment_rejected', $payment, []);

        $payment->loadMissing('driver.user');
        NotificationDispatcher::send('payment_reviewed', (int) $payment->organisation_id, [
            'driver_name' => $payment->driver?->user?->name ?? 'Driver',
            'reference' => $payment->reference ?: RecordCode::for('payments', $payment->id),
            'amount' => number_format((float) $payment->amount, 0),
            'decision' => 'rejected',
            'review_note' => $validated['review_note'],
        ], [
            'agency_id' => $payment->agency_id,
            'users' => $payment->driver?->user ? [$payment->driver->user] : [],
        ]);

        return response()->json([
            'message' => 'Payment returned to the driver. The installment remains due.',
            'data' => new PaymentResource($payment->load('installment:id,installment_number,due_date')),
        ]);
    }

    public function recordCollectedPayment(Request $request, Driver $driver): JsonResponse
    {
        $agency = $this->currentAgency($request, 'manage_collections');
        $this->ensureDriverBelongsToAgency($driver, $agency);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payment_method' => ['required', 'in:cash,mpesa,airtel_money,mixx_by_yas,bank_transfer'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);

        $lease = $driver->leases()->where('status', 'active')->latest('start_date')->first();
        abort_unless($lease, 409, 'This driver has no active lease.');
        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $dueInstallments = $lease->installments()
            ->where('status', 'due')
            ->whereDate('due_date', '<=', $today)
            ->orderBy('due_date')
            ->orderBy('installment_number')
            ->get();
        abort_if($dueInstallments->isEmpty(), 409, 'There is no daily installment due for this driver.');

        $amountCents = (int) round((float) $validated['amount'] * 100);
        $payment = DB::transaction(function () use ($request, $agency, $driver, $lease, $dueInstallments, $amountCents, $today, $validated): Payment {
            $lockedInstallments = Installment::query()
                ->whereIn('id', $dueInstallments->modelKeys())
                ->where('status', 'due')
                ->orderBy('due_date')
                ->orderBy('installment_number')
                ->lockForUpdate()
                ->get();
            abort_if($lease->payments()->where('status', 'pending')->exists(), 409, 'A driver payment is still awaiting review.');

            $availableCents = $lockedInstallments->sum(fn (Installment $installment): int => max(
                0,
                (int) round(((float) $installment->amount - (float) $installment->paid_amount) * 100),
            ));
            abort_unless($amountCents > 0 && $amountCents <= $availableCents, 422, 'Amount cannot be more than this driver’s overdue and due today balance.');

            $remainingCents = $amountCents;
            $allocationHistory = [];
            $firstInstallmentId = null;
            foreach ($lockedInstallments as $installment) {
                $balanceBeforeCents = max(
                    0,
                    (int) round(((float) $installment->amount - (float) $installment->paid_amount) * 100),
                );
                if ($balanceBeforeCents === 0) {
                    continue;
                }

                $appliedCents = min($remainingCents, $balanceBeforeCents);
                $newPaidCents = (int) round((float) $installment->paid_amount * 100) + $appliedCents;
                $balanceAfterCents = max(0, (int) round((float) $installment->amount * 100) - $newPaidCents);
                $isPaid = $balanceAfterCents === 0;
                $firstInstallmentId ??= (int) $installment->getKey();
                $allocationHistory[] = [
                    'installment_id' => (int) $installment->getKey(),
                    'installment_number' => (int) $installment->installment_number,
                    'due_date' => $installment->due_date->toDateString(),
                    'balance_before' => number_format($balanceBeforeCents / 100, 2, '.', ''),
                    'amount_applied' => number_format($appliedCents / 100, 2, '.', ''),
                    'balance_after' => number_format($balanceAfterCents / 100, 2, '.', ''),
                    'status' => $isPaid ? 'paid' : 'partial',
                ];
                $installment->update([
                    'paid_amount' => number_format($newPaidCents / 100, 2, '.', ''),
                    'status' => $isPaid ? 'paid' : 'due',
                    'paid_at' => $isPaid ? now() : null,
                ]);
                $remainingCents -= $appliedCents;
                if ($remainingCents === 0) {
                    break;
                }
            }
            abort_unless($remainingCents === 0, 409, 'Installment balances changed. Refresh and try again.');

            $attachment = $request->file('attachment');

            $payment = Payment::query()->create([
                'organisation_id' => $agency->organisation_id,
                'agency_id' => $agency->getKey(),
                'driver_id' => $driver->getKey(),
                'lease_id' => $lease->getKey(),
                'installment_id' => $firstInstallmentId,
                'submitted_by_user_id' => $request->user()->getAuthIdentifier(),
                'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'installments_covered' => count($allocationHistory),
                'installment_allocation' => $allocationHistory,
                'due_through' => $today,
                'payment_method' => $validated['payment_method'],
                'source' => 'agent_staff',
                'status' => 'paid',
                'reference' => $validated['reference'] ?? null,
                'name' => 'Payment collected for '.$driver->user?->name,
                'payer' => $driver->user?->name,
                'currency' => 'TZS',
                'payment_date' => $today,
                'settled_date' => $today,
                'notes' => $validated['notes'] ?? null,
                'attachment_path' => $attachment?->store('payment-receipts', 'local'),
                'attachment_name' => $attachment?->getClientOriginalName(),
                'submitted_at' => now(),
                'reviewed_at' => now(),
            ]);
            $this->recordAudit($request, 'driver.payment_collected', $payment, []);

            return $payment->load('lease:id,lease_number');
        });

        return response()->json([
            'message' => 'Collected payment recorded and installment marked paid.',
            'data' => new PaymentResource($payment),
        ], 201);
    }

    private function createLease(Request $request, Agency $agency, Driver $driver): JsonResponse
    {
        abort_unless($driver->status === 'active', 409, 'Only active drivers can receive a lease.');
        abort_if($driver->leases()->whereIn('status', ['pending', 'approved', 'active'])->exists(), 409, 'This driver already has a pending or active lease.');

        $values = $request->validated();
        $totalCents = (int) round((float) $values['total_amount'] * 100);
        $installmentCount = (int) $values['installment_count'];
        $installmentCents = (int) round((float) $values['daily_installment'] * 100);
        abort_unless($totalCents >= $installmentCount, 422, 'The total amount must cover at least TZS 0.01 for each installment.');
        abort_unless($installmentCents === (int) round($totalCents / $installmentCount), 422, 'Installment amount must match the total amount divided by the installment count.');

        abort_if(
            Lease::query()->where('organisation_id', $agency->organisation_id)->where('lease_number', $values['lease_number'])->exists(),
            409,
            'This lease number is already in use.',
        );

        $lease = DB::transaction(function () use ($request, $agency, $driver, $values): Lease {
            $vehicle = Vehicle::query()
                ->where('organisation_id', $agency->organisation_id)
                ->where('agency_id', $agency->getKey())
                ->lockForUpdate()
                ->findOrFail($values['vehicle_id']);
            abort_unless($vehicle->status === 'available' && ! $vehicle->activeLease()->exists(), 409, 'This vehicle is not available for a new lease.');
            $agencyAssignment = $vehicle->currentAgencyAssignment()->first();
            abort_unless($agencyAssignment, 409, 'This vehicle has no active agency contract assignment.');
            $vehicle->update(['status' => 'assigned']);

            $lease = Lease::query()->create([
                'organisation_id' => $agency->organisation_id,
                'agency_id' => $agency->getKey(),
                'driver_id' => $driver->getKey(),
                'vehicle_id' => $vehicle->getKey(),
                'created_by_user_id' => $request->user()->getAuthIdentifier(),
                'lease_number' => $values['lease_number'],
                'total_amount' => $values['total_amount'],
                'daily_installment' => $values['daily_installment'],
                'installment_count' => $installmentCount,
                'start_date' => null,
                'first_due_date' => null,
                'end_date' => null,
                'delivered_at' => null,
                'status' => 'pending',
            ]);
            $this->recordAudit($request, 'driver.lease_assigned', $lease, ['driver_id' => $driver->getKey(), 'vehicle_id' => $vehicle->getKey()]);

            return $lease->load('vehicle');
        });

        $driver->loadMissing('user');
        $vehicleLabel = $lease->vehicle
            ? trim(($lease->vehicle->registration_number ?: '').($lease->vehicle->model ? ' · '.$lease->vehicle->model : ''))
            : 'Assigned vehicle';
        NotificationDispatcher::send('lease_activated', (int) $lease->organisation_id, [
            'lease_number' => $lease->lease_number ?: RecordCode::for('agreements', $lease->id),
            'driver_name' => $driver->user?->name ?? 'Driver',
            'vehicle' => $vehicleLabel,
            'amount' => number_format((float) $lease->total_amount, 0),
        ], [
            'agency_id' => $lease->agency_id,
            'users' => $driver->user ? [$driver->user] : [],
        ]);

        return response()->json([
            'message' => 'Pending lease created. Complete the vehicle handover to activate the lease and start installments.',
            'data' => new LeaseResource($lease),
        ], 201);
    }

    private function currentAgency(Request $request, string $permission): Agency
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $membership = $user->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn ($query) => $query->where('code', $permission))
            ->with('agency')
            ->first();

        abort_unless($membership?->agency instanceof Agency, 403, 'This account does not have access to an active agency.');
        abort_unless($membership->agency->status === 'active', 403, 'This agency account is not active.');

        return $membership->agency;
    }

    private function agencyLeaseQuery(Agency $agency): Builder
    {
        return Lease::query()
            ->where('agency_id', $agency->getKey())
            ->with([
                'driver:id,user_id,driver_number',
                'driver.user:id,name,email,phone',
                'vehicle:id,registration_number,manufacturer,model,status',
            ])
            ->withCount([
                'installments',
                'installments as paid_installments_count' => fn (Builder $query) => $query->where('status', 'paid'),
                'installments as due_installments_count' => fn (Builder $query) => $query->where('status', 'due'),
            ])
            ->withSum([
                'installments as paid_installment_amount' => fn (Builder $query) => $query->where('status', 'paid'),
            ], 'amount');
    }

    private function ensureDriverBelongsToAgency(Driver $driver, Agency $agency): void
    {
        abort_unless($driver->agency_id === $agency->getKey(), 404);
    }

    private function ensureSuperadmin(Request $request): void
    {
        abort_unless(
            $request->user()?->memberships()
                ->where('status', 'active')
                ->whereHas('roles', fn ($query) => $query->where('slug', 'superadmin'))
                ->exists(),
            403,
            'Only Superadmin can use this endpoint.',
        );
    }

    private function ensureAgencyBelongsToOrganisation(Agency $agency): void
    {
        abort_unless($agency->organisation_id === Organisation::query()->value('id'), 404);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordAudit(Request $request, string $event, Lease|Payment $subject, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $subject->organisation_id,
            'agency_id' => $subject->agency_id,
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
