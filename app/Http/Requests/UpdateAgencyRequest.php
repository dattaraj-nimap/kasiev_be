<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAgencyRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'region_id' => ['sometimes', 'nullable', 'integer', Rule::exists('regions', 'id')->where('is_active', true)],
            'business_id' => ['sometimes', 'nullable', 'string', 'max:120'],
            'tax_id' => ['sometimes', 'nullable', 'string', 'max:120'],
            'license_number' => ['sometimes', 'nullable', 'string', 'max:120'],
            'contact_name' => ['sometimes', 'nullable', 'string', 'max:180'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'onboarding_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'risk_level' => ['sometimes', 'nullable', 'string', 'max:20'],
            'rating' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:5'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }

        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }
}
