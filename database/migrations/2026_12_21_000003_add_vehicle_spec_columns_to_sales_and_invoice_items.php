<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['vehicle_sales_order_items', 'invoice_items'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'category')) {
                    $table->string('category', 120)->nullable()->after('model');
                }
                if (! Schema::hasColumn($tableName, 'registration_number')) {
                    $table->string('registration_number', 40)->nullable()->after('vin');
                }
                if (! Schema::hasColumn($tableName, 'color')) {
                    $table->string('color', 50)->nullable()->after('registration_number');
                }
                if (! Schema::hasColumn($tableName, 'battery_serial')) {
                    $table->string('battery_serial', 150)->nullable()->after('color');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['vehicle_sales_order_items', 'invoice_items'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                foreach (['category', 'registration_number', 'color', 'battery_serial'] as $col) {
                    if (Schema::hasColumn($tableName, $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

