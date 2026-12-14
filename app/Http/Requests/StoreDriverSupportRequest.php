<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDriverSupportRequest extends FormRequest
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
            'type' => ['required', Rule::in(['support', 'incident'])],
            'topic' => [
                'required',
                Rule::in($this->input('type') === 'incident'
                    ? ['breakdown', 'accident', 'theft']
                    : ['payments', 'lease', 'issue', 'other']),
            ],
            'message' => ['required', 'string', 'min:5', 'max:400'],
            'incident_at' => ['required_if:type,incident', 'nullable', 'date', 'before_or_equal:now'],
            'location' => ['required_if:type,incident', 'nullable', 'string', 'max:180'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }
}
