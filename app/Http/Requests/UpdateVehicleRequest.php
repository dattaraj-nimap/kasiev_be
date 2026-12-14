<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_drivers') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'registration_number' => ['sometimes', 'required', 'string', 'max:40'],
            'manufacturer' => ['sometimes', 'nullable', 'string', 'max:120'],
            'model' => ['sometimes', 'required', 'string', 'max:120'],
            'vin' => ['sometimes', 'nullable', 'string', 'max:80'],
            'color' => ['sometimes', 'nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'required', Rule::in(['available', 'maintenance', 'retired'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('registration_number')) {
            $this->merge(['registration_number' => mb_strtoupper(trim((string) $this->input('registration_number')))]);
        }
    }
}
