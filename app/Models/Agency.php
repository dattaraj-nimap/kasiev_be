<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agency extends Model
{
    /** @var list<string> */
    protected $fillable = ['organisation_id', 'region_id', 'name', 'business_id', 'tax_id', 'license_number', 'contact_name', 'email', 'phone', 'address', 'onboarding_date', 'risk_level', 'rating', 'status', 'notes'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['onboarding_date' => 'date', 'rating' => 'decimal:2'];
    }

    /** @return BelongsTo<Organisation, $this> */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** @return HasMany<Driver, $this> */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }
}
