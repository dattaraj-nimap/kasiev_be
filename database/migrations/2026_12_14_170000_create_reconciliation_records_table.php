<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('statement', 100);
            $table->date('settlement_date')->nullable();
            $table->string('payment_channel', 60);
            $table->string('payment_method', 150)->nullable();
            $table->string('external_reference', 150);
            $table->date('date');
            $table->decimal('amount', 14, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->decimal('variance', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->json('audit')->nullable();
            $table->string('status', 30)->default('review')->index();
            $table->timestamps();
            $table->index(['agency_id', 'status', 'date']);
            $table->index(['payment_id', 'status']);
            $table->index(['agency_id', 'payment_channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_records');
    }
};
