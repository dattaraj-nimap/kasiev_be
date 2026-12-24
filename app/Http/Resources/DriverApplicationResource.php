<?php

namespace App\Http\Resources;

use App\Models\Application;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverApplicationResource extends JsonResource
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
        $details = $application->details ?? [];
        $hasAttachment = isset($details['attachment_path']);
        $isSuperadmin = $request->user()?->memberships()
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->where('slug', 'superadmin'))
            ->exists() ?? false;
        unset($details['attachment_path'], $details['attachment_name']);

        return [
            'id' => $application->id,
            'code' => RecordCode::for('driver-applications', $application->id),
            'agency_id' => $application->agency_id,
            'agency_name' => $application->agency?->name,
            'status' => $application->status,
            'details' => $details,
            'attachment' => $hasAttachment ? [
                'available' => true,
                'download_url' => route(
                    $isSuperadmin
                        ? 'api.v1.driver-applications.admin-attachment'
                        : 'api.v1.driver-applications.agency-attachment',
                    ['application' => $application->getKey()],
                ),
            ] : null,
            'review_note' => $application->review_note,
            'has_enrollment_code' => $application->enrollment_token_hash !== null,
            'enrollment_expires_at' => $application->enrollment_expires_at?->toISOString(),
            'driver_account_created' => $application->applicant_user_id !== null,
            'submitted_at' => $application->submitted_at?->toISOString(),
            'reviewed_at' => $application->reviewed_at?->toISOString(),
        ];
    }
}
