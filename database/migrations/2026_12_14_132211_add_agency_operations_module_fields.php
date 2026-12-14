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
        Schema::table('leases', function (Blueprint $table): void {
            $table->string('name', 150)->nullable();
            $table->string('plan', 60)->nullable();
            $table->string('frequency', 30)->nullable();
            $table->date('agreement_date')->nullable();
            $table->decimal('deposit', 14, 2)->default(0);
            $table->unsignedTinyInteger('grace_days')->default(0);
            $table->string('method', 60)->nullable();
            $table->string('rationale', 150)->nullable();
            $table->string('disclosure_version', 100)->nullable();
            $table->date('disclosure_date')->nullable();
            $table->date('first_due_date')->nullable();
            $table->text('fee_disclosure')->nullable();
            $table->text('ownership_terms')->nullable();
            $table->text('early_settlement')->nullable();
            $table->text('default_terms')->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
        });

        Schema::table('drivers', function (Blueprint $table): void {
            $table->string('identity_type', 40)->nullable();
            $table->string('licence_class', 100)->nullable();
            $table->string('operating_use', 80)->nullable();
            $table->string('operator_permit', 100)->nullable();
            $table->date('permit_expiry')->nullable();
            $table->string('district', 100)->nullable();
            $table->string('ward', 100)->nullable();
        });

        Schema::table('installments', function (Blueprint $table): void {
            $table->string('name', 150)->nullable();
            $table->date('expected_date')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('invoice_id')->nullable()->after('lease_id')->constrained('invoices')->nullOnDelete();
            $table->string('name', 150)->nullable();
            $table->string('payer', 150)->nullable();
            $table->string('currency', 3)->default('TZS');
            $table->date('payment_date')->nullable();
            $table->date('settled_date')->nullable();
            $table->string('method', 60)->nullable();
            $table->string('channel', 60)->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['lease_id']);
            $table->unsignedBigInteger('lease_id')->nullable()->change();
            $table->foreign('lease_id')->references('id')->on('leases')->cascadeOnDelete();
            $table->dropForeign(['driver_id']);
            $table->unsignedBigInteger('driver_id')->nullable()->change();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();
        });

        Schema::create('arrears_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->decimal('amount', 14, 2);
            $table->date('due_date');
            $table->string('contact', 30);
            $table->string('reason', 150)->nullable();
            $table->string('reminder', 150)->nullable();
            $table->string('priority', 30)->default('Medium');
            $table->date('next_contact')->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->timestamps();
            $table->index(['agency_id', 'status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arrears_records');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['lease_id']);
            $table->unsignedBigInteger('lease_id')->nullable(false)->change();
            $table->foreign('lease_id')->references('id')->on('leases')->cascadeOnDelete();
            $table->dropForeign(['driver_id']);
            $table->unsignedBigInteger('driver_id')->nullable(false)->change();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();
            $table->dropColumn(['invoice_id', 'name', 'payer', 'currency', 'payment_date', 'settled_date', 'method', 'channel', 'notes', 'attachment_path', 'attachment_name']);
        });
        Schema::table('installments', function (Blueprint $table): void {
            $table->dropColumn(['name', 'expected_date', 'notes']);
        });
        Schema::table('drivers', function (Blueprint $table): void {
            $table->dropColumn(['identity_type', 'licence_class', 'operating_use', 'operator_permit', 'permit_expiry', 'district', 'ward']);
        });
        Schema::table('leases', function (Blueprint $table): void {
            $table->dropColumn(['name', 'plan', 'frequency', 'agreement_date', 'deposit', 'grace_days', 'method', 'rationale', 'disclosure_version', 'disclosure_date', 'first_due_date', 'fee_disclosure', 'ownership_terms', 'early_settlement', 'default_terms', 'notes', 'attachment_path', 'attachment_name']);
        });
    }
};
