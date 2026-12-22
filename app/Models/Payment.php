<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @var list<string> */
    protected $hidden = ['attachment_path', 'attachment_name', 'pesapal_tracking_id', 'pesapal_status', 'pesapal_checkout_url', 'clickpesa_status', 'clickpesa_order_reference', 'clickpesa_checkout_url', 'frontend_return_url'];

    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'driver_id', 'lease_id', 'installment_id', 'invoice_id', 'submitted_by_user_id', 'reviewed_by_user_id', 'amount', 'installments_covered', 'installment_allocation', 'due_through', 'payment_method', 'source', 'status', 'reference', 'review_note', 'submitted_at', 'driver_submitted_at', 'reviewed_at', 'name', 'payer', 'currency', 'payment_date', 'settled_date', 'method', 'channel', 'notes', 'attachment_path', 'attachment_name', 'pesapal_tracking_id', 'pesapal_status', 'pesapal_checkout_url', 'clickpesa_status', 'clickpesa_order_reference', 'clickpesa_checkout_url', 'frontend_return_url'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'installment_allocation' => 'array', 'due_through' => 'date', 'payment_date' => 'date', 'settled_date' => 'date', 'submitted_at' => 'datetime', 'driver_submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /** @return BelongsTo<Lease, $this> */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<User, $this> */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }
}
