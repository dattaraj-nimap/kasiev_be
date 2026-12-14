<?php

namespace App\Http\Requests;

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
            'name' => ['required', 'string', 'max:180'],
            'email' => ['required', 'email', 'max:255'],
            'contact' => ['required', 'regex:/^\+255[67]\d{8}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', 'string', 'max:30'],
            'emergency_contact_name' => ['nullable', 'string', 'max:180'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'driving_since' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'license_number' => ['required', 'string', 'max:120'],
            'license_expires_at' => ['nullable', 'date_format:Y-m-d', 'after:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/\D+/', '', (string) $this->input('contact'));
        $phone = str_starts_with($phone, '0') ? '255'.substr($phone, 1) : $phone;
        $phone = str_starts_with($phone, '255') ? $phone : '255'.$phone;

        $this->merge([
            'email' => strtolower((string) $this->input('email')),
            'contact' => '+'.$phone,
        ]);
    }
}
