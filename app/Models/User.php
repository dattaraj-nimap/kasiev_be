<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'phone', 'password', 'status', 'preferred_locale', 'preferred_locales', 'first_name', 'last_name', 'employee_id', 'organization', 'department', 'job_title', 'branch', 'manager', 'timezone', 'region_id', 'mfa_status', 'account_locked', 'start_date', 'notes'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferred_locales' => 'array',
            'account_locked' => 'boolean',
            'start_date' => 'date',
            'last_login_at' => 'datetime',
        ];
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return HasMany<Driver, $this> */
    public function driverProfiles(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function hasPermission(string $permissionCode): bool
    {
        return $this->memberships()
            ->where('status', 'active')
            ->whereHas('roles.permissions', function (Builder $query) use ($permissionCode): void {
                $query->where('code', $permissionCode);
            })
            ->exists();
    }
}
