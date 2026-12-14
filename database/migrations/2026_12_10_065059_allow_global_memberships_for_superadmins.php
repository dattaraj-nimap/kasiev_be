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
        Schema::table('memberships', function (Blueprint $table): void {
            $table->foreignId('organisation_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('memberships')->whereNull('organisation_id')->exists()) {
            throw new RuntimeException('Global memberships must be reassigned before this migration can be rolled back.');
        }

        Schema::table('memberships', function (Blueprint $table): void {
            $table->foreignId('organisation_id')->nullable(false)->change();
        });
    }
};
