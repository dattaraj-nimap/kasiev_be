<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportRequest extends Model
{
    protected $table = 'driver_support_requests';

    /** @var list<string> */
    protected $fillable = ['organisation_id', 'agency_id', 'driver_id', 'user_id', 'type', 'topic', 'message', 'incident_at', 'location', 'photo_path', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['incident_at' => 'datetime'];
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
