<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    /** @var list<string> */
    protected $hidden = ['license_document_path', 'license_document_name'];

    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'user_id', 'region_id', 'driver_number', 'date_of_birth', 'gender', 'identity_type', 'licence_class', 'operating_use', 'operator_permit', 'permit_expiry', 'district', 'ward', 'emergency_contact_name', 'emergency_contact_phone', 'driving_since', 'license_number', 'license_expires_at', 'address', 'license_document_path', 'license_document_name', 'verification_status', 'risk_level', 'notes', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'driving_since' => 'date', 'license_expires_at' => 'date', 'permit_expiry' => 'date'];
    }

    /** @return BelongsTo<Organisation, $this> */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return HasMany<Lease, $this> */
    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<SupportRequest, $this> */
    public function supportRequests(): HasMany
    {
        return $this->hasMany(SupportRequest::class);
    }
}
