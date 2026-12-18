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
        if (Schema::hasTable('translation_keys')) {
            if (DB::table('translation_keys')->exists()) {
                throw new RuntimeException('The translation_keys table already contains data. Review the failed migration before retrying.');
            }
            Schema::drop('translation_keys');
        }

        Schema::create('translation_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('module', 60)->index();
            $table->string('key', 180);
            $table->text('source_text');
            $table->timestamps();
            $table->unique(['module', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_keys');
    }
};
