<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Driver;
use App\Models\Installment;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\User;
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

class PesapalPaymentController extends Controller
{
    public function initiate(Request $request, PesapalClient $pesapal): JsonResponse
    {
        $values = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'installment_id' => ['required', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_unless($user->email || $user->phone, 422, 'Add an email address or phone number to your driver profile before paying online.');
        abort_if(
            ! app()->environment('local') && (! config('services.pesapal.consumer_key') || ! config('services.pesapal.consumer_secret')),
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
                ->where(function (Builder $query): void {
                    $query->where('status', 'pending')
                        ->orWhere(function (Builder $receivedQuery): void {
                            $receivedQuery->where('status', 'received')->where('payment_method', 'pesapal');
                        });
                })
                ->lockForUpdate()
                ->latest('submitted_at')
                ->first();
        });

        if ($pendingPayment) {
            abort_if($pendingPayment->status === 'received', 409, 'A confirmed payment for this lease is awaiting agency review.');
            if ($pendingPayment->payment_method !== 'pesapal'
                || (int) $pendingPayment->installment_id !== (int) $values['installment_id']
                || number_format((float) $pendingPayment->amount, 2, '.', '') !== number_format((float) $values['amount'], 2, '.', '')) {
                abort(409, 'Another payment is already awaiting confirmation for this lease.');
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
                if ($outstanding <= 0) continue;
                $remainingToAllocate -= min($remainingToAllocate, $outstanding);
                $coveredCount++;
                $dueThrough = $dueInstallment->due_date->toDateString();
                if ($remainingToAllocate <= 0) break;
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
                'payment_method' => 'pesapal',
                'source' => 'driver_app',
                'status' => 'pending',
                'reference' => 'KASIEVPAY'.Str::upper(Str::random(24)),
                'submitted_at' => now(),
            ]);
        });

        if (app()->environment('local')) {
            $payment->update([
                'pesapal_tracking_id' => 'LOCAL-TEST-'.Str::upper(Str::random(24)),
                'pesapal_status' => 'COMPLETED',
            ]);

            return response()->json([
                'message' => 'Local test payment simulated. Continue to submit it for agency review.',
                'data' => [
                    'payment_id' => $payment->getKey(),
                    'checkout_completed' => true,
                    'payment_status' => $payment->status,
                    'gateway_status' => $payment->pesapal_status,
                    'local_simulation' => true,
                ],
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

    private function resumePendingCheckout(Payment $payment, PesapalClient $pesapal): ?JsonResponse
    {
        if ($this->isLocalSimulation($payment)) {
            $this->markLocalSimulation($payment);

            return response()->json([
                'message' => 'Local test payment is ready. Continue to submit it for agency review.',
                'data' => [
                    'checkout_completed' => true,
                    'payment_id' => $payment->getKey(),
                    'payment_status' => $payment->status,
                    'gateway_status' => $payment->pesapal_status,
                    'local_simulation' => true,
                ],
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
                    'gateway_status' => $payment->pesapal_status,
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

    public function status(Request $request, Payment $payment, PesapalClient $pesapal): JsonResponse
    {
        $this->authorizeDriverPayment($request, $payment);
        abort_unless($payment->payment_method === 'pesapal', 404);

        $localSimulation = $this->isLocalSimulation($payment);
        if ($localSimulation) {
            $this->markLocalSimulation($payment);
        } else {
            abort_unless($payment->pesapal_tracking_id, 404);
            $status = $pesapal->transactionStatus($payment->pesapal_tracking_id);
            abort_unless($this->syncStatus($payment, $status), 409, 'Pesapal returned payment details that do not match this installment.');
            $payment->refresh();
        }

        return response()->json([
            'message' => 'Pesapal payment status retrieved.',
            'data' => [
                'payment_id' => $payment->getKey(),
                'installment_id' => $payment->installment_id,
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'payment_status' => $payment->status,
                'gateway_status' => $payment->pesapal_status,
                'reference' => $payment->reference,
                'local_simulation' => $localSimulation,
            ],
        ]);
    }

    public function complete(Request $request, Payment $payment, PesapalClient $pesapal): JsonResponse
    {
        $this->authorizeDriverPayment($request, $payment);
        $localSimulation = $this->isLocalSimulation($payment);
        abort_unless($payment->payment_method === 'pesapal', 404);
        $values = $request->validate([
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($localSimulation) {
            $this->markLocalSimulation($payment);
        } else {
            abort_unless($payment->pesapal_tracking_id, 404);
            $providerStatus = $pesapal->transactionStatus($payment->pesapal_tracking_id);
            abort_unless($this->syncStatus($payment, $providerStatus), 409, 'Pesapal returned payment details that do not match this installment.');
            $payment->refresh();
        }
        abort_unless($payment->pesapal_status === 'COMPLETED', 409, 'Pesapal has not confirmed this payment yet.');

        $attachment = $request->file('attachment');
        $attachmentPath = $attachment?->store('payment-documents', 'local');
        $previousAttachmentPath = $payment->attachment_path;

        try {
            $savedPayment = DB::transaction(function () use ($payment, $values, $attachment, $attachmentPath): Payment {
                $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

                if (in_array($lockedPayment->status, ['paid', 'received'], true)) {
                    $this->saveDriverDetails($lockedPayment, $values, $attachment, $attachmentPath);

                    return $lockedPayment;
                }

                abort_unless($lockedPayment->status === 'pending' && $lockedPayment->pesapal_status === 'COMPLETED', 409, 'This Pesapal payment is not ready to save.');
                $this->saveDriverDetails($lockedPayment, $values, $attachment, $attachmentPath);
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
                ? ($localSimulation ? 'Local test payment submitted for agency review.' : 'Pesapal payment receipt submitted for agency review.')
                : 'Payment record is already confirmed.',
            'data' => new PaymentResource($savedPayment->load(['lease:id,lease_number', 'driver.user:id,name'])),
        ]);
    }

    private function isLocalSimulation(Payment $payment): bool
    {
        return app()->environment('local')
            && $payment->payment_method === 'pesapal'
            && (in_array($payment->status, ['pending', 'received'], true)
                || str_starts_with((string) $payment->pesapal_tracking_id, 'LOCAL-TEST-'));
    }

    private function markLocalSimulation(Payment $payment): void
    {
        $payment->forceFill([
            'pesapal_tracking_id' => 'LOCAL-TEST-'.Str::upper(Str::random(24)),
            'pesapal_status' => 'COMPLETED',
            'pesapal_checkout_url' => null,
        ])->save();
    }

    private function authorizeDriverPayment(Request $request, Payment $payment): void
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $driver = $user->driverProfiles()->where('status', 'active')->first();
        abort_unless($driver instanceof Driver && (int) $payment->driver_id === (int) $driver->getKey(), 404);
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
            'pesapal' => $result,
        ]);

        return rtrim((string) config('services.kasiev.frontend_url'), '/').'/modules/payments/new.php?'.$query;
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
            ->whereDate('due_date', '<=', $through)
            ->orderBy('due_date')
            ->orderBy('installment_number');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
