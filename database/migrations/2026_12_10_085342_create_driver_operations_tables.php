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
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->string('registration_number', 40);
            $table->string('manufacturer')->nullable();
            $table->string('model');
            $table->string('vin', 80)->nullable();
            $table->string('color', 50)->nullable();
            $table->string('status', 20)->default('available')->index();
            $table->timestamps();
            $table->unique(['organisation_id', 'registration_number']);
            $table->index(['agency_id', 'status']);
        });

        Schema::create('leases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lease_number', 80);
            $table->decimal('total_amount', 14, 2);
            $table->decimal('daily_installment', 12, 2);
            $table->unsignedSmallInteger('installment_count');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('delivered_at')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique(['organisation_id', 'lease_number']);
            $table->index(['agency_id', 'status']);
            $table->index(['driver_id', 'status']);
        });

        Schema::create('installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_number');
            $table->date('due_date')->index();
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('due')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['lease_id', 'installment_number']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->unsignedSmallInteger('installments_covered');
            $table->date('due_through');
            $table->string('payment_method', 30);
            $table->string('source', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->string('reference', 120)->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['agency_id', 'status', 'submitted_at']);
            $table->index(['driver_id', 'submitted_at']);
        });

        Schema::create('driver_support_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('support')->index();
            $table->string('topic', 40);
            $table->text('message');
            $table->timestamp('incident_at')->nullable();
            $table->string('location', 180)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
            $table->index(['agency_id', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_support_requests');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('leases');
        Schema::dropIfExists('vehicles');
    }
};
