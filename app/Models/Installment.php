<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Installment extends Model
{
    /** @var list<string> */
    protected $fillable = ['lease_id', 'installment_number', 'due_date', 'amount', 'status', 'paid_at', 'reminder_sent_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount' => 'decimal:2', 'paid_at' => 'datetime', 'reminder_sent_at' => 'datetime'];
    }

    /** @return BelongsTo<Lease, $this> */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }
}
