<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDriverSupportRequest;
use App\Http\Requests\SubmitDriverPaymentRequest;
use App\Http\Resources\DriverResource;
use App\Http\Resources\LeaseResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SupportRequestResource;
use App\Models\Driver;
use App\Models\Installment;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\SupportRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverPortalController extends Controller
{
    public function profile(Request $request): DriverResource
    {
        $driver = $this->currentDriver($request);

        return new DriverResource($driver->load(['agency:id,name,phone,email', 'region:id,name']));
    }

    public function dashboard(Request $request): JsonResponse
    {
        $driver = $this->currentDriver($request);
        $lease = $this->activeLease($driver);

        if (! $lease) {
            return response()->json([
                'data' => [
                    'driver' => new DriverResource($driver->load(['agency:id,name,phone', 'region:id,name'])),
                    'lease' => null,
                    'amount_due' => '0.00',
                    'due_today' => '0.00',
                    'arrears' => '0.00',
                    'remaining_balance' => '0.00',
                    'paid_installments' => 0,
                    'installment_count' => 0,
                    'next_due_date' => null,
                ],
            ]);
        }

        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $installmentRows = $lease->installments()->orderBy('due_date')->orderBy('installment_number')->get();
        $outstanding = fn (Installment $installment): float => max(0, (float) $installment->amount - (float) $installment->paid_amount);
        $dueToday = $installmentRows->where('status', 'due')->filter(fn (Installment $i): bool => $i->due_date->toDateString() === $today)->sum($outstanding);
        $arrears = $installmentRows->where('status', 'due')->filter(fn (Installment $i): bool => $i->due_date->toDateString() < $today)->sum($outstanding);
        $amountDue = $installmentRows->where('status', 'due')->filter(fn (Installment $i): bool => $i->due_date->toDateString() <= $today)->sum($outstanding);
        $remainingBalance = $installmentRows->where('status', 'due')->sum($outstanding);
        $nextDueDate = $installmentRows->first(fn (Installment $i): bool => $i->status === 'due' && $outstanding($i) > 0 && $i->due_date->toDateString() >= $today)?->due_date;

        return response()->json([
            'data' => [
                'driver' => new DriverResource($driver->load(['agency:id,name,phone', 'region:id,name'])),
                'lease' => new LeaseResource($lease->load('vehicle')),
                'amount_due' => number_format((float) $amountDue, 2, '.', ''),
                'due_today' => number_format((float) $dueToday, 2, '.', ''),
                'arrears' => number_format((float) $arrears, 2, '.', ''),
                'remaining_balance' => number_format((float) $remainingBalance, 2, '.', ''),
                'paid_installments' => $installmentRows->where('status', 'paid')->count(),
                'installment_count' => $lease->installment_count,
                'next_due_date' => $nextDueDate,
            ],
        ]);
    }

    public function lease(Request $request): JsonResponse
    {
        $lease = $this->activeLease($this->currentDriver($request));

        return response()->json(['data' => $lease ? new LeaseResource($lease->load('vehicle')) : null]);
    }

    public function installments(Request $request): JsonResponse
    {
        $driver = $this->currentDriver($request);
        $lease = $this->activeLease($driver);

        if (! $lease) {
            return response()->json(['data' => [], 'message' => 'No active lease is assigned to this driver.']);
        }

        $installments = $lease->installments()
            ->orderBy('installment_number')
            ->get();
        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $dueThroughToday = $installments->filter(fn (Installment $installment): bool => $installment->status === 'due'
            && $installment->due_date->toDateString() <= $today
        );
        $firstDue = $dueThroughToday->first(fn (Installment $installment): bool => (float) $installment->paid_amount < (float) $installment->amount);
        $dueBalance = $dueThroughToday->sum(fn (Installment $installment): float => max(0, (float) $installment->amount - (float) $installment->paid_amount));

        return response()->json([
            'data' => $installments->map(fn (Installment $installment): array => [
                'id' => $installment->id,
                'installment_number' => $installment->installment_number,
                'due_date' => $installment->due_date->toDateString(),
                'amount' => $installment->amount,
                'paid_amount' => $installment->paid_amount,
                'amount_remaining' => number_format(max(0, (float) $installment->amount - (float) $installment->paid_amount), 2, '.', ''),
                'can_pay' => $firstDue && (int) $installment->getKey() === (int) $firstDue->getKey(),
                'status' => (float) $installment->paid_amount >= (float) $installment->amount
                    ? 'paid'
                    : ($installment->status === 'due' && $installment->due_date->toDateString() < $today
                        ? 'missed'
                        : $installment->status),
                'paid_at' => $installment->paid_at?->toISOString(),
            ]),
            'due_balance' => number_format((float) $dueBalance, 2, '.', ''),
        ]);
    }

    public function payments(Request $request): AnonymousResourceCollection
    {
        $driver = $this->currentDriver($request);

        return PaymentResource::collection(
            Payment::query()
                ->where('driver_id', $driver->getKey())
                ->with('lease:id,lease_number')
                ->latest('submitted_at')
                ->paginate(min(100, max(1, (int) $request->query('per_page', 30))))
                ->withQueryString(),
        );
    }

    public function submitPayment(SubmitDriverPaymentRequest $request): JsonResponse
    {
        $driver = $this->currentDriver($request);
        $lease = $this->activeLease($driver);
        abort_unless($lease, 409, 'There is no active lease to pay.');

        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $dueInstallments = $lease->installments()
            ->where('status', 'due')
            ->whereDate('due_date', '<=', $today)
            ->orderBy('due_date')
            ->orderBy('installment_number')
            ->get();
        abort_if($dueInstallments->isEmpty(), 409, 'There is no daily installment due today. Payments cannot be made ahead of schedule.');

        $amountDue = $dueInstallments->sum(fn (Installment $installment): float => (float) $installment->amount);
        $amount = number_format((float) $request->validated('amount'), 2, '.', '');
        abort_unless($amount === number_format($amountDue, 2, '.', ''), 422, 'The payment must cover all installments due through today. Partial payments are not accepted.');
        abort_if(
            $lease->payments()->where('status', 'pending')->exists(),
            409,
            'This installment already has a payment awaiting agency confirmation.',
        );

        $payment = Payment::query()->create([
            'organisation_id' => $driver->organisation_id,
            'agency_id' => $driver->agency_id,
            'driver_id' => $driver->getKey(),
            'lease_id' => $lease->getKey(),
            'submitted_by_user_id' => $request->user()->getAuthIdentifier(),
            'amount' => $amountDue,
            'installments_covered' => $dueInstallments->count(),
            'due_through' => $today,
            'payment_method' => $request->validated('payment_method'),
            'source' => 'driver_app',
            'status' => 'pending',
            'reference' => $request->validated('reference'),
            'submitted_at' => now(),
        ]);

        return response()->json([
            'message' => 'Payment submitted. The agency must confirm it before the installment is marked paid.',
            'data' => new PaymentResource($payment->load('lease:id,lease_number')),
        ], 201);
    }

    public function alerts(Request $request): JsonResponse
    {
        $driver = $this->currentDriver($request);
        $lease = $this->activeLease($driver);
        $alerts = [];

        if ($lease) {
            $today = now('Africa/Dar_es_Salaam')->toDateString();
            $missed = $lease->installments()
                ->where('status', 'due')
                ->whereDate('due_date', '<', $today)
                ->orderBy('due_date')
                ->get(['id', 'installment_number', 'due_date', 'amount']);

            foreach ($missed as $installment) {
                $alerts[] = [
                    'type' => 'missed_installment',
                    'installment_id' => $installment->id,
                    'title' => 'Missed daily installment',
                    'message' => 'Installment '.$installment->installment_number.' was due on '.$installment->due_date->toDateString().'.',
                    'amount' => $installment->amount,
                    'created_at' => $installment->due_date->toDateString(),
                ];
            }
        }

        $recentPayments = Payment::query()
            ->where('driver_id', $driver->getKey())
            ->whereIn('status', ['pending', 'rejected', 'paid'])
            ->latest('submitted_at')
            ->limit(20)
            ->get();

        foreach ($recentPayments as $payment) {
            $alerts[] = [
                'type' => $payment->status === 'paid' ? 'payment_confirmed' : 'payment_'.$payment->status,
                'payment_id' => $payment->id,
                'title' => match ($payment->status) {
                    'pending' => 'Payment awaiting confirmation',
                    'rejected' => 'Payment needs attention',
                    default => 'Payment confirmed',
                },
                'message' => $payment->review_note,
                'amount' => $payment->amount,
                'created_at' => $payment->submitted_at?->toISOString(),
            ];
        }

        return response()->json(['data' => $alerts]);
    }

    public function supportCategories(): JsonResponse
    {
        $categories = DB::table('support_categories')
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $categories]);
    }

    public function supportRequests(Request $request): AnonymousResourceCollection
    {
        $driver = $this->currentDriver($request);

        return SupportRequestResource::collection(
            SupportRequest::query()
                ->where('driver_id', $driver->getKey())
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        );
    }

    public function storeSupportRequest(StoreDriverSupportRequest $request): JsonResponse
    {
        $driver = $this->currentDriver($request);
        $validated = $request->validated();
        $photoPath = $request->file('photo')?->store('driver-support', 'local');

        $supportRequest = SupportRequest::query()->create([
            'organisation_id' => $driver->organisation_id,
            'agency_id' => $driver->agency_id,
            'driver_id' => $driver->getKey(),
            'user_id' => $request->user()->getAuthIdentifier(),
            'type' => $validated['type'],
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'incident_at' => isset($validated['incident_at'])
                ? CarbonImmutable::parse($validated['incident_at'], 'Africa/Dar_es_Salaam')->utc()->toDateTimeString()
                : null,
            'location' => $validated['location'] ?? null,
            'photo_path' => $photoPath,
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Your request has been sent to the agency.',
            'data' => new SupportRequestResource($supportRequest),
        ], 201);
    }

    public function supportPhoto(Request $request, SupportRequest $supportRequest): StreamedResponse
    {
        $driver = $this->currentDriver($request);
        abort_unless($supportRequest->driver_id === $driver->getKey(), 404);
        abort_unless($supportRequest->photo_path, 404);

        return Storage::disk('local')->download($supportRequest->photo_path);
    }

    private function currentDriver(Request $request): Driver
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user->driverProfiles()
            ->where('status', 'active')
            ->whereHas('agency', fn ($query) => $query->where('status', 'active'))
            ->with(['agency:id,name,phone,email', 'region:id,name'])
            ->firstOrFail();
    }

    private function activeLease(Driver $driver): ?Lease
    {
        return $driver->leases()
            ->where('status', 'active')
            ->with('vehicle')
            ->latest('start_date')
            ->first();
    }
}
