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
        Schema::table('arrears_records', function (Blueprint $table) {
            $table->foreignId('installment_id')->nullable()->after('lease_id')->unique()->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('arrears_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('installment_id');
        });
    }
};
