<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_agencies') ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'sales_order_id' => ['required', 'integer', 'exists:vehicle_sales_orders,id'],
            'invoice_number' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:150'],
            'method' => ['required', 'in:Bank Transfer,M-Pesa,Airtel Money,Mixx by Yas,Cash'],
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'array', 'max:20'],
            'terms.*' => ['string', 'max:80'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:180'],
            'items.*.model' => ['required', 'string', 'max:120'],
            'items.*.category' => ['nullable', 'string', 'max:120'],
            'items.*.vin' => ['nullable', 'string', 'max:80'],
            'items.*.registration_number' => ['nullable', 'string', 'max:40'],
            'items.*.color' => ['nullable', 'string', 'max:50'],
            'items.*.battery_serial' => ['nullable', 'string', 'max:150'],
            'items.*.quantity' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }
}
