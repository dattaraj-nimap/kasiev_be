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
        Schema::create('workspace_modules', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('label', 150);
            $table->string('menu', 100)->index();
            $table->string('href', 255);
            $table->string('icon', 20)->default('•');
            $table->string('required_permission', 100)->nullable();
            $table->boolean('supports_write')->default(true);
            $table->boolean('supports_approve')->default(true);
            $table->boolean('supports_export')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('menu_sort_order')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_modules');
    }
};
