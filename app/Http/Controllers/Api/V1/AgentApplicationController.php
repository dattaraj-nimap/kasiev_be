<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgentApplicationRequest;
use App\Http\Resources\AgentApplicationResource;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Organisation;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Support\RecordCode;
use App\Support\SimplePdfDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgentApplicationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $organisation = $this->organisation();
        $filters = $request->validate([
            'status' => ['sometimes', 'in:draft,review,approved,rejected'],
            'search' => ['sometimes', 'string', 'max:180'],
            'region_id' => ['sometimes', 'integer', 'exists:regions,id'],
            'region' => ['sometimes', 'string', 'max:180'],
            'risk_level' => ['sometimes', 'in:Low,Medium,High'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $applications = Application::query()
            ->where('organisation_id', $organisation->getKey())
            ->where('type', 'agent')
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['region_id'] ?? null, fn ($query, int $regionId) => $query->where('details->region_id', $regionId))
            ->when($filters['region'] ?? null, fn ($query, string $region) => $query->where('details->region', $region))
            ->when($filters['risk_level'] ?? null, fn ($query, string $riskLevel) => $query->where('details->risk_level', $riskLevel))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('submitted_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('submitted_at', '<=', $date))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('details->name', 'like', "%{$search}%")
                        ->orWhere('details->email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return AgentApplicationResource::collection($applications);
    }

    public function store(StoreAgentApplicationRequest $request): JsonResponse
    {
        $organisation = $this->organisation();
        abort_unless($organisation->status === 'active', 404);

        $validated = $request->validated();
        $attachment = $validated['attachment'] ?? null;
        $passwordHash = Hash::make($validated['password']);
        unset($validated['attachment']);
        unset($validated['password'], $validated['password_confirmation']);

        $alreadySubmitted = Application::query()
            ->where('organisation_id', $organisation->getKey())
            ->where('type', 'agent')
            ->whereIn('status', ['draft', 'review'])
            ->where('details->email', $validated['email'])
            ->exists();

        if ($alreadySubmitted) {
            return response()->json(['message' => 'An application for this email is already under review.'], 409);
        }

        if ($attachment) {
            $validated['attachment_path'] = $attachment->store('agent-applications', 'local');
            $validated['attachment_name'] = $attachment->getClientOriginalName();
        }

        $application = DB::transaction(function () use ($request, $organisation, $validated, $passwordHash): Application {
            $application = Application::query()->create([
                'organisation_id' => $organisation->getKey(),
                'applicant_user_id' => $request->user()?->getAuthIdentifier(),
                'submitted_by_user_id' => $request->user()?->getAuthIdentifier(),
                'type' => 'agent',
                'status' => 'review',
                'details' => $validated,
                'applicant_password_hash' => $passwordHash,
                'submitted_at' => now(),
            ]);

            $this->recordAudit($request, 'agent_application.submitted', $organisation, $application, []);

            return $application;
        });

        $details = $application->details ?? [];
        NotificationDispatcher::send('agent_applied', (int) $organisation->getKey(), [
            'agency_name' => $details['name'] ?? 'Applicant',
            'application_code' => RecordCode::for('agent-applications', $application->getKey()),
            'email' => $details['email'] ?? '',
        ]);

        return response()->json([
            'message' => 'Agent application submitted successfully.',
            'data' => new AgentApplicationResource($application),
        ], 201);
    }

    public function show(Application $application): AgentApplicationResource
    {
        $this->ensureAgentApplicationBelongsToOrganisation($application);

        return new AgentApplicationResource($application);
    }

    public function audit(Application $application): JsonResponse
    {
        $this->ensureAgentApplicationBelongsToOrganisation($application);

        $events = DB::table('audit_events')
            ->leftJoin('users', 'users.id', '=', 'audit_events.actor_id')
            ->where('audit_events.subject_type', Application::class)
            ->where('audit_events.subject_id', $application->getKey())
            ->orderBy('audit_events.created_at')
            ->orderBy('audit_events.id')
            ->get([
                'audit_events.event',
                'audit_events.metadata',
                'audit_events.created_at',
                'users.name as actor_name',
            ])
            ->map(function (object $event) use ($application): array {
                $metadata = json_decode($event->metadata ?? '{}', true) ?: [];
                $actionDetails = match ($event->event) {
                    'agent_application.submitted' => ['Application submitted', '—', 'In review'],
                    'agent_application.approved' => ['Application approved', 'In review', 'Approved'],
                    'agent_application.rejected' => ['Application rejected', 'In review', 'Rejected'],
                    default => [$event->event, '—', '—'],
                };

                return [
                    'date' => $event->created_at,
                    'actor' => $event->actor_name ?: 'Applicant',
                    'action' => $actionDetails[0],
                    'before' => $actionDetails[1],
                    'after' => $actionDetails[2],
                    'notes' => $metadata['notes'] ?? $metadata['note'] ?? ($event->event === 'agent_application.rejected' ? $application->review_note : null),
                ];
            });

        return response()->json(['data' => $events]);
    }

    public function pdf(Application $application): Response
    {
        $this->ensureAgentApplicationBelongsToOrganisation($application);
        $details = $application->details ?? [];

        return SimplePdfDocument::download('agent-application-'.$application->getKey().'.pdf', [
            'Agent application', 'Application ID: '.$application->getKey(), 'Status: '.$application->status,
            'Name: '.($details['name'] ?? ''), 'Business type: '.($details['business_type'] ?? ''),
            'Registration authority: '.($details['registration_authority'] ?? ''),
            'Business ID: '.($details['business_id'] ?? ''), 'Tax ID: '.($details['tax_id'] ?? ''),
            'Permit reference: '.($details['permit_reference'] ?? ''), 'Permit expiry: '.($details['permit_expiry'] ?? ''),
            'License: '.($details['license'] ?? ''), 'Region: '.($details['region'] ?? ''),
            'District: '.($details['district'] ?? ''), 'Ward: '.($details['ward'] ?? ''),
            'Contact name: '.($details['contact_name'] ?? ''), 'Phone: '.($details['contact'] ?? ''),
            'Email: '.($details['email'] ?? ''), 'Address: '.($details['address'] ?? ''),
            'Onboarding date: '.($details['onboarding_date'] ?? ''), 'Risk: '.($details['risk_level'] ?? ''),
            'Rating: '.($details['rating'] ?? ''), 'Notes: '.($details['notes'] ?? ''),
        ]);
    }

    public function approve(Request $request, Application $application): JsonResponse
    {
        $organisation = $this->organisation();
        $this->ensureAgentApplicationBelongsToOrganisation($application);
        abort_unless($application->status === 'review', 409, 'Only applications under review can be approved.');
        abort_unless($application->applicant_password_hash, 409, 'This application does not contain sign-in credentials. Ask the applicant to submit it again.');

        $details = $application->details;
        abort_if(User::query()->where('email', $details['email'])->exists(), 409, 'The applicant email is already assigned to another user.');
        $agentAdminRole = Role::query()
            ->whereNull('organisation_id')
            ->where('slug', 'agent-admin-owner')
            ->firstOrFail();

        DB::transaction(function () use ($request, $organisation, $application, $details, $agentAdminRole): void {
            $agency = Agency::query()->create([
                'organisation_id' => $organisation->getKey(),
                'region_id' => $details['region_id'],
                'name' => $details['name'],
                'business_id' => $details['business_id'] ?? null,
                'tax_id' => $details['tax_id'] ?? null,
                'license_number' => $details['license'] ?? null,
                'business_type' => $details['business_type'] ?? null,
                'registration_authority' => $details['registration_authority'] ?? null,
                'permit_reference' => $details['permit_reference'] ?? null,
                'permit_expiry' => $details['permit_expiry'] ?? null,
                'district' => $details['district'] ?? null,
                'ward' => $details['ward'] ?? null,
                'attachment_path' => $details['attachment_path'] ?? null,
                'attachment_name' => $details['attachment_name'] ?? null,
                'contact_name' => $details['contact_name'] ?? null,
                'email' => $details['email'],
                'phone' => $details['contact'] ?? null,
                'address' => $details['address'] ?? null,
                'onboarding_date' => $details['onboarding_date'] ?? today(),
                'risk_level' => $details['risk_level'] ?? null,
                'rating' => $details['rating'] ?? null,
                'status' => 'active',
                'notes' => $details['notes'] ?? null,
            ]);

            $agencyAdmin = User::query()->create([
                'name' => ($details['contact_name'] ?? null) ?: $details['name'],
                'email' => $details['email'],
                'phone' => $details['contact'] ?? null,
                'password' => $application->applicant_password_hash,
                'status' => 'active',
                'preferred_locale' => 'en',
            ]);

            $membership = $agencyAdmin->memberships()->create([
                'organisation_id' => $organisation->getKey(),
                'agency_id' => $agency->getKey(),
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $membership->roles()->attach($agentAdminRole);

            $application->update([
                'agency_id' => $agency->getKey(),
                'applicant_user_id' => $agencyAdmin->getKey(),
                'applicant_password_hash' => null,
                'status' => 'approved',
                'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
                'reviewed_at' => now(),
            ]);

            $this->recordAudit($request, 'agent_application.approved', $organisation, $application, [
                'agency_id' => $agency->getKey(),
                'agency_admin_user_id' => $agencyAdmin->getKey(),
            ]);
        });

        $application->refresh();
        $details = $application->details ?? [];
        $applicant = $application->applicant_user_id ? User::query()->find($application->applicant_user_id) : null;
        NotificationDispatcher::send('agent_application_decided', (int) $organisation->getKey(), [
            'applicant_name' => $details['contact_name'] ?? ($details['name'] ?? 'Applicant'),
            'agency_name' => $details['name'] ?? 'Agency',
            'decision' => 'approved',
            'decision_note' => 'Your agency account is now active. You can sign in with your registered email and password.',
        ], [
            'users' => $applicant ? [$applicant] : [],
            'emails' => isset($details['email']) ? [$details['email']] : [],
        ]);

        return response()->json([
            'message' => 'Agent application approved and agency created successfully.',
            'data' => new AgentApplicationResource($application),
        ]);
    }

    public function reject(Request $request, Application $application): JsonResponse
    {
        $organisation = $this->organisation();
        $this->ensureAgentApplicationBelongsToOrganisation($application);
        abort_unless($application->status === 'review', 409, 'Only applications under review can be rejected.');

        $validated = $request->validate(['review_note' => ['required', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $organisation, $application, $validated): void {
            $application->update([
                'status' => 'rejected',
                'applicant_password_hash' => null,
                'review_note' => $validated['review_note'],
                'reviewed_by_user_id' => $request->user()->getAuthIdentifier(),
                'reviewed_at' => now(),
            ]);

            $this->recordAudit($request, 'agent_application.rejected', $organisation, $application, []);
        });

        $application->refresh();
        $details = $application->details ?? [];
        NotificationDispatcher::send('agent_application_decided', (int) $organisation->getKey(), [
            'applicant_name' => $details['contact_name'] ?? ($details['name'] ?? 'Applicant'),
            'agency_name' => $details['name'] ?? 'Agency',
            'decision' => 'rejected',
            'decision_note' => $validated['review_note'],
        ], [
            'emails' => isset($details['email']) ? [$details['email']] : [],
        ]);

        return response()->json([
            'message' => 'Agent application rejected.',
            'data' => new AgentApplicationResource($application),
        ]);
    }

    public function attachment(Application $application): StreamedResponse
    {
        $this->ensureAgentApplicationBelongsToOrganisation($application);
        abort_unless(isset($application->details['attachment_path']), 404);

        return Storage::disk('local')->download(
            $application->details['attachment_path'],
            $application->details['attachment_name'] ?? 'agent-application-document',
        );
    }

    private function ensureAgentApplicationBelongsToOrganisation(Application $application): void
    {
        $organisation = $this->organisation();

        abort_unless(
            $application->organisation_id === $organisation->getKey() && $application->type === 'agent',
            404,
        );
    }

    private function organisation(): Organisation
    {
        return Organisation::query()->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordAudit(Request $request, string $event, Organisation $organisation, Application $application, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $organisation->getKey(),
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
