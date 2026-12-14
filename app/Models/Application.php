<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'applicant_user_id', 'submitted_by_user_id', 'type', 'status', 'details', 'applicant_password_hash', 'enrollment_token_hash', 'enrollment_expires_at', 'review_note', 'reviewed_by_user_id', 'reviewed_at', 'submitted_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['details' => 'array', 'enrollment_expires_at' => 'datetime', 'reviewed_at' => 'datetime', 'submitted_at' => 'datetime'];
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
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_user_id');
    }
}
