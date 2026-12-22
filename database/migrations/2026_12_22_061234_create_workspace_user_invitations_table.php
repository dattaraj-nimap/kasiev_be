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
        Schema::create('workspace_user_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 180);
            $table->string('last_name', 150)->nullable();
            $table->string('email')->index();
            $table->string('phone', 30)->nullable();
            $table->string('role_slug', 80);
            $table->foreignId('region_id')->constrained()->restrictOnDelete();
            $table->string('employee_id', 150)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->string('branch', 150)->nullable();
            $table->string('manager', 150)->nullable();
            $table->string('timezone', 150)->default('Africa/Dar_es_Salaam');
            $table->json('preferred_locales');
            $table->boolean('account_locked')->default(false);
            $table->text('notes')->nullable();
            $table->string('token_hash', 64)->unique()->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_user_invitations');
    }
};
