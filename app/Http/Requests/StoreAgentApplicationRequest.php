<?php

namespace App\Http\Requests;

use App\Models\Region;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreAgentApplicationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $aliases = [
            'businessId' => 'business_id',
            'taxId' => 'tax_id',
            'contactName' => 'contact_name',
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

        if (! $this->exists('region_id') && $this->filled('region')) {
            $region = trim((string) $this->input('region'));
            $regionId = ctype_digit($region)
                ? (int) $region
                : Region::query()
                    ->where('is_active', true)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($region)])
                    ->value('id');

            $values['region_id'] = $regionId;
            $values['region'] = $regionId
                ? Region::query()->whereKey($regionId)->value('name')
                : $region;
        } elseif ($this->filled('region_id') && ! $this->filled('region')) {
            $values['region'] = Region::query()->whereKey($this->input('region_id'))->value('name');
        }

        $values['email'] = mb_strtolower(trim((string) $this->input('email')));
        $this->merge($values);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'region_id' => ['required', 'integer', Rule::exists('regions', 'id')->where('is_active', true)],
            'contact' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(12)],
            'address' => ['required', 'string', 'max:1000'],
            'license' => ['required', 'string', 'max:150'],
            'business_type' => ['nullable', 'in:Sole proprietor,Partnership,Company,Other'],
            'registration_authority' => ['nullable', 'string', 'max:120'],
            'permit_reference' => ['nullable', 'string', 'max:120'],
            'permit_expiry' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Africa/Dar_es_Salaam')->toDateString()],
            'district' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'password_confirmation' => ['required', 'string'],
            'region' => ['nullable', 'string', 'max:180'],
            'business_id' => ['nullable', 'string', 'max:150'],
            'tax_id' => ['nullable', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:180'],
            'onboarding_date' => ['nullable', 'date_format:Y-m-d'],
            'risk_level' => ['nullable', 'in:Low,Medium,High'],
            'rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:700'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'permit_expiry.after_or_equal' => 'Permit expiry must be today or a future date.',
        ];
    }
}
