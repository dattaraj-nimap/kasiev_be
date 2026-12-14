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
        Schema::create('vehicle_sales_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_quotation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('initiated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_number', 80);
            $table->string('currency', 3)->default('TZS');
            $table->decimal('total_amount', 14, 2);
            $table->string('status', 20)->default('completed')->index();
            $table->timestamp('initiated_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'order_number']);
            $table->index(['agency_id', 'status', 'created_at']);
        });

        Schema::table('vehicle_agency_assignments', function (Blueprint $table): void {
            $table->foreignId('vehicle_sales_order_id')->nullable()->after('agency_id')
                ->constrained('vehicle_sales_orders')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_agency_assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('vehicle_sales_order_id');
        });

        Schema::dropIfExists('vehicle_sales_orders');
    }
};
