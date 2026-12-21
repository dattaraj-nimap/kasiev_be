<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'reserved_for_quotation_id', 'reserved_for_quotation_item_id', 'registration_number', 'manufacturer', 'manufacturer_id', 'model', 'model_id', 'category_id', 'category', 'vin', 'color', 'status', 'name', 'year', 'registration_state', 'registration_document_reference', 'vehicle_use', 'motor_kw', 'battery_serial', 'payload_kg', 'battery_percentage', 'odometer_km', 'condition', 'region_id', 'supplier', 'warranty_expiry', 'amount', 'notes', 'attachment_path', 'attachment_name', 'gallery_paths'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['warranty_expiry' => 'date', 'amount' => 'decimal:2', 'motor_kw' => 'decimal:1', 'gallery_paths' => 'array'];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsTo<VehicleManufacturer, $this> */
    public function vehicleManufacturer(): BelongsTo
    {
        return $this->belongsTo(VehicleManufacturer::class, 'manufacturer_id');
    }

    /** @return BelongsTo<VehicleModel, $this> */
    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'model_id');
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
