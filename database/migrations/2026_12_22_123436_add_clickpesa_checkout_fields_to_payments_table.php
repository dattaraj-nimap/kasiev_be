<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('clickpesa_order_reference', 40)->nullable()->unique()->after('clickpesa_status');
            $table->text('clickpesa_checkout_url')->nullable()->after('clickpesa_order_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['clickpesa_order_reference']);
            $table->dropColumn(['clickpesa_order_reference', 'clickpesa_checkout_url']);
        });
    }
};
