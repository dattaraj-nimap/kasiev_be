<?php

namespace App\Http\Requests;

use App\Models\Region;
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
            'risk_level' => ['sometimes', 'nullable', 'in:Low,Medium,High'],
            'rating' => ['sometimes', 'nullable', 'numeric', 'min:1', 'max:5'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'business_type' => ['sometimes', 'nullable', 'in:Sole proprietor,Partnership,Company,Other'],
            'registration_authority' => ['sometimes', 'nullable', 'string', 'max:120'],
            'permit_reference' => ['sometimes', 'nullable', 'string', 'max:120'],
            'permit_expiry' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Africa/Dar_es_Salaam')->toDateString()],
            'district' => ['sometimes', 'nullable', 'string', 'max:120'],
            'ward' => ['sometimes', 'nullable', 'string', 'max:120'],
            'attachment' => ['sometimes', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'permit_expiry.after_or_equal' => 'Permit expiry must be today or a future date.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $aliases = [
            'businessId' => 'business_id',
            'taxId' => 'tax_id',
            'license' => 'license_number',
            'contactName' => 'contact_name',
            'contact' => 'phone',
            'onboardingDate' => 'onboarding_date',
            'risk' => 'risk_level',
            'businessType' => 'business_type',
            'registrationAuthority' => 'registration_authority',
            'permitRef' => 'permit_reference',
            'permitExpiry' => 'permit_expiry',
        ];
        $values = [];

        foreach ($aliases as $frontendField => $apiField) {
            if (! $this->exists($apiField) && $this->exists($frontendField)) {
                $values[$apiField] = $this->input($frontendField);
            }
        }

        if ($this->filled('region')) {
            $region = trim((string) $this->input('region'));
            $regionId = ctype_digit($region)
                ? (int) $region
                : Region::query()
                    ->where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($region)])
                    ->value('id');

            $values['region_id'] = $regionId ?? $region;
        }

        if ($this->has('name')) {
            $values['name'] = trim((string) $this->input('name'));
        }

        if ($this->filled('email')) {
            $values['email'] = mb_strtolower(trim((string) $this->input('email')));
        }

        $this->merge($values);
    }
}
