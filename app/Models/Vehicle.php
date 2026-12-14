<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'reserved_for_quotation_id', 'reserved_for_quotation_item_id', 'registration_number', 'manufacturer', 'model', 'vin', 'color', 'status'];

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return HasMany<Lease, $this> */
    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    /** @return HasOne<Lease, $this> */
    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->where('status', 'active');
    }

    /** @return HasMany<VehicleAgencyAssignment, $this> */
    public function agencyAssignments(): HasMany
    {
        return $this->hasMany(VehicleAgencyAssignment::class);
    }

    /** @return HasOne<VehicleAgencyAssignment, $this> */
    public function currentAgencyAssignment(): HasOne
    {
        return $this->hasOne(VehicleAgencyAssignment::class)->where('status', 'active');
    }

    /** @return BelongsTo<VehicleQuotation, $this> */
    public function reservedForQuotation(): BelongsTo
    {
        return $this->belongsTo(VehicleQuotation::class, 'reserved_for_quotation_id');
    }

    /** @return BelongsTo<VehicleQuotationItem, $this> */
    public function reservedForQuotationItem(): BelongsTo
    {
        return $this->belongsTo(VehicleQuotationItem::class, 'reserved_for_quotation_item_id');
    }
}
