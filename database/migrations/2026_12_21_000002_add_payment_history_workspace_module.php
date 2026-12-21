<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('workspace_modules')->insertOrIgnore([
            'key' => 'payment-history',
            'label' => 'Payment History',
            'menu' => 'Finance',
            'href' => 'modules/payments/history.php',
            'icon' => '◷',
            'required_permission' => 'view_own_payment_history',
            'supports_write' => false,
            'supports_approve' => false,
            'supports_export' => false,
            'is_active' => true,
            'is_system' => true,
            'menu_sort_order' => 30,
            'sort_order' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('workspace_modules')->where('key', 'payment-history')->delete();
    }
};
