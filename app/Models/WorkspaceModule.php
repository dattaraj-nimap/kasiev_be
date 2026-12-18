<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkspaceModule extends Model
{
    protected $fillable = ['key', 'label', 'menu', 'href', 'icon', 'required_permission', 'supports_write', 'supports_approve', 'supports_export', 'is_active', 'is_system', 'menu_sort_order', 'sort_order'];

    protected function casts(): array
    {
        return [
            'supports_write' => 'boolean',
            'supports_approve' => 'boolean',
            'supports_export' => 'boolean',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'menu_sort_order' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
