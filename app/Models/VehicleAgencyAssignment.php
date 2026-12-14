<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleAgencyAssignment extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'vehicle_id',
        'agency_id',
        'vehicle_sales_order_id',
        'vehicle_quotation_item_id',
        'assigned_by_user_id',
        'contract_reference',
        'contract_start_date',
        'contract_end_date',
        'notes',
        'status',
        'assigned_at',
        'returned_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'contract_start_date' => 'date',
            'contract_end_date' => 'date',
            'assigned_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    /** @return BelongsTo<VehicleSalesOrder, $this> */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(VehicleSalesOrder::class, 'vehicle_sales_order_id');
    }

    /** @return BelongsTo<VehicleQuotationItem, $this> */
    public function quotationItem(): BelongsTo
    {
        return $this->belongsTo(VehicleQuotationItem::class);
    }
}
