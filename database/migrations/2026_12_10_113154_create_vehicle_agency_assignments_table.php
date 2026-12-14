<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropForeign(['agency_id']);
            $table->foreignId('agency_id')->nullable()->change();
            $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
        });

        Schema::create('vehicle_agency_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contract_reference', 120)->nullable();
            $table->date('contract_start_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('assigned_at');
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
            $table->index(['agency_id', 'status']);
            $table->index(['vehicle_id', 'status']);
        });

        DB::table('vehicles')
            ->whereNotNull('agency_id')
            ->orderBy('id')
            ->chunkById(250, function ($vehicles): void {
                foreach ($vehicles as $vehicle) {
                    DB::table('vehicle_agency_assignments')->insert([
                        'vehicle_id' => $vehicle->id,
                        'agency_id' => $vehicle->agency_id,
                        'contract_reference' => null,
                        'assigned_at' => $vehicle->created_at ?? now(),
                        'created_at' => $vehicle->created_at ?? now(),
                        'updated_at' => $vehicle->updated_at ?? now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('vehicles')->whereNull('agency_id')->exists()) {
            throw new RuntimeException('Unassigned inventory vehicles must be assigned before rolling back this migration.');
        }

        Schema::dropIfExists('vehicle_agency_assignments');

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropForeign(['agency_id']);
            $table->foreignId('agency_id')->nullable(false)->change();
            $table->foreign('agency_id')->references('id')->on('agencies')->cascadeOnDelete();
        });
    }
};
