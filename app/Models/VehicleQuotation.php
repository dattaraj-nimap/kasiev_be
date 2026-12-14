<?php

namespace App\Models;

use Database\Factories\VehicleQuotationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VehicleQuotation extends Model
{
    /** @use HasFactory<VehicleQuotationFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'organisation_id', 'agency_id', 'created_by_user_id', 'decided_by_user_id', 'quote_number',
        'contract_reference', 'currency', 'contract_start_date', 'contract_end_date', 'valid_until',
        'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'total_amount', 'notes', 'decision_note',
        'status', 'sent_at', 'decided_at', 'name', 'validity', 'terms', 'attachment_path', 'attachment_name',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'contract_start_date' => 'date',
            'contract_end_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'sent_at' => 'datetime',
            'decided_at' => 'datetime',
            'terms' => 'array',
        ];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<Organisation, $this> */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /** @return HasMany<VehicleQuotationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(VehicleQuotationItem::class);
    }

    /** @return HasOne<VehicleSalesOrder, $this> */
    public function salesOrder(): HasOne
    {
        return $this->hasOne(VehicleSalesOrder::class);
    }
}
