<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lease extends Model
{
    /** @var list<string> */
    protected $hidden = ['attachment_path', 'attachment_name'];

    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'driver_id', 'vehicle_id', 'created_by_user_id', 'lease_number', 'name', 'plan', 'frequency', 'agreement_date', 'total_amount', 'deposit', 'daily_installment', 'installment_count', 'start_date', 'first_due_date', 'end_date', 'delivered_at', 'grace_days', 'method', 'rationale', 'disclosure_version', 'disclosure_date', 'fee_disclosure', 'ownership_terms', 'early_settlement', 'default_terms', 'notes', 'attachment_path', 'attachment_name', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'daily_installment' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'delivered_at' => 'date',
            'first_due_date' => 'date',
            'agreement_date' => 'date',
            'disclosure_date' => 'date',
            'deposit' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Agency, $this> */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
