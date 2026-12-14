<?php

namespace App\Models;

use Database\Factories\VehicleSalesOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleSalesOrder extends Model
{
    /** @use HasFactory<VehicleSalesOrderFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'organisation_id', 'agency_id', 'vehicle_quotation_id', 'initiated_by_user_id', 'completed_by_user_id',
        'order_number', 'currency', 'total_amount', 'status', 'initiated_at', 'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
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
}
