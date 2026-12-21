<?php

namespace App\Models;

use Database\Factories\VehicleQuotationItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleQuotationItem extends Model
{
    /** @use HasFactory<VehicleQuotationItemFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['vehicle_quotation_id', 'manufacturer', 'model', 'vin', 'quantity', 'unit_price', 'name'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price' => 'decimal:2'];
    }

    /** @return BelongsTo<VehicleQuotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(VehicleQuotation::class, 'vehicle_quotation_id');
    }

    /** @return HasMany<VehicleAgencyAssignment, $this> */
    public function agencyAssignments(): HasMany
    {
        return $this->hasMany(VehicleAgencyAssignment::class);
    }
}
