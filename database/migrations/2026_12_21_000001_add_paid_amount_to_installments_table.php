<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installments', function (Blueprint $table): void {
            $table->decimal('paid_amount', 12, 2)->default(0)->after('amount');
        });
        Illuminate\Support\Facades\DB::table('installments')->where('status', 'paid')->update(['paid_amount' => Illuminate\Support\Facades\DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('installments', function (Blueprint $table): void {
            $table->dropColumn('paid_amount');
        });
    }
};
