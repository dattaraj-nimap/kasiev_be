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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('first_name', 150)->nullable();
            $table->string('last_name', 150)->nullable();
            $table->string('employee_id', 150)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->string('branch', 150)->nullable();
            $table->string('manager', 150)->nullable();
            $table->string('timezone', 150)->nullable();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('mfa_status', 20)->default('Pending');
            $table->boolean('account_locked')->default(false)->index();
            $table->date('start_date')->nullable();
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['region_id']);
            $table->dropColumn(['first_name', 'last_name', 'employee_id', 'organization', 'department', 'job_title', 'branch', 'manager', 'timezone', 'region_id', 'mfa_status', 'account_locked', 'start_date', 'notes']);
        });
    }
};
