<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClaimDriverEnrollmentRequest;
use App\Http\Requests\StoreDriverApplicationRequest;
use App\Http\Requests\StoreDriverInvitationRequest;
use App\Http\Resources\DriverApplicationResource;
use App\Http\Resources\DriverResource;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Driver;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\DriverEnrollmentNotification;
use App\Services\NotificationDispatcher;
use App\Support\RecordCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverApplicationController extends Controller
{
    public function storeSelfApplication(StoreDriverApplicationRequest $request): JsonResponse
    {
        $organisation = $this->organisation();
        $agency = Agency::query()
            ->where('organisation_id', $organisation->getKey())
            ->where('status', 'active')
            ->findOrFail($request->integer('agency_id'));
        $details = $request->safe()->except(['agency_id', 'attachment']);
        $this->storeLicenseDocument($request, $details);
        $details['region_id'] ??= $agency->region_id;

        $this->ensureEmailIsAvailable($details['email']);

        $application = $this->createApplication($request, $organisation, $agency, $details, 'review');

        NotificationDispatcher::send('driver_applied_or_invited', (int) $organisation->getKey(), [
            'driver_name' => $details['name'] ?? 'Driver',
            'driver_code' => RecordCode::for('driver-applications', $application->getKey()),
            'agency_name' => $agency->name,
        ], [
            'agency_id' => $agency->getKey(),
        ]);

        return response()->json([
            'message' => 'Driver application submitted. The agency will review it before account setup.',
            'data' => new DriverApplicationResource($application->load('agency:id,name')),
        ], 201);
    }

    public function storeAgencyInvitation(StoreDriverInvitationRequest $request): JsonResponse
    {
        $agency = $this->currentAgency($request);
        $details = $request->safe()->except('attachment');
        $this->storeLicenseDocument($request, $details);
        $details['region_id'] ??= $agency->region_id;

        return $this->createInvitationResponse($request, $agency, $details);
    }

    public function storeSuperadminInvitation(
        StoreDriverInvitationRequest $request,
        Agency $agency,
    ): JsonResponse {
        $this->ensureSuperadmin($request);
        $this->ensureAgencyBelongsToOrganisation($agency);
        abort_unless($agency->status === 'active', 409, 'Drivers can only be enrolled in active agencies.');

        $details = $request->safe()->except('attachment');
        $this->storeLicenseDocument($request, $details);
        $details['region_id'] ??= $agency->region_id;

        return $this->createInvitationResponse($request, $agency, $details);
    }

    public function agencyIndex(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request);

        return DriverApplicationResource::collection(
            Application::query()
                ->where('organisation_id', $agency->organisation_id)
                ->where('agency_id', $agency->getKey())
                ->where('type', 'driver')
                ->with('agency:id,name')
                ->latest()
                ->paginate($request->integer('per_page', 15))
                ->withQueryString(),
        );
    }

    public function attachmentForAgency(Request $request, Application $application): StreamedResponse
    {
        $agency = $this->currentAgency($request);
        $this->ensureApplicationBelongsToAgency($application, $agency);

        return $this->downloadLicenseDocument($application);
    }

    public function attachmentForSuperadmin(Request $request, Application $application): StreamedResponse
    {
        $this->ensureSuperadmin($request);
        $this->ensureApplicationBelongsToOrganisation($application);

        return $this->downloadLicenseDocument($application);
    }

    public function superadminIndex(Request $request): AnonymousResourceCollection
    {
        $this->ensureSuperadmin($request);
        $filters = $request->validate([
            'agency_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'in:review,approved,invited,rejected'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organisation = $this->organisation();

        return DriverApplicationResource::collection(
            Application::query()
                ->where('organisation_id', $organisation->getKey())
                ->where('type', 'driver')
                ->with('agency:id,name')
                ->when($filters['agency_id'] ?? null, fn ($query, int $agencyId) => $query->where('agency_id', $agencyId))
                ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->latest()
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        );
    }

    public function approveForAgency(Request $request, Application $application): JsonResponse
    {
        $agency = $this->currentAgency($request);
        $this->ensureApplicationBelongsToAgency($application, $agency);

        return $this->approveApplication($request, $application);
    }

    public function approveForSuperadmin(Request $request, Application $application): JsonResponse
    {
        $this->ensureSuperadmin($request);
        $this->ensureApplicationBelongsToOrganisation($application);

        return $this->approveApplication($request, $application);
    }

    public function rejectForAgency(Request $request, Application $application): JsonResponse
    {
        $agency = $this->currentAgency($request);
        $this->ensureApplicationBelongsToAgency($application, $agency);

        return $this->rejectApplication($request, $application);
    }

    public function rejectForSuperadmin(Request $request, Application $application): JsonResponse
    {
        $this->ensureSuperadmin($request);
        $this->ensureApplicationBelongsToOrganisation($application);

        return $this->rejectApplication($request, $application);
    }

    public function claim(ClaimDriverEnrollmentRequest $request): JsonResponse
    {
        $tokenHash = hash('sha256', $request->validated('enrollment_code'));
        $application = Application::query()
            ->where('type', 'driver')
            ->whereIn('status', ['approved', 'invited'])
            ->where('enrollment_token_hash', $tokenHash)
            ->where('enrollment_expires_at', '>', now())
            ->firstOrFail();

        $created = DB::transaction(function () use ($request, $application): array {
            $application = Application::query()->whereKey($application->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(
                in_array($application->status, ['approved', 'invited'], true)
                    && $application->enrollment_token_hash !== null
                    && $application->enrollment_expires_at?->isFuture()
                    && $application->applicant_user_id === null,
                410,
                'This enrollment code is expired or has already been used.',
            );

            $details = $application->details;
            $this->ensureEmailIsAvailable($details['email']);
            $agency = Agency::query()->findOrFail($application->agency_id);
            abort_unless($agency->status === 'active', 409, 'This agency is not active.');
            $driverRole = Role::query()->whereNull('organisation_id')->where('slug', 'driver')->firstOrFail();

            $user = User::query()->create([
                'name' => $details['name'],
                'email' => $details['email'],
                'phone' => $details['contact'],
                'password' => $request->validated('password'),
                'status' => 'active',
                'preferred_locale' => 'en',
            ]);

            $membership = Membership::query()->create([
                'user_id' => $user->getKey(),
                'organisation_id' => $application->organisation_id,
                'agency_id' => $agency->getKey(),
                'status' => 'active',
                'joined_at' => now(),
            ]);
            $membership->roles()->attach($driverRole);

            $driver = Driver::query()->create([
                'organisation_id' => $application->organisation_id,
                'agency_id' => $agency->getKey(),
                'user_id' => $user->getKey(),
                'region_id' => $details['region_id'] ?? $agency->region_id,
                'driver_number' => $this->newDriverNumber($application->organisation_id),
                'date_of_birth' => $details['date_of_birth'] ?? null,
                'gender' => $details['gender'] ?? null,
                'identity_type' => $details['identity_type'] ?? $details['identityType'] ?? null,
                'licence_class' => $details['licence_class'] ?? $details['licenceClass'] ?? null,
                'operating_use' => $details['operating_use'] ?? $details['operatingUse'] ?? null,
                'operator_permit' => $details['operator_permit'] ?? $details['operatorPermit'] ?? null,
                'permit_expiry' => $details['permit_expiry'] ?? $details['permitExpiry'] ?? null,
                'district' => $details['district'] ?? null,
                'ward' => $details['ward'] ?? null,
                'emergency_contact_name' => $details['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $details['emergency_contact_phone'] ?? null,
                'driving_since' => $details['driving_since'] ?? null,
                'license_number' => $details['license_number'],
                'license_expires_at' => $details['license_expires_at'] ?? null,
                'address' => $details['address'] ?? null,
                'license_document_path' => $details['attachment_path'] ?? null,
                'license_document_name' => $details['attachment_name'] ?? null,
                'risk_level' => $details['risk_level'] ?? null,
                'verification_status' => 'verified',
                'status' => 'active',
                'notes' => $details['notes'] ?? null,
            ]);

            $application->update([
                'applicant_user_id' => $user->getKey(),
                'status' => 'approved',
                'enrollment_token_hash' => null,
                'enrollment_expires_at' => null,
            ]);
            $this->recordAudit($request, 'driver.enrolled', $application, ['driver_id' => $driver->getKey()]);

            return [
                'driver' => $driver->load(['user:id,name,email,phone', 'region:id,name']),
                'token' => $user->createToken('KasiEV Driver App')->plainTextToken,
            ];
        });

        return response()->json([
            'message' => 'Driver account created successfully.',
            'data' => [
                'access_token' => $created['token'],
                'token_type' => 'Bearer',
                'driver' => new DriverResource($created['driver']),
            ],
        ], 201);
    }

    private function createInvitationResponse(Request $request, Agency $agency, array $details): JsonResponse
    {
        $this->ensureEmailIsAvailable($details['email']);
        $this->ensureNoOpenApplication($agency->organisation_id, $details['email']);
        $enrollmentCode = Str::random(64);
        $application = $this->createApplication($request, $agency->organisation, $agency, $details, 'invited', $enrollmentCode);

        return response()->json([
            'message' => 'Driver invitation created. Share the enrollment code with the driver.',
            'data' => new DriverApplicationResource($application->load('agency:id,name')),
            'enrollment_code' => $enrollmentCode,
        ], 201);
    }

    /** @param array<string, mixed> $details */
    private function storeLicenseDocument(StoreDriverApplicationRequest|StoreDriverInvitationRequest $request, array &$details): void
    {
        $document = $request->file('attachment');

        if ($document === null) {
            return;
        }

        $details['attachment_path'] = $document->store('driver-license-documents', 'local');
        $details['attachment_name'] = $document->getClientOriginalName();
    }

    private function downloadLicenseDocument(Application $application): StreamedResponse
    {
        $details = $application->details ?? [];
        $path = $details['attachment_path'] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404, 'License document not found.');

        return Storage::disk('local')->download($path, $details['attachment_name'] ?? basename($path));
    }

    private function createApplication(
        Request $request,
        Organisation $organisation,
        Agency $agency,
        array $details,
        string $status,
        ?string $enrollmentCode = null,
    ): Application {
        $this->ensureNoOpenApplication($organisation->getKey(), $details['email']);

        return DB::transaction(function () use ($request, $organisation, $agency, $details, $status, $enrollmentCode): Application {
            $application = Application::query()->create([
                'organisation_id' => $organisation->getKey(),
                'agency_id' => $agency->getKey(),
                'submitted_by_user_id' => $request->user()?->getAuthIdentifier(),
                'type' => 'driver',
                'status' => $status,
                'details' => $details,
                'enrollment_token_hash' => $enrollmentCode ? hash('sha256', $enrollmentCode) : null,
                'enrollment_expires_at' => $enrollmentCode ? now()->addDays(7) : null,
                'submitted_at' => now(),
            ]);

            $this->recordAudit($request, 'driver.application_submitted', $application, ['status' => $status]);

            return $application;
        });
    }

    private function approveApplication(Request $request, Application $application): JsonResponse
    {
        abort_unless($application->status === 'review', 409, 'Only driver applications awaiting review can be approved.');
        $enrollmentCode = Str::random(64);

        $application->update([
            'status' => 'approved',
            'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
            'reviewed_at' => now(),
            'enrollment_token_hash' => hash('sha256', $enrollmentCode),
            'enrollment_expires_at' => now()->addDays(7),
        ]);
        $this->recordAudit($request, 'driver.application_approved', $application, []);

        $details = $application->details ?? [];
        $enrollmentUrl = rtrim((string) config('services.kasiev.frontend_url'), '/').'/driver-enrollment.php?code='.urlencode($enrollmentCode);
        $emailSent = false;

        try {
            Notification::route('mail', $details['email'])
                ->notify(new DriverEnrollmentNotification($details['name'], $enrollmentCode, $enrollmentUrl));
            $emailSent = true;
        } catch (\Throwable $exception) {
            Log::error('Driver enrollment email could not be sent.', [
                'application_id' => $application->getKey(),
                'recipient' => $details['email'] ?? null,
                'exception' => $exception->getMessage(),
            ]);
        }

        NotificationDispatcher::send('driver_application_decided', (int) $application->organisation_id, [
            'driver_name' => $details['name'] ?? 'Driver',
            'agency_name' => $application->agency?->name ?? 'Agency',
            'decision' => 'approved',
            'decision_note' => 'Enrollment instructions have been sent.',
        ], [
            'agency_id' => $application->agency_id,
            'emails' => isset($details['email']) ? [$details['email']] : [],
        ]);

        return response()->json([
            'message' => $emailSent
                ? 'Driver application approved. Enrollment instructions were emailed to the driver.'
                : 'Driver application approved, but the enrollment email could not be sent. Check mail configuration and logs.',
            'data' => new DriverApplicationResource($application->load('agency:id,name')),
            'enrollment_code' => $enrollmentCode,
            'email_sent' => $emailSent,
        ]);
    }

    private function rejectApplication(Request $request, Application $application): JsonResponse
    {
        abort_unless($application->status === 'review', 409, 'Only driver applications awaiting review can be rejected.');
        $validated = $request->validate(['review_note' => ['required', 'string', 'max:2000']]);

        $application->update([
            'status' => 'rejected',
            'review_note' => $validated['review_note'],
            'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
            'reviewed_at' => now(),
        ]);
        $this->recordAudit($request, 'driver.application_rejected', $application, []);

        $details = $application->details ?? [];
        NotificationDispatcher::send('driver_application_decided', (int) $application->organisation_id, [
            'driver_name' => $details['name'] ?? 'Driver',
            'agency_name' => $application->agency?->name ?? 'Agency',
            'decision' => 'rejected',
            'decision_note' => $validated['review_note'],
        ], [
            'agency_id' => $application->agency_id,
            'emails' => isset($details['email']) ? [$details['email']] : [],
        ]);

        return response()->json([
            'message' => 'Driver application rejected.',
            'data' => new DriverApplicationResource($application->load('agency:id,name')),
        ]);
    }

    private function currentAgency(Request $request): Agency
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $membership = $user->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn ($query) => $query->where('code', 'manage_drivers'))
            ->with('agency')
            ->first();

        abort_unless($membership?->agency instanceof Agency, 403, 'This account is not linked to an agency with driver access.');
        abort_unless($membership->agency->status === 'active', 403, 'This agency account is not active.');

        return $membership->agency;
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

    private function ensureApplicationBelongsToAgency(Application $application, Agency $agency): void
    {
        abort_unless(
            $application->type === 'driver'
                && $application->organisation_id === $agency->organisation_id
                && $application->agency_id === $agency->getKey(),
            404,
        );
    }

    private function ensureApplicationBelongsToOrganisation(Application $application): void
    {
        abort_unless(
            $application->type === 'driver'
                && $application->organisation_id === $this->organisation()->getKey(),
            404,
        );
    }

    private function ensureAgencyBelongsToOrganisation(Agency $agency): void
    {
        abort_unless($agency->organisation_id === $this->organisation()->getKey(), 404);
    }

    private function ensureEmailIsAvailable(string $email): void
    {
        abort_if(User::query()->where('email', $email)->exists(), 409, 'This email address is already registered.');
    }

    private function ensureNoOpenApplication(int $organisationId, string $email): void
    {
        $exists = Application::query()
            ->where('organisation_id', $organisationId)
            ->where('type', 'driver')
            ->whereIn('status', ['review', 'approved', 'invited'])
            ->where('details->email', $email)
            ->exists();

        abort_if($exists, 409, 'A driver application or invitation already exists for this email.');
    }

    private function organisation(): Organisation
    {
        return Organisation::query()->firstOrFail();
    }

    private function newDriverNumber(int $organisationId): string
    {
        do {
            $driverNumber = 'DRV-'.Str::upper(Str::random(10));
        } while (Driver::query()->where('organisation_id', $organisationId)->where('driver_number', $driverNumber)->exists());

        return $driverNumber;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordAudit(Request $request, string $event, Application $application, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $application->organisation_id,
            'agency_id' => $application->agency_id,
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => Application::class,
            'subject_id' => $application->getKey(),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
