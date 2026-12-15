<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleModel extends Model
{
    protected $fillable = ['manufacturer_id', 'name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return BelongsTo<VehicleManufacturer, $this> */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(VehicleManufacturer::class, 'manufacturer_id');
    }
}
