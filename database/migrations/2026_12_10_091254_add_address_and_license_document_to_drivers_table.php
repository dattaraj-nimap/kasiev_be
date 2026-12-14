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
        Schema::table('drivers', function (Blueprint $table): void {
            $table->text('address')->nullable();
            $table->string('license_document_path')->nullable();
            $table->string('license_document_name')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table): void {
            $table->dropColumn(['address', 'license_document_path', 'license_document_name']);
        });
    }
};
