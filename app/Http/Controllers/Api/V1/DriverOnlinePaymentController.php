<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Driver;
use App\Models\Installment;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\User;
use App\Services\ClickPesaClient;
use App\Services\PesapalClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DriverOnlinePaymentController extends Controller
{
    public function initiate(Request $request, PesapalClient $pesapal, ClickPesaClient $clickPesa): JsonResponse
    {
        $values = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'installment_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'in:pesapal,clickpesa'],
        ]);
        $provider = (string) ($values['payment_method'] ?? 'pesapal');
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->email || $user->phone, 422, 'Add an email address or phone number to your driver profile before paying online.');
        abort_if($provider === 'pesapal' && ! app()->environment('local') && (! config('services.pesapal.consumer_key') || ! config('services.pesapal.consumer_secret')), 503, 'Pesapal sandbox credentials must be configured.');

        $driver = $user->driverProfiles()
            ->where('status', 'active')
            ->whereHas('agency', fn ($query) => $query->where('status', 'active'))
            ->firstOrFail();
        abort_unless($provider !== 'clickpesa' || $clickPesa->isConfiguredForAgency((int) $driver->agency_id), 503, 'ClickPesa credentials for your agency and the public API URL must be configured before using ClickPesa.');
        $lease = $driver->leases()->where('status', 'active')->latest('start_date')->first();
        abort_unless($lease, 409, 'There is no active lease to pay.');
        $frontendReturnUrl = $this->frontendUrlForRequest($request);

        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $pendingPayment = DB::transaction(function () use ($lease): ?Payment {
            $lockedLease = Lease::query()->whereKey($lease->getKey())->lockForUpdate()->firstOrFail();

            return $lockedLease->payments()
                ->where(function (Builder $query): void {
                    $query->where('status', 'pending')
                        ->orWhere(function (Builder $receivedQuery): void {
                            $receivedQuery->where('status', 'received')->whereIn('payment_method', ['pesapal', 'clickpesa']);
                        });
                })
                ->lockForUpdate()
                ->latest('submitted_at')
                ->first();
        });

        if ($pendingPayment) {
            abort_if($pendingPayment->status === 'received', 409, 'A confirmed payment for this lease is awaiting agency review.');
            if ($this->isLocalSimulation($pendingPayment)) {
                return $this->localSimulationResponse($pendingPayment);
            }
            if ($pendingPayment->payment_method === 'clickpesa' && ! $pendingPayment->clickpesa_order_reference) {
                $pendingPayment->update([
                    'status' => 'rejected',
                    'review_note' => 'The local ClickPesa simulation was replaced by a real gateway checkout.',
                ]);
                $pendingPayment = null;
            }
        }

        if ($pendingPayment) {
            if ($pendingPayment->payment_method !== $provider
                || (int) $pendingPayment->installment_id !== (int) $values['installment_id']
                || number_format((float) $pendingPayment->amount, 2, '.', '') !== number_format((float) $values['amount'], 2, '.', '')) {
                abort(409, 'Another payment is already awaiting confirmation for this lease.');
            }

            $resumeResponse = $this->resumePendingCheckout($pendingPayment, $pesapal, $clickPesa);
            if ($resumeResponse) {
                return $resumeResponse;
            }
        }

        $payment = DB::transaction(function () use ($lease, $driver, $user, $today, $values, $provider, $frontendReturnUrl): Payment {
            $lockedLease = Lease::query()->whereKey($lease->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedLease->payments()->where('status', 'pending')->exists(), 409, 'This installment already has a payment awaiting confirmation.');

            $dueInstallments = $this->dueInstallments($lockedLease, $today, lockForUpdate: true);
            abort_if($dueInstallments->isEmpty(), 409, 'There is no daily installment due today. Payments cannot be made ahead of schedule.');
            $installment = $dueInstallments->first(fn (Installment $dueInstallment): bool => (int) $dueInstallment->getKey() === (int) $values['installment_id']);
            abort_unless($installment && (int) $dueInstallments->first()->getKey() === (int) $installment->getKey(), 409, 'Pay the first due installment before paying a later installment.');
            $amount = number_format((float) $values['amount'], 2, '.', '');
            $availableDue = $dueInstallments->sum(fn (Installment $dueInstallment): float => max(0, (float) $dueInstallment->amount - (float) $dueInstallment->paid_amount));
            abort_unless((float) $amount <= $availableDue, 422, 'The amount cannot be more than the overdue and today installment balance.');

            $remainingToAllocate = (float) $amount;
            $coveredCount = 0;
            $dueThrough = $installment->due_date->toDateString();
            foreach ($dueInstallments as $dueInstallment) {
                $outstanding = max(0, (float) $dueInstallment->amount - (float) $dueInstallment->paid_amount);
                if ($outstanding <= 0) {
                    continue;
                }
                $remainingToAllocate -= min($remainingToAllocate, $outstanding);
                $coveredCount++;
                $dueThrough = $dueInstallment->due_date->toDateString();
                if ($remainingToAllocate <= 0) {
                    break;
                }
            }

            return Payment::query()->create([
                'organisation_id' => $driver->organisation_id,
                'agency_id' => $driver->agency_id,
                'driver_id' => $driver->getKey(),
                'lease_id' => $lockedLease->getKey(),
                'installment_id' => $installment->getKey(),
                'submitted_by_user_id' => $user->getAuthIdentifier(),
                'amount' => $amount,
                'installments_covered' => $coveredCount,
                'due_through' => $dueThrough,
                'payment_method' => $provider,
                'frontend_return_url' => $frontendReturnUrl,
                'source' => 'driver_app',
                'status' => 'pending',
                'reference' => 'KASIEVPAY'.Str::upper(Str::random(24)),
                'submitted_at' => now(),
            ]);
        });

        if (app()->environment('local') && $provider === 'pesapal') {
            return $this->completeLocalSimulation($payment);
        }

        if ($provider === 'clickpesa') {
            try {
                $order = $clickPesa->submitCheckout($payment, $user);
                $payment->update([
                    'clickpesa_order_reference' => $order['order_reference'],
                    'clickpesa_checkout_url' => $order['checkout_url'],
                    'clickpesa_status' => 'PENDING',
                ]);
            } catch (Throwable $exception) {
                $payment->update(['status' => 'rejected', 'review_note' => Str::limit($exception->getMessage(), 500)]);
                throw $exception;
            }

            return response()->json([
                'message' => 'Opening ClickPesa secure checkout.',
                'data' => ['payment_id' => $payment->getKey(), 'redirect_url' => $order['checkout_url']],
            ], 201);
        }

        try {
            $order = $pesapal->submitOrder($payment, $user);
            $payment->update([
                'pesapal_tracking_id' => $order['order_tracking_id'],
                'pesapal_checkout_url' => $order['redirect_url'],
            ]);
        } catch (Throwable $exception) {
            $payment->update(['status' => 'rejected', 'review_note' => Str::limit($exception->getMessage(), 500)]);
            throw $exception;
        }

        return response()->json([
            'message' => 'Opening Pesapal secure checkout.',
            'data' => ['payment_id' => $payment->getKey(), 'redirect_url' => $order['redirect_url']],
        ], 201);
    }

    public function initiateForAgency(Request $request, Driver $driver, PesapalClient $pesapal): JsonResponse
    {
        $values = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'installment_id' => ['required', 'integer', 'min:1'],
            'lease_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:pesapal'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->authorizeAgencyDriver($user, $driver);
        abort_unless($driver->user && ($driver->user->email || $driver->user->phone), 422, 'Add an email address or phone number to this driver profile before paying online.');

        $pendingPayment = $driver->payments()
            ->where('status', 'pending')
            ->where('payment_method', 'pesapal')
            ->latest('submitted_at')
            ->first();
        if ($pendingPayment && $this->isLocalSimulation($pendingPayment)) {
            return $this->localSimulationResponse($pendingPayment);
        }

        $lease = $driver->leases()
            ->whereKey((int) $values['lease_id'])
            ->where('status', 'active')
            ->first();
        abort_unless($lease, 409, 'The selected driver lease is no longer active. Refresh and try again.');
        $today = now('Africa/Dar_es_Salaam')->toDateString();

        $payment = DB::transaction(function () use ($driver, $lease, $user, $today, $values, $request): Payment {
            $lockedLease = Lease::query()->whereKey($lease->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedLease->payments()->where('status', 'pending')->exists(), 409, 'This driver already has a payment awaiting confirmation.');
            $dueInstallments = $lockedLease->installments()
                ->where('status', 'due')
                ->whereColumn('paid_amount', '<', 'amount')
                ->whereDate('due_date', '<=', $today)
                ->orderBy('due_date')
                ->orderBy('installment_number')
                ->lockForUpdate()
                ->get();
            abort_if($dueInstallments->isEmpty(), 409, 'There is no overdue or due-today installment to pay.');
            abort_unless((int) $dueInstallments->first()->getKey() === (int) $values['installment_id'], 409, 'Pay the oldest due installment first.');

            $amountCents = (int) round((float) $values['amount'] * 100);
            $availableCents = $dueInstallments->sum(fn (Installment $installment): int => max(
                0,
                (int) round(((float) $installment->amount - (float) $installment->paid_amount) * 100),
            ));
            abort_unless($amountCents > 0 && $amountCents <= $availableCents, 422, 'Amount cannot be more than this driver’s overdue and due-today balance.');

            $remainingCents = $amountCents;
            $allocation = [];
            $dueThrough = $dueInstallments->first()->due_date->toDateString();
            foreach ($dueInstallments as $installment) {
                if ($remainingCents <= 0) {
                    break;
                }

                $balanceCents = max(0, (int) round(((float) $installment->amount - (float) $installment->paid_amount) * 100));
                if ($balanceCents === 0) {
                    continue;
                }

                $appliedCents = min($remainingCents, $balanceCents);
                $allocation[] = [
                    'installment_id' => (int) $installment->getKey(),
                    'installment_number' => (int) $installment->installment_number,
                    'due_date' => $installment->due_date->toDateString(),
                    'balance_before' => number_format($balanceCents / 100, 2, '.', ''),
                    'amount_applied' => number_format($appliedCents / 100, 2, '.', ''),
                    'balance_after' => number_format(($balanceCents - $appliedCents) / 100, 2, '.', ''),
                    'status' => $appliedCents === $balanceCents ? 'paid' : 'partial',
                ];
                $remainingCents -= $appliedCents;
                $dueThrough = $installment->due_date->toDateString();
            }
            abort_unless($remainingCents === 0, 409, 'Installment balances changed. Refresh and try again.');

            return Payment::query()->create([
                'organisation_id' => $driver->organisation_id,
                'agency_id' => $driver->agency_id,
                'driver_id' => $driver->getKey(),
                'lease_id' => $lockedLease->getKey(),
                'installment_id' => $dueInstallments->first()->getKey(),
                'submitted_by_user_id' => $user->getAuthIdentifier(),
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'installments_covered' => count($allocation),
                'installment_allocation' => $allocation,
                'due_through' => $dueThrough,
                'payment_method' => 'pesapal',
                'source' => 'agent_staff',
                'status' => 'pending',
                'reference' => 'KASIEVPAY'.Str::upper(Str::random(24)),
                'name' => 'Payment collected for '.$driver->user?->name,
                'payer' => $driver->user?->name,
                'currency' => 'TZS',
                'submitted_at' => now(),
                'frontend_return_url' => $this->frontendUrlForRequest($request),
            ]);
        });

        if (app()->environment('local')) {
            return $this->completeLocalSimulation($payment);
        }

        try {
            $order = $pesapal->submitOrder($payment, $driver->user);
            $payment->update([
                'pesapal_tracking_id' => $order['order_tracking_id'],
                'pesapal_checkout_url' => $order['redirect_url'],
            ]);
        } catch (Throwable $exception) {
            $payment->update(['status' => 'rejected', 'review_note' => Str::limit($exception->getMessage(), 500)]);
            throw $exception;
        }

        return response()->json([
            'message' => 'Opening Pesapal secure checkout for the selected driver.',
            'data' => ['payment_id' => $payment->getKey(), 'redirect_url' => $order['redirect_url']],
        ], 201);
    }

    public function callback(Request $request, PesapalClient $pesapal): RedirectResponse
    {
        $trackingId = (string) $request->query('OrderTrackingId', '');
        $merchantReference = (string) $request->query('OrderMerchantReference', '');

        if ($trackingId !== '' && $merchantReference !== '') {
            $payment = Payment::query()->where('reference', $merchantReference)->where('payment_method', 'pesapal')->first();
            if ($payment && $payment->pesapal_tracking_id === $trackingId) {
                try {
                    $this->syncStatus($payment, $pesapal->transactionStatus($trackingId));
                } catch (Throwable) {
                    // The IPN will retry status verification if the provider is temporarily unavailable.
                }
            }
        }

        if (! isset($payment) || ! $payment->installment_id) {
            return redirect(rtrim((string) config('services.kasiev.frontend_url'), '/').'/modules/payments/list.php?pesapal=returned');
        }

        return redirect($this->paymentPageUrl($payment, 'returned'));
    }

    public function cancel(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('reference', '');
        $payment = Payment::query()->where('reference', $reference)->where('payment_method', 'pesapal')->first();

        if ($payment && $payment->status === 'pending') {
            $payment->update([
                'status' => 'rejected',
                'pesapal_status' => 'CANCELLED',
                'review_note' => 'Pesapal checkout was cancelled.',
            ]);
        }

        if ($payment?->installment_id) {
            return redirect($this->paymentPageUrl($payment, 'cancelled'));
        }

        return redirect(rtrim((string) config('services.kasiev.frontend_url'), '/').'/modules/payments/list.php?pesapal=cancelled');
    }

    public function clickPesaCallback(Request $request, ClickPesaClient $clickPesa): JsonResponse
    {
        $orderReference = (string) $request->input('data.orderReference', $request->input('orderReference', ''));
        $payment = Payment::query()
            ->where('payment_method', 'clickpesa')
            ->where('clickpesa_order_reference', $orderReference)
            ->first();

        abort_unless($payment, 404, 'ClickPesa payment reference was not found.');
        $providerStatus = $clickPesa->paymentStatus($payment);
        abort_unless($this->syncClickPesaStatus($payment, $providerStatus), 409, 'ClickPesa returned payment details that do not match this payment.');

        return response()->json(['message' => 'ClickPesa payment status received.']);
    }

    public function clickPesaReturn(Request $request, ClickPesaClient $clickPesa): RedirectResponse
    {
        $orderReference = (string) $request->query('orderReference', $request->query('OrderReference', ''));
        $payment = Payment::query()
            ->where('payment_method', 'clickpesa')
            ->where('clickpesa_order_reference', $orderReference)
            ->first();

        if (! $payment) {
            return redirect(rtrim((string) config('services.kasiev.frontend_url'), '/').'/modules/payments/list.php?clickpesa=returned');
        }

        try {
            $providerStatus = $clickPesa->paymentStatus($payment);
            $this->syncClickPesaStatus($payment, $providerStatus);
        } catch (Throwable) {
            // The payment status endpoint will verify the checkout again when the driver returns.
        }

        return redirect($this->paymentPageUrl($payment, 'returned'));
    }

    private function resumePendingCheckout(Payment $payment, PesapalClient $pesapal, ClickPesaClient $clickPesa): ?JsonResponse
    {
        if ($payment->payment_method === 'pesapal' && str_starts_with((string) $payment->pesapal_tracking_id, 'LOCAL-TEST-')) {
            $payment->update([
                'status' => 'rejected',
                'review_note' => 'The local Pesapal simulation was replaced by a real gateway checkout.',
            ]);

            return null;
        }

        if ($payment->payment_method === 'clickpesa') {
            try {
                $providerStatus = $clickPesa->paymentStatus($payment);
            } catch (Throwable) {
                abort(503, 'Could not verify the pending ClickPesa checkout. Please try again shortly.');
            }

            abort_unless($this->syncClickPesaStatus($payment, $providerStatus), 409, 'ClickPesa returned payment details that do not match this installment.');
            $payment->refresh();

            if ($payment->clickpesa_status === 'SUCCESS') {
                return response()->json([
                    'message' => 'ClickPesa confirmed this payment. Continue to review and save it.',
                    'data' => [
                        'checkout_completed' => true,
                        'payment_id' => $payment->getKey(),
                        'payment_status' => $payment->status,
                        'payment_method' => $payment->payment_method,
                        'gateway_status' => $payment->clickpesa_status,
                    ],
                ]);
            }

            if ($payment->status === 'rejected') {
                return null;
            }

            abort_unless($payment->clickpesa_checkout_url, 409, 'This ClickPesa checkout cannot be resumed yet. Its status is still being confirmed.');

            return response()->json([
                'message' => 'Resuming your pending ClickPesa checkout.',
                'data' => ['payment_id' => $payment->getKey(), 'redirect_url' => $payment->clickpesa_checkout_url, 'resumed' => true],
            ]);
        }

        abort_unless($payment->pesapal_tracking_id && $payment->pesapal_checkout_url, 409, 'This Pesapal checkout cannot be resumed yet. Its status is still being confirmed.');

        try {
            $providerStatus = $pesapal->transactionStatus($payment->pesapal_tracking_id);
        } catch (Throwable) {
            abort(503, 'Could not verify the pending Pesapal checkout. Please try again shortly.');
        }

        abort_unless($this->syncStatus($payment, $providerStatus), 409, 'Pesapal could not verify this pending checkout. Please contact your agency before starting another payment.');
        $payment->refresh();

        if ($payment->pesapal_status === 'COMPLETED' || in_array($payment->status, ['paid', 'received'], true)) {
            return response()->json([
                'message' => 'Pesapal confirmed this payment. Continue to review and save it.',
                'data' => [
                    'checkout_completed' => true,
                    'payment_id' => $payment->getKey(),
                    'payment_status' => $payment->status,
                    'gateway_status' => $this->gatewayStatus($payment),
                ],
            ]);
        }

        if ($payment->status === 'rejected') {
            return null;
        }

        return response()->json([
            'message' => 'Resuming your pending Pesapal checkout.',
            'data' => ['payment_id' => $payment->getKey(), 'redirect_url' => $payment->pesapal_checkout_url, 'resumed' => true],
        ]);
    }

    public function status(Request $request, Payment $payment, PesapalClient $pesapal, ClickPesaClient $clickPesa): JsonResponse
    {
        $this->authorizeDriverPayment($request, $payment);
        abort_unless(in_array($payment->payment_method, ['pesapal', 'clickpesa'], true), 404);

        if ($this->isLocalSimulation($payment)) {
            $status = $this->gatewayStatus($payment);
        } elseif ($payment->payment_method === 'clickpesa') {
            $status = $clickPesa->paymentStatus($payment);
            abort_unless($this->syncClickPesaStatus($payment, $status), 409, 'ClickPesa returned payment details that do not match this installment.');
            $payment->refresh();
        } else {
            abort_unless($payment->pesapal_tracking_id, 404);
            $status = $pesapal->transactionStatus($payment->pesapal_tracking_id);
            abort_unless($this->syncStatus($payment, $status), 409, 'Pesapal returned payment details that do not match this installment.');
            $payment->refresh();
        }

        return response()->json([
            'message' => ucfirst((string) $payment->payment_method).' payment status retrieved.',
            'data' => [
                'payment_id' => $payment->getKey(),
                'installment_id' => $payment->installment_id,
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'payment_status' => $payment->status,
                'gateway_status' => $this->gatewayStatus($payment),
                'reference' => $payment->reference,
                'local_simulation' => $this->isLocalSimulation($payment),
            ],
        ]);
    }

    public function complete(Request $request, Payment $payment, PesapalClient $pesapal, ClickPesaClient $clickPesa): JsonResponse
    {
        $this->authorizeDriverPayment($request, $payment);
        abort_unless(in_array($payment->payment_method, ['pesapal', 'clickpesa'], true), 404);
        $values = $request->validate([
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($this->isLocalSimulation($payment)) {
            // Local checkout simulation keeps the payment flow testable without contacting Pesapal.
        } elseif ($payment->payment_method === 'clickpesa') {
            $providerStatus = $clickPesa->paymentStatus($payment);
            abort_unless($this->syncClickPesaStatus($payment, $providerStatus), 409, 'ClickPesa returned payment details that do not match this installment.');
            $payment->refresh();
        } else {
            abort_unless($payment->pesapal_tracking_id, 404);
            $providerStatus = $pesapal->transactionStatus($payment->pesapal_tracking_id);
            abort_unless($this->syncStatus($payment, $providerStatus), 409, 'Pesapal returned payment details that do not match this installment.');
            $payment->refresh();
        }
        abort_unless($this->gatewayConfirmed($payment), 409, ucfirst((string) $payment->payment_method).' has not confirmed this payment yet.');

        $attachment = $request->file('attachment');
        $attachmentPath = $attachment?->store('payment-documents', 'local');
        $previousAttachmentPath = $payment->attachment_path;

        try {
            $savedPayment = DB::transaction(function () use ($request, $payment, $values, $attachment, $attachmentPath): Payment {
                $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

                if (in_array($lockedPayment->status, ['paid', 'received'], true)) {
                    $this->saveDriverDetails($lockedPayment, $values, $attachment, $attachmentPath);

                    return $lockedPayment;
                }

                abort_unless($lockedPayment->status === 'pending' && $this->gatewayConfirmed($lockedPayment), 409, 'This online payment is not ready to save.');
                $this->saveDriverDetails($lockedPayment, $values, $attachment, $attachmentPath);

                if ($lockedPayment->source === 'agent_staff') {
                    $this->applyAgencyGatewayPayment($lockedPayment, $request->user());

                    return $lockedPayment->refresh();
                }

                $lockedPayment->driver_submitted_at = now();
                $lockedPayment->save();

                return $lockedPayment;
            });
        } catch (Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        if ($attachmentPath && $previousAttachmentPath && $previousAttachmentPath !== $savedPayment->attachment_path) {
            Storage::disk('local')->delete($previousAttachmentPath);
        }

        return response()->json([
            'message' => $savedPayment->status === 'pending'
                ? ucfirst((string) $savedPayment->payment_method).' payment receipt submitted for agency review.'
                : ($savedPayment->source === 'agent_staff'
                    ? 'Pesapal payment confirmed and applied to the driver installments.'
                    : 'Payment record is already confirmed.'),
            'data' => new PaymentResource($savedPayment->load(['lease:id,lease_number', 'driver.user:id,name'])),
        ]);
    }

    private function gatewayStatus(Payment $payment): ?string
    {
        return $payment->payment_method === 'clickpesa'
            ? $payment->clickpesa_status
            : $payment->pesapal_status;
    }

    private function gatewayConfirmed(Payment $payment): bool
    {
        if ($this->isLocalSimulation($payment)) {
            return true;
        }

        $expectedStatus = $payment->payment_method === 'clickpesa' ? 'SUCCESS' : 'COMPLETED';

        return $this->gatewayStatus($payment) === $expectedStatus;
    }

    private function isLocalSimulation(Payment $payment): bool
    {
        return app()->environment('local')
            && $payment->payment_method === 'pesapal'
            && str_starts_with((string) $payment->pesapal_tracking_id, 'LOCAL-TEST-');
    }

    private function completeLocalSimulation(Payment $payment): JsonResponse
    {
        $payment->update([
            'pesapal_tracking_id' => 'LOCAL-TEST-'.Str::upper(Str::random(24)),
            'pesapal_checkout_url' => null,
            'pesapal_status' => 'COMPLETED',
        ]);

        return $this->localSimulationResponse($payment->refresh());
    }

    private function localSimulationResponse(Payment $payment): JsonResponse
    {
        return response()->json([
            'message' => 'Local test mode skipped Pesapal checkout.',
            'data' => [
                'checkout_completed' => true,
                'local_simulation' => true,
                'payment_id' => $payment->getKey(),
                'installment_id' => $payment->installment_id,
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'payment_status' => $payment->status,
                'gateway_status' => $payment->pesapal_status,
                'reference' => $payment->reference,
            ],
        ]);
    }

    private function applyAgencyGatewayPayment(Payment $payment, ?User $user): void
    {
        abort_unless($user instanceof User, 401);
        Lease::query()->whereKey($payment->lease_id)->lockForUpdate()->firstOrFail();
        $allocations = $payment->installment_allocation ?? [];
        abort_unless($allocations !== [], 409, 'This payment has no saved installment allocation.');

        foreach ($allocations as $allocation) {
            $installment = Installment::query()
                ->where('lease_id', $payment->lease_id)
                ->whereKey((int) ($allocation['installment_id'] ?? 0))
                ->lockForUpdate()
                ->firstOrFail();
            $amountAppliedCents = (int) round((float) ($allocation['amount_applied'] ?? 0) * 100);
            $currentPaidCents = (int) round((float) $installment->paid_amount * 100);
            $installmentAmountCents = (int) round((float) $installment->amount * 100);
            abort_unless(
                $installment->status === 'due'
                    && $amountAppliedCents > 0
                    && $currentPaidCents + $amountAppliedCents <= $installmentAmountCents,
                409,
                'Installment balances changed. Refresh the driver account before confirming this payment.',
            );

            $newPaidCents = $currentPaidCents + $amountAppliedCents;
            $isPaid = $newPaidCents === $installmentAmountCents;
            $installment->update([
                'paid_amount' => number_format($newPaidCents / 100, 2, '.', ''),
                'status' => $isPaid ? 'paid' : 'due',
                'paid_at' => $isPaid ? now() : null,
            ]);
        }

        $payment->forceFill([
            'status' => 'paid',
            'reviewed_by_user_id' => $user->getAuthIdentifier(),
            'reviewed_at' => now(),
            'payment_date' => now('Africa/Dar_es_Salaam')->toDateString(),
            'settled_date' => now('Africa/Dar_es_Salaam')->toDateString(),
        ])->save();
    }

    /** @param array<string, mixed> $status */
    private function syncClickPesaStatus(Payment $payment, array $status): bool
    {
        $providerStatus = strtoupper((string) ($status['status'] ?? 'PENDING'));
        $orderReference = (string) ($status['orderReference'] ?? '');

        if ($orderReference !== $payment->clickpesa_order_reference) {
            return false;
        }

        if ($providerStatus === 'SUCCESS'
            && (number_format((float) ($status['collectedAmount'] ?? 0), 2, '.', '') !== number_format((float) $payment->amount, 2, '.', '')
                || strtoupper((string) ($status['collectedCurrency'] ?? '')) !== 'TZS')) {
            return false;
        }

        DB::transaction(function () use ($payment, $providerStatus): void {
            $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            if (in_array($lockedPayment->status, ['paid', 'received'], true)) {
                return;
            }

            $lockedPayment->clickpesa_status = Str::limit($providerStatus, 30, '');

            if ($providerStatus === 'SUCCESS' && $lockedPayment->status === 'rejected') {
                $lockedPayment->status = 'pending';
                $lockedPayment->review_note = null;
            } elseif (in_array($providerStatus, ['FAILED', 'CANCELLED', 'REVERSED', 'INVALID'], true)) {
                $lockedPayment->status = 'rejected';
                $lockedPayment->review_note = 'ClickPesa payment '.$providerStatus.'.';
            }

            $lockedPayment->save();
        });

        return true;
    }

    private function authorizeDriverPayment(Request $request, Payment $payment): void
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $driver = $user->driverProfiles()->where('status', 'active')->first();
        if ($driver instanceof Driver && (int) $payment->driver_id === (int) $driver->getKey()) {
            return;
        }

        abort_unless(
            $payment->source === 'agent_staff'
                && $user->memberships()
                    ->where('status', 'active')
                    ->where('agency_id', $payment->agency_id)
                    ->whereHas('roles.permissions', fn (Builder $query) => $query->where('code', 'manage_collections'))
                    ->exists(),
            404,
        );
    }

    private function authorizeAgencyDriver(User $user, Driver $driver): void
    {
        abort_unless(
            $driver->status === 'active'
                && $user->memberships()
                    ->where('status', 'active')
                    ->where('agency_id', $driver->agency_id)
                    ->whereHas('roles.permissions', fn (Builder $query) => $query->where('code', 'manage_collections'))
                    ->exists(),
            404,
        );
    }

    /** @param array<string, mixed> $values */
    private function saveDriverDetails(Payment $payment, array $values, ?UploadedFile $attachment, ?string $attachmentPath): void
    {
        if ($attachmentPath) {
            $payment->attachment_path = $attachmentPath;
            $payment->attachment_name = $attachment?->getClientOriginalName();
        }

        if (array_key_exists('notes', $values)) {
            $payment->notes = $values['notes'];
        }
        $payment->save();
    }

    private function paymentPageUrl(Payment $payment, string $result): string
    {
        $query = http_build_query([
            'installment_id' => $payment->installment_id,
            'amount' => $payment->amount,
            'payment_id' => $payment->getKey(),
            ...($payment->source === 'agent_staff' ? ['driver_id' => $payment->driver_id] : []),
            $payment->payment_method => $result,
        ]);

        $frontendUrl = $payment->frontend_return_url ?: config('services.kasiev.frontend_url');

        return rtrim((string) $frontendUrl, '/').'/modules/payments/new.php?'.$query;
    }

    private function frontendUrlForRequest(Request $request): string
    {
        $origin = (string) ($request->headers->get('origin') ?: $request->headers->get('referer'));
        $host = strtolower((string) parse_url($origin, PHP_URL_HOST));

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            ? (string) config('services.kasiev.local_frontend_url')
            : (string) config('services.kasiev.frontend_url');
    }

    public function ipn(Request $request, PesapalClient $pesapal): JsonResponse
    {
        $trackingId = (string) $request->input('OrderTrackingId', $request->query('OrderTrackingId', ''));
        $merchantReference = (string) $request->input('OrderMerchantReference', $request->query('OrderMerchantReference', ''));
        $payment = Payment::query()->where('reference', $merchantReference)->where('payment_method', 'pesapal')->first();

        if (! $payment || ! $trackingId || $payment->pesapal_tracking_id !== $trackingId) {
            return response()->json(['orderNotificationType' => 'IPNCHANGE', 'orderTrackingId' => $trackingId, 'orderMerchantReference' => $merchantReference, 'status' => 500]);
        }

        $this->syncStatus($payment, $pesapal->transactionStatus($trackingId));

        return response()->json(['orderNotificationType' => 'IPNCHANGE', 'orderTrackingId' => $trackingId, 'orderMerchantReference' => $merchantReference, 'status' => 200]);
    }

    /** @param array<string, mixed> $status */
    private function syncStatus(Payment $payment, array $status): bool
    {
        if (($status['merchant_reference'] ?? null) !== $payment->reference
            || number_format((float) ($status['amount'] ?? 0), 2, '.', '') !== number_format((float) $payment->amount, 2, '.', '')
            || strtoupper((string) ($status['currency'] ?? '')) !== 'TZS') {
            return false;
        }

        DB::transaction(function () use ($payment, $status): void {
            $providerStatus = strtoupper((string) ($status['payment_status_description'] ?? 'PENDING'));
            $legacyLease = $providerStatus === 'COMPLETED' && ! $payment->installment_id
                ? Lease::query()->whereKey($payment->lease_id)->lockForUpdate()->firstOrFail()
                : null;
            $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            if (in_array($lockedPayment->status, ['paid', 'received'], true)) {
                return;
            }

            $lockedPayment->pesapal_status = Str::limit($providerStatus, 30, '');

            if ($providerStatus === 'COMPLETED') {
                if ($legacyLease) {
                    $dueInstallments = $this->dueInstallments($legacyLease, $lockedPayment->due_through->toDateString());
                    $coversDue = $dueInstallments->count() === $lockedPayment->installments_covered
                        && number_format((float) $dueInstallments->sum(fn (Installment $installment): float => (float) $installment->amount), 2, '.', '')
                            === number_format((float) $lockedPayment->amount, 2, '.', '');

                    if ($coversDue) {
                        foreach ($dueInstallments as $installment) {
                            $installment->update(['status' => 'paid', 'paid_at' => now()]);
                        }
                        $lockedPayment->status = 'paid';
                        $lockedPayment->reviewed_at = now();
                        $lockedPayment->settled_date = now('Africa/Dar_es_Salaam')->toDateString();
                    } else {
                        $lockedPayment->status = 'received';
                        $lockedPayment->review_note = 'Pesapal confirmed payment; installment balance changed and needs agency review.';
                    }
                } elseif ($lockedPayment->status === 'rejected') {
                    $lockedPayment->status = 'pending';
                    $lockedPayment->review_note = null;
                }
            } elseif (in_array($providerStatus, ['FAILED', 'CANCELLED', 'REVERSED', 'INVALID'], true)) {
                $lockedPayment->status = 'rejected';
                $lockedPayment->review_note = 'Pesapal payment '.$providerStatus.'.';
            }

            $lockedPayment->save();
        });

        return true;
    }

    /** @return Collection<int, Installment> */
    private function dueInstallments(Lease $lease, string $through, bool $lockForUpdate = false): Collection
    {
        $query = $lease->installments()
            ->where('status', 'due')
            ->whereColumn('paid_amount', '<', 'amount')
            ->whereDate('due_date', '<=', $through)
            ->orderBy('due_date')
            ->orderBy('installment_number');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
