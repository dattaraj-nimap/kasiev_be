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
        Schema::table('regions', function (Blueprint $table): void {
            $table->boolean('active')->default(true)->after('name');
        });
        DB::table('regions')->update(['active' => DB::raw('is_active')]);

        Schema::create('districts', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('support_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
        DB::table('support_categories')->insert(array_map(fn (string $name): array => ['name' => $name, 'active' => true, 'created_at' => now(), 'updated_at' => now()], ['Payments', 'Lease', 'Breakdown', 'Accident', 'Theft', 'Account access', 'Vehicle service request', 'Other']));

        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('support_categories')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('contact', 30);
            $table->date('due_date');
            $table->string('priority', 20)->default('Medium');
            $table->string('source', 150)->nullable();
            $table->string('assignee', 150)->nullable();
            $table->text('response')->nullable();
            $table->date('resolved_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->json('audit')->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->timestamps();
            $table->index(['agency_id', 'status', 'due_date']);
            $table->index(['agency_id', 'category_id', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('support_categories');
        Schema::dropIfExists('districts');
        Schema::table('regions', function (Blueprint $table): void {
            $table->dropColumn('active');
        });
    }
};
