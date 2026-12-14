<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'code', 'country_code', 'is_active'];

    /** @return HasMany<Agency, $this> */
    public function agencies(): HasMany
    {
        return $this->hasMany(Agency::class);
    }

    /** @return HasMany<Driver, $this> */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }
}
