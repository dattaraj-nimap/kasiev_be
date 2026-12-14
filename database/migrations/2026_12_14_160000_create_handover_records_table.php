<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained('leases')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->date('date');
            $table->string('site', 150)->nullable();
            $table->string('receiver', 150)->nullable();
            $table->string('condition', 40)->default('New');
            $table->unsignedInteger('odometer')->default(0);
            $table->unsignedTinyInteger('battery')->default(100);
            $table->unsignedTinyInteger('keys')->default(0);
            $table->string('charger', 150)->nullable();
            $table->string('checklist', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->json('gallery')->nullable();
            $table->json('audit')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
            $table->index(['agency_id', 'status', 'date']);
            $table->index(['lease_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_records');
    }
};
