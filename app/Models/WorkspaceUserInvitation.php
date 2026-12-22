<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkspaceUserInvitation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'organisation_id',
        'agency_id',
        'invited_by_user_id',
        'name',
        'last_name',
        'email',
        'phone',
        'role_slug',
        'region_id',
        'employee_id',
        'organization',
        'department',
        'job_title',
        'branch',
        'manager',
        'timezone',
        'preferred_locales',
        'account_locked',
        'notes',
        'token_hash',
        'expires_at',
        'accepted_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'preferred_locales' => 'array',
            'account_locked' => 'boolean',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
