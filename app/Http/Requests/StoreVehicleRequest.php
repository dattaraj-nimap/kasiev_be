<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_agencies') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'registration_number' => ['nullable', 'required_if:registration_state,Registered', 'string', 'max:40'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'manufacturer_id' => ['nullable', 'integer', Rule::exists('vehicle_manufacturers', 'id')->where('active', true)],
            'model_id' => ['nullable', 'integer', Rule::exists('vehicle_models', 'id')->where('active', true)],
            'model' => ['required_without:model_id', 'nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', Rule::exists('vehicle_categories', 'id')->where('active', true)],
            'category' => ['nullable', 'string', 'max:120'],
            'vin' => ['required', 'string', 'max:80', Rule::unique('vehicles', 'vin')],
            'color' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2035'],
            'registration_state' => ['nullable', 'in:Unregistered stock,Registration pending,Registered'],
            'registration_document_reference' => ['nullable', 'string', 'max:120'],
            'vehicle_use' => ['nullable', 'string', 'max:180'],
            'motor_kw' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'battery_serial' => ['nullable', 'string', 'max:150'],
            'payload_kg' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'battery_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'condition' => ['nullable', 'in:New,Good,Inspection required'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'warranty_expiry' => ['nullable', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:700'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'gallery' => ['nullable', 'array', 'max:20'],
            'gallery.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'vin.unique' => 'This Chassis / VIN is already registered to another vehicle.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $aliases = [
            'plate' => 'registration_number',
            'registrationState' => 'registration_state',
            'registrationDocRef' => 'registration_document_reference',
            'vehicleUse' => 'vehicle_use',
            'motor' => 'motor_kw',
            'serial' => 'battery_serial',
            'payload' => 'payload_kg',
            'battery' => 'battery_percentage',
            'odometer' => 'odometer_km',
            'warranty' => 'warranty_expiry',
            'region' => 'region_id',
        ];
        $values = [];
        foreach ($aliases as $frontendField => $apiField) {
            if (! $this->exists($apiField) && $this->exists($frontendField)) {
                $values[$apiField] = $this->input($frontendField);
            }
        }
        if ($this->has('registration_number') || isset($values['registration_number'])) {
            $registrationNumber = trim((string) ($values['registration_number'] ?? $this->input('registration_number')));
            $values['registration_number'] = $registrationNumber === '' ? null : mb_strtoupper($registrationNumber);
        }
        $this->merge($values);
    }
}
