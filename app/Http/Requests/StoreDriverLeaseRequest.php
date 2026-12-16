<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDriverLeaseRequest extends FormRequest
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
            'lease_number' => ['required', 'string', 'max:80'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'total_amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'daily_installment' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'installment_count' => ['required', 'integer', 'min:1', 'max:3660'],
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'delivered_at' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
