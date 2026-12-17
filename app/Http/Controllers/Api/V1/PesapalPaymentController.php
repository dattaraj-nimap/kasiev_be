<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\User;
use App\Services\PesapalClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PesapalPaymentController extends Controller
{
    public function initiate(Request $request, PesapalClient $pesapal): JsonResponse
    {
        $values = $request->validate(['amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99']]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->email || $user->phone, 422, 'Add an email address or phone number to your driver profile before paying online.');
        abort_unless(
            config('services.pesapal.consumer_key') && config('services.pesapal.consumer_secret'),
            503,
            'Pesapal sandbox credentials must be configured.',
        );

        $driver = $user->driverProfiles()
            ->where('status', 'active')
            ->whereHas('agency', fn ($query) => $query->where('status', 'active'))
            ->firstOrFail();
        $lease = $driver->leases()->where('status', 'active')->latest('start_date')->first();
        abort_unless($lease, 409, 'There is no active lease to pay.');

        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $pendingPayment = DB::transaction(function () use ($lease): ?Payment {
            $lockedLease = Lease::query()->whereKey($lease->getKey())->lockForUpdate()->firstOrFail();

            return $lockedLease->payments()
                ->where('status', 'pending')
                ->lockForUpdate()
                ->latest('submitted_at')
                ->first();
        });

        if ($pendingPayment) {
            if ($pendingPayment->payment_method !== 'pesapal') {
                abort(409, 'This installment already has a payment awaiting agency confirmation.');
            }

            $resumeResponse = $this->resumePendingCheckout($pendingPayment, $pesapal);
            if ($resumeResponse) {
                return $resumeResponse;
            }
        }

        $payment = DB::transaction(function () use ($lease, $driver, $user, $today, $values): Payment {
            $lockedLease = Lease::query()->whereKey($lease->getKey())->lockForUpdate()->firstOrFail();
            abort_if($lockedLease->payments()->where('status', 'pending')->exists(), 409, 'This installment already has a payment awaiting confirmation.');

            $dueInstallments = $this->dueInstallments($lockedLease, $today, lockForUpdate: true);
            abort_if($dueInstallments->isEmpty(), 409, 'There is no daily installment due today. Payments cannot be made ahead of schedule.');

            $amountDue = $dueInstallments->sum(fn (Installment $installment): float => (float) $installment->amount);
            $amount = number_format((float) $values['amount'], 2, '.', '');
            abort_unless($amount === number_format($amountDue, 2, '.', ''), 422, 'The payment must cover all installments due through today. Partial payments are not accepted.');

            return Payment::query()->create([
                'organisation_id' => $driver->organisation_id,
                'agency_id' => $driver->agency_id,
                'driver_id' => $driver->getKey(),
                'lease_id' => $lockedLease->getKey(),
                'submitted_by_user_id' => $user->getAuthIdentifier(),
                'amount' => $amountDue,
                'installments_covered' => $dueInstallments->count(),
                'due_through' => $today,
                'payment_method' => 'pesapal',
                'source' => 'driver_app',
                'status' => 'pending',
                'reference' => 'KASIEVPAY'.Str::upper(Str::random(24)),
                'submitted_at' => now(),
            ]);
        });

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
            'data' => ['redirect_url' => $order['redirect_url']],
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

        $frontendUrl = rtrim((string) config('services.kasiev.frontend_url'), '/');

        return redirect($frontendUrl.'/modules/payments/list.php?pesapal=returned');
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

        $frontendUrl = rtrim((string) config('services.kasiev.frontend_url'), '/');

        return redirect($frontendUrl.'/modules/payments/list.php?pesapal=cancelled');
    }

    private function resumePendingCheckout(Payment $payment, PesapalClient $pesapal): ?JsonResponse
    {
        abort_unless($payment->pesapal_tracking_id && $payment->pesapal_checkout_url, 409, 'This Pesapal checkout cannot be resumed yet. Its status is still being confirmed.');

        try {
            $providerStatus = $pesapal->transactionStatus($payment->pesapal_tracking_id);
        } catch (Throwable) {
            abort(503, 'Could not verify the pending Pesapal checkout. Please try again shortly.');
        }

        abort_unless($this->syncStatus($payment, $providerStatus), 409, 'Pesapal could not verify this pending checkout. Please contact your agency before starting another payment.');
        $payment->refresh();

        if (in_array($payment->status, ['paid', 'received'], true)) {
            $message = $payment->status === 'paid'
                ? 'This Pesapal payment is already confirmed.'
                : 'Pesapal confirmed this payment. Your agency needs to review the installment balance.';

            return response()->json([
                'message' => $message,
                'data' => ['completed' => true, 'status' => $payment->status],
            ]);
        }

        if ($payment->status === 'rejected') {
            return null;
        }

        return response()->json([
            'message' => 'Resuming your pending Pesapal checkout.',
            'data' => ['redirect_url' => $payment->pesapal_checkout_url, 'resumed' => true],
        ]);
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
            $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            if (in_array($lockedPayment->status, ['paid', 'received'], true)) {
                return;
            }

            $providerStatus = strtoupper((string) ($status['payment_status_description'] ?? 'PENDING'));
            $lockedPayment->pesapal_status = Str::limit($providerStatus, 30, '');

            if ($lockedPayment->status === 'rejected' && $providerStatus !== 'COMPLETED') {
                $lockedPayment->save();

                return;
            }

            if ($providerStatus === 'COMPLETED') {
                $lease = Lease::query()->whereKey($lockedPayment->lease_id)->lockForUpdate()->firstOrFail();
                $dueInstallments = $this->dueInstallments($lease, $lockedPayment->due_through->toDateString());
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
            } elseif (in_array($providerStatus, ['FAILED', 'REVERSED', 'INVALID'], true)) {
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
            ->whereDate('due_date', '<=', $through)
            ->orderBy('due_date')
            ->orderBy('installment_number');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
