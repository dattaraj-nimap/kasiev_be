<?php

namespace App\Http\Resources;

use App\Models\Driver;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Driver $driver */
        $driver = $this->resource;

        return [
            'id' => $driver->id,
            'code' => RecordCode::for('drivers', $driver->id),
            'driver_number' => $driver->driver_number,
            'name' => $driver->user?->name,
            'email' => $driver->user?->email,
            'contact' => $driver->user?->phone,
            'region' => $driver->region ? [
                'id' => $driver->region->id,
                'name' => $driver->region->name,
            ] : null,
            'agency' => $this->whenLoaded('agency', fn (): ?array => $driver->agency ? [
                'id' => $driver->agency->id,
                'name' => $driver->agency->name,
                'phone' => $driver->agency->phone,
                'email' => $driver->agency->email,
            ] : null),
            'date_of_birth' => $driver->date_of_birth?->toDateString(),
            'gender' => $driver->gender,
            'identity_type' => $driver->identity_type,
            'licence_class' => $driver->licence_class,
            'operating_use' => $driver->operating_use,
            'operator_permit' => $driver->operator_permit,
            'permit_expiry' => $driver->permit_expiry?->toDateString(),
            'district' => $driver->district,
            'ward' => $driver->ward,
            'emergency_contact_name' => $driver->emergency_contact_name,
            'emergency_contact_phone' => $driver->emergency_contact_phone,
            'driving_since' => $driver->driving_since?->toDateString(),
            'license_number' => $driver->license_number,
            'license_expires_at' => $driver->license_expires_at?->toDateString(),
            'address' => $driver->address,
            'license_document_available' => $driver->license_document_path !== null,
            'license_document' => $driver->license_document_path ? [
                'available' => true,
                'name' => $driver->license_document_name,
                'download_url' => route('api.v1.workspace.attachment', ['module' => 'drivers', 'id' => $driver->id, 'record_type' => 'driver']),
            ] : null,
            'verification_status' => $driver->verification_status,
            'risk_level' => $driver->risk_level,
            'status' => $driver->status,
            'notes' => $driver->notes,
        ];
    }
}
