<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vehicle_categories')) {
            Schema::create('vehicle_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('vehicles', function (Blueprint $table): void {
            if (! Schema::hasColumn('vehicles', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('model_id')->index();
            }
            if (! Schema::hasColumn('vehicles', 'category')) {
                $table->string('category', 120)->nullable()->after('category_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            if (Schema::hasColumn('vehicles', 'category')) {
                $table->dropColumn('category');
            }
            if (Schema::hasColumn('vehicles', 'category_id')) {
                $table->dropColumn('category_id');
            }
        });

        Schema::dropIfExists('vehicle_categories');
    }
};
