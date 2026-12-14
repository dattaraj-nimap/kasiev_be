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
        Schema::create('vehicle_quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('quote_number', 80);
            $table->string('contract_reference', 120);
            $table->string('currency', 3)->default('TZS');
            $table->date('contract_start_date');
            $table->date('contract_end_date')->nullable();
            $table->date('valid_until')->nullable();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->text('notes')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['organisation_id', 'quote_number']);
            $table->index(['agency_id', 'status', 'created_at']);
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->foreignId('reserved_for_quotation_id')->nullable()->after('agency_id')
                ->constrained('vehicle_quotations')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reserved_for_quotation_id');
        });

        Schema::dropIfExists('vehicle_quotations');
    }
};
