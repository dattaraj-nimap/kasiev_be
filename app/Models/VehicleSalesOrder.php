<?php

namespace App\Models;

use Database\Factories\VehicleSalesOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleSalesOrder extends Model
{
    /** @use HasFactory<VehicleSalesOrderFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'organisation_id', 'agency_id', 'vehicle_quotation_id', 'initiated_by_user_id', 'completed_by_user_id',
        'order_number', 'currency', 'total_amount', 'status', 'initiated_at', 'completed_at', 'name', 'contract_reference',
        'order_date', 'delivery_date', 'discount_amount', 'tax_rate', 'tax_amount', 'notes', 'terms', 'attachment_path', 'attachment_name',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
            'order_date' => 'date',
            'delivery_date' => 'date',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'terms' => 'array',
        ];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<VehicleQuotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(VehicleQuotation::class, 'vehicle_quotation_id');
    }

    /** @return HasMany<VehicleSalesOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(VehicleSalesOrderItem::class);
    }
}
