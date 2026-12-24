<?php

namespace App\Http\Resources;

use App\Models\Agency;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgencyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Agency $agency */
        $agency = $this->resource;
        $ownerMembership = $agency->memberships->first(function ($membership): bool {
            return $membership->roles->contains('slug', 'agent-admin-owner');
        });

        return [
            'id' => $agency->id,
            'code' => RecordCode::for('agencies', $agency->id),
            'name' => $agency->name,
            'business_id' => $agency->business_id,
            'tax_id' => $agency->tax_id,
            'license_number' => $agency->license_number,
            'business_type' => $agency->business_type,
            'registration_authority' => $agency->registration_authority,
            'permit_reference' => $agency->permit_reference,
            'permit_expiry' => $agency->permit_expiry?->toDateString(),
            'district' => $agency->district,
            'ward' => $agency->ward,
            'attachment' => $agency->attachment_path ? [
                'available' => true,
                'name' => $agency->attachment_name,
                'download_url' => route('api.v1.agencies.attachment', ['agency' => $agency->id]),
            ] : null,
            'contact_name' => $agency->contact_name,
            'email' => $agency->email,
            'phone' => $agency->phone,
            'address' => $agency->address,
            'region' => $agency->region ? [
                'id' => $agency->region->id,
                'name' => $agency->region->name,
            ] : null,
            'onboarding_date' => $agency->onboarding_date?->toDateString(),
            'risk_level' => $agency->risk_level,
            'rating' => $agency->rating,
            'status' => $agency->status,
            'notes' => $agency->notes,
            'drivers_count' => $this->whenCounted('drivers'),
            'owner' => $ownerMembership ? [
                'id' => $ownerMembership->user->id,
                'name' => $ownerMembership->user->name,
                'email' => $ownerMembership->user->email,
            ] : null,
            'created_at' => $agency->created_at?->toISOString(),
        ];
    }
}
