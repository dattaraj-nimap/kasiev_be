<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['vehicle_quotation_items', 'vehicle_sales_order_items', 'invoice_items'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'vin')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('vin', 80)->nullable()->after('model');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['vehicle_quotation_items', 'vehicle_sales_order_items', 'invoice_items'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'vin')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('vin');
                });
            }
        }
    }
};

