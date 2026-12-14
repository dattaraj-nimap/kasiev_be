<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'organisation_id', 'agency_id', 'vehicle_sales_order_id', 'created_by_user_id', 'invoice_number', 'name', 'method',
        'invoice_date', 'due_date', 'currency', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'total_amount',
        'notes', 'terms', 'attachment_path', 'attachment_name', 'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2', 'terms' => 'array',
        ];
    }

    /** @return BelongsTo<VehicleSalesOrder, $this> */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(VehicleSalesOrder::class, 'vehicle_sales_order_id');
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
