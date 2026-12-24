<?php

namespace App\Http\Resources;

use App\Models\Vehicle;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Vehicle $vehicle */
        $vehicle = $this->resource;

        return [
            'id' => $vehicle->id,
            'code' => RecordCode::for('vehicles', $vehicle->id),
            'registration_number' => $vehicle->registration_number,
            'manufacturer' => $vehicle->manufacturer,
            'manufacturer_id' => $vehicle->manufacturer_id,
            'model' => $vehicle->model,
            'model_id' => $vehicle->model_id,
            'category_id' => $vehicle->category_id,
            'category' => $vehicle->category,
            'vin' => $vehicle->vin,
            'color' => $vehicle->color,
            'name' => $vehicle->name,
            'year' => $vehicle->year,
            'registration_state' => $vehicle->registration_state,
            'registration_document_reference' => $vehicle->registration_document_reference,
            'vehicle_use' => $vehicle->vehicle_use,
            'motor_kw' => $vehicle->motor_kw,
            'battery_serial' => $vehicle->battery_serial,
            'payload_kg' => $vehicle->payload_kg,
            'battery_percentage' => $vehicle->battery_percentage,
            'odometer_km' => $vehicle->odometer_km,
            'condition' => $vehicle->condition,
            'region_id' => $vehicle->region_id,
            'region' => $this->whenLoaded('region', fn (): ?array => $vehicle->region ? [
                'id' => $vehicle->region->id,
                'name' => $vehicle->region->name,
            ] : null),
            'supplier' => $vehicle->supplier,
            'warranty_expiry' => $vehicle->warranty_expiry?->toDateString(),
            'amount' => $vehicle->amount,
            'notes' => $vehicle->notes,
            'attachment' => $vehicle->attachment_path ? [
                'available' => true,
                'name' => $vehicle->attachment_name,
                'download_url' => route('api.v1.admin.vehicles.attachment', ['vehicle' => $vehicle->id]),
            ] : null,
            'gallery' => collect($vehicle->gallery_paths ?? [])->map(fn (string $path): array => [
                'name' => basename($path),
                'download_url' => route('api.v1.admin.vehicles.gallery-item', ['vehicle' => $vehicle->id, 'file' => basename($path)]),
            ])->values(),
            'status' => $vehicle->status,
            'agency' => $this->whenLoaded('agency', fn (): ?array => $vehicle->agency ? [
                'id' => $vehicle->agency->id,
                'name' => $vehicle->agency->name,
            ] : null),
            'agency_assignment' => $this->whenLoaded('currentAgencyAssignment', fn (): ?array => $vehicle->currentAgencyAssignment ? [
                'id' => $vehicle->currentAgencyAssignment->id,
                'contract_reference' => $vehicle->currentAgencyAssignment->contract_reference,
                'contract_start_date' => $vehicle->currentAgencyAssignment->contract_start_date?->toDateString(),
                'contract_end_date' => $vehicle->currentAgencyAssignment->contract_end_date?->toDateString(),
                'assigned_at' => $vehicle->currentAgencyAssignment->assigned_at?->toISOString(),
                'notes' => $vehicle->currentAgencyAssignment->notes,
            ] : null),
            'assignment_history' => $this->whenLoaded('agencyAssignments', fn (): array => $vehicle->agencyAssignments->map(fn ($assignment): array => [
                'id' => $assignment->id,
                'agency_id' => $assignment->agency_id,
                'agency_name' => $assignment->agency?->name,
                'contract_reference' => $assignment->contract_reference,
                'contract_start_date' => $assignment->contract_start_date?->toDateString(),
                'contract_end_date' => $assignment->contract_end_date?->toDateString(),
                'status' => $assignment->status,
                'assigned_at' => $assignment->assigned_at?->toISOString(),
                'returned_at' => $assignment->returned_at?->toISOString(),
            ])->all()),
            'active_lease' => $this->whenLoaded('activeLease', fn (): ?array => $vehicle->activeLease ? [
                'id' => $vehicle->activeLease->id,
                'lease_number' => $vehicle->activeLease->lease_number,
                'driver' => $vehicle->activeLease->driver ? [
                    'id' => $vehicle->activeLease->driver->id,
                    'driver_number' => $vehicle->activeLease->driver->driver_number,
                    'name' => $vehicle->activeLease->driver->user?->name,
                ] : null,
            ] : null),
            'created_at' => $vehicle->created_at?->toISOString(),
        ];
    }
}
