<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleQuotationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_agencies') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'agency_id' => ['required', 'integer', 'exists:agencies,id'],
            'name' => ['required', 'string', 'max:150'],
            'quote_number' => ['required', 'string', 'max:80'],
            'contract_reference' => ['required', 'string', 'max:120'],
            'currency' => ['sometimes', 'in:TZS'],
            'contract_start_date' => ['required', 'date_format:Y-m-d'],
            'contract_end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:contract_start_date'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.today('Africa/Dar_es_Salaam')->toDateString()],
            'validity' => ['nullable', 'integer', 'min:1', 'max:365'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0', 'max:999999999999.99'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'array', 'max:20'],
            'terms.*' => ['string', 'max:80'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:180'],
            'items.*.manufacturer' => ['nullable', 'string', 'max:120'],
            'items.*.model' => ['required', 'string', 'max:120'],
            'items.*.vin' => ['nullable', 'string', 'max:80'],
            'items.*.quantity' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
        ];
    }
}
