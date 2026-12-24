<?php

namespace App\Http\Resources;

use App\Models\Application;
use App\Models\Region;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgentApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Application $application */
        $application = $this->resource;
        $storedDetails = $application->details ?? [];
        $hasAttachment = isset($storedDetails['attachment_path']);
        $regionName = $storedDetails['region'] ?? Region::query()->whereKey($storedDetails['region_id'] ?? null)->value('name');
        $details = [
            'name' => $storedDetails['name'] ?? null,
            'region' => $regionName,
            'contact' => $storedDetails['contact'] ?? null,
            'email' => $storedDetails['email'] ?? null,
            'address' => $storedDetails['address'] ?? null,
            'license' => $storedDetails['license'] ?? null,
            'businessType' => $storedDetails['business_type'] ?? null,
            'registrationAuthority' => $storedDetails['registration_authority'] ?? null,
            'permitRef' => $storedDetails['permit_reference'] ?? null,
            'permitExpiry' => $storedDetails['permit_expiry'] ?? null,
            'district' => $storedDetails['district'] ?? null,
            'ward' => $storedDetails['ward'] ?? null,
            'businessId' => $storedDetails['business_id'] ?? null,
            'taxId' => $storedDetails['tax_id'] ?? null,
            'contactName' => $storedDetails['contact_name'] ?? null,
            'onboardingDate' => $storedDetails['onboarding_date'] ?? null,
            'risk' => $storedDetails['risk_level'] ?? null,
            'rating' => $storedDetails['rating'] ?? null,
            'notes' => $storedDetails['notes'] ?? null,
        ];

        return [
            'id' => $application->id,
            'code' => RecordCode::for('agent-applications', $application->id),
            'organisation_id' => $application->organisation_id,
            'agency_id' => $application->agency_id,
            'agency_admin_user_id' => $application->applicant_user_id,
            'type' => $application->type,
            'status' => $application->status,
            'details' => $details,
            'attachment' => $hasAttachment ? [
                'available' => true,
                'name' => $storedDetails['attachment_name'] ?? null,
                'download_url' => route('api.v1.agent-applications.attachment', ['application' => $application->id]),
            ] : null,
            'review_note' => $application->review_note,
            'reviewed_at' => $application->reviewed_at?->toISOString(),
            'submitted_at' => $application->submitted_at?->toISOString(),
            'created_at' => $application->created_at?->toISOString(),
        ];
    }
}
