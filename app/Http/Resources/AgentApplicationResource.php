<?php

namespace App\Http\Resources;

use App\Models\Application;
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
        $details = $application->details ?? [];
        $hasAttachment = isset($details['attachment_path']);
        unset($details['attachment_path'], $details['attachment_name']);

        return [
            'id' => $application->id,
            'organisation_id' => $application->organisation_id,
            'agency_id' => $application->agency_id,
            'agency_admin_user_id' => $application->applicant_user_id,
            'type' => $application->type,
            'status' => $application->status,
            'details' => $details,
            'attachment' => $hasAttachment ? [
                'available' => true,
                'download_url' => route('api.v1.agent-applications.attachment', ['application' => $application->id]),
            ] : null,
            'review_note' => $application->review_note,
            'reviewed_at' => $application->reviewed_at?->toISOString(),
            'submitted_at' => $application->submitted_at?->toISOString(),
            'created_at' => $application->created_at?->toISOString(),
        ];
    }
}
