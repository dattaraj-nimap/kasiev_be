<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_manufacturers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('vehicle_models', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('manufacturer_id')->constrained('vehicle_manufacturers')->restrictOnDelete();
            $table->string('name', 150);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
            $table->unique(['manufacturer_id', 'name']);
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->foreignId('manufacturer_id')->nullable()->after('manufacturer')->constrained('vehicle_manufacturers')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->after('model')->constrained('vehicle_models')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropForeign(['manufacturer_id']);
            $table->dropForeign(['model_id']);
            $table->dropColumn(['manufacturer_id', 'model_id']);
        });
        Schema::dropIfExists('vehicle_models');
        Schema::dropIfExists('vehicle_manufacturers');
    }
};
