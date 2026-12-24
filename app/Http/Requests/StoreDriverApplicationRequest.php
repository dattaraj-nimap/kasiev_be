<?php

namespace App\Http\Requests;

use App\Models\Region;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDriverApplicationRequest extends FormRequest
{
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
            'agency_id' => ['required', 'integer', Rule::exists('agencies', 'id')->where('status', 'active')],
            'agentCode' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:180'],
            'email' => ['required', 'email', 'max:255'],
            'contact' => ['required', 'regex:/^\+255[67]\d{8}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Africa/Dar_es_Salaam')->subYears(18)->toDateString()],
            'gender' => ['nullable', 'string', 'max:30'],
            'emergency_contact_name' => ['nullable', 'string', 'max:180'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'driving_since' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.today('Africa/Dar_es_Salaam')->toDateString()],
            'license_number' => ['required', 'string', 'max:120'],
            'license_expires_at' => ['nullable', 'date_format:Y-m-d', 'after:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date_of_birth.required' => 'Date of birth is required.',
            'date_of_birth.before_or_equal' => 'Driver must be at least 18 years old.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $aliases = [
            'license' => 'license_number',
            'dob' => 'date_of_birth',
            'emergencyContact' => 'emergency_contact_name',
            'drivingSince' => 'driving_since',
            'licenseExpiry' => 'license_expires_at',
        ];
        $values = [];

        foreach ($aliases as $frontendField => $apiField) {
            if (! $this->exists($apiField) && $this->exists($frontendField)) {
                $values[$apiField] = $this->input($frontendField);
            }
        }

        if (! $this->exists('agency_id') && $this->filled('agentCode')) {
            $agentCode = trim((string) $this->input('agentCode'));
            if (preg_match('/^AGT-(\d+)$/i', $agentCode, $matches) === 1) {
                $values['agency_id'] = (int) $matches[1];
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
            $values['region_id'] = $regionId ?? $region;
        }

        $phone = preg_replace('/\D+/', '', (string) $this->input('contact'));
        $phone = str_starts_with($phone, '0') ? '255'.substr($phone, 1) : $phone;
        $phone = str_starts_with($phone, '255') ? $phone : '255'.$phone;

        $values['email'] = mb_strtolower(trim((string) $this->input('email')));
        $values['contact'] = '+'.$phone;
        $this->merge($values);
    }
}
