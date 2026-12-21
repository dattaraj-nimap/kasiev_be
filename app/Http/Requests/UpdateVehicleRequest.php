<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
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
            'registration_number' => ['sometimes', 'nullable', 'string', 'max:40'],
            'manufacturer' => ['sometimes', 'nullable', 'string', 'max:120'],
            'manufacturer_id' => ['sometimes', 'nullable', 'integer', Rule::exists('vehicle_manufacturers', 'id')->where('active', true)],
            'model_id' => ['sometimes', 'nullable', 'integer', Rule::exists('vehicle_models', 'id')->where('active', true)],
            'model' => ['sometimes', 'required_without:model_id', 'nullable', 'string', 'max:120'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('vehicle_categories', 'id')->where('active', true)],
            'category' => ['sometimes', 'nullable', 'string', 'max:120'],
            'vin' => ['sometimes', 'nullable', 'string', 'max:80', Rule::unique('vehicles', 'vin')->ignore($this->route('vehicle'))],
            'color' => ['sometimes', 'nullable', 'string', 'max:50'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'year' => ['sometimes', 'nullable', 'integer', 'min:2000', 'max:2035'],
            'registration_state' => ['sometimes', 'nullable', 'in:Unregistered stock,Registration pending,Registered'],
            'registration_document_reference' => ['sometimes', 'nullable', 'string', 'max:120'],
            'vehicle_use' => ['sometimes', 'nullable', 'string', 'max:180'],
            'motor_kw' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1000'],
            'battery_serial' => ['sometimes', 'nullable', 'string', 'max:150'],
            'payload_kg' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50000'],
            'battery_percentage' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'odometer_km' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'condition' => ['sometimes', 'nullable', 'in:New,Good,Inspection required'],
            'region_id' => ['sometimes', 'required', 'integer', 'exists:regions,id'],
            'supplier' => ['sometimes', 'nullable', 'string', 'max:150'],
            'warranty_expiry' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999999999'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:700'],
            'attachment' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'gallery' => ['sometimes', 'nullable', 'array', 'max:20'],
            'gallery.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['sometimes', 'required', Rule::in(['available', 'maintenance', 'retired'])],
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
            'plate' => 'registration_number', 'registrationState' => 'registration_state',
            'registrationDocRef' => 'registration_document_reference', 'vehicleUse' => 'vehicle_use',
            'motor' => 'motor_kw', 'serial' => 'battery_serial', 'payload' => 'payload_kg',
            'battery' => 'battery_percentage', 'odometer' => 'odometer_km', 'warranty' => 'warranty_expiry',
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
