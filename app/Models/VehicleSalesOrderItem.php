<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleSalesOrderItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['vehicle_sales_order_id', 'name', 'model', 'category', 'vin', 'registration_number', 'color', 'battery_serial', 'quantity', 'unit_price'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'decimal:2'];
    }

    /** @return BelongsTo<VehicleSalesOrder, $this> */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(VehicleSalesOrder::class);
    }
}
