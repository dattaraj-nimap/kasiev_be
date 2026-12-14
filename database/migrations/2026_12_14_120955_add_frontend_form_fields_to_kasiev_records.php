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
        Schema::table('agencies', function (Blueprint $table): void {
            $table->string('business_type', 40)->nullable();
            $table->string('registration_authority', 120)->nullable();
            $table->string('permit_reference', 120)->nullable();
            $table->date('permit_expiry')->nullable();
            $table->string('district', 120)->nullable();
            $table->string('ward', 120)->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
        });

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('registration_state', 40)->nullable();
            $table->string('registration_document_reference', 120)->nullable();
            $table->string('vehicle_use', 180)->nullable();
            $table->decimal('motor_kw', 8, 1)->nullable();
            $table->string('battery_serial', 150)->nullable();
            $table->unsignedInteger('payload_kg')->nullable();
            $table->unsignedTinyInteger('battery_percentage')->nullable();
            $table->unsignedInteger('odometer_km')->nullable();
            $table->string('condition', 40)->nullable();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->string('supplier', 150)->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->json('gallery_paths')->nullable();
        });

        Schema::table('vehicle_quotations', function (Blueprint $table): void {
            $table->string('name', 150)->nullable();
            $table->unsignedSmallInteger('validity')->nullable();
            $table->json('terms')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
        });

        Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
            $table->string('name')->nullable();
        });

        Schema::table('vehicle_sales_orders', function (Blueprint $table): void {
            $table->string('name', 150)->nullable();
            $table->string('contract_reference', 120)->nullable();
            $table->date('order_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->json('terms')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
        });

        Schema::create('vehicle_sales_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_sales_order_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('model', 120);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->timestamps();
        });
        DB::table('vehicle_sales_orders')->orderBy('id')->get()->each(function (object $order): void {
            $items = DB::table('vehicle_quotation_items')->where('vehicle_quotation_id', $order->vehicle_quotation_id)->get();
            foreach ($items as $item) {
                DB::table('vehicle_sales_order_items')->insert([
                    'vehicle_sales_order_id' => $order->id,
                    'name' => $item->name ?? $item->model,
                    'model' => $item->model,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_sales_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('invoice_number', 80);
            $table->string('name', 150);
            $table->string('method', 40);
            $table->date('invoice_date');
            $table->date('due_date');
            $table->string('currency', 3)->default('TZS');
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->text('notes')->nullable();
            $table->json('terms')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('status', 30)->default('issued')->index();
            $table->timestamps();
            $table->unique(['organisation_id', 'invoice_number']);
            $table->index(['agency_id', 'invoice_date']);
        });

        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('model', 120);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('vehicle_sales_order_items');
        Schema::table('vehicle_sales_orders', function (Blueprint $table): void {
            $table->dropColumn(['name', 'contract_reference', 'order_date', 'delivery_date', 'discount_amount', 'tax_rate', 'tax_amount', 'notes', 'terms', 'attachment_path', 'attachment_name']);
        });
        Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
            $table->dropColumn('name');
        });
        Schema::table('vehicle_quotations', function (Blueprint $table): void {
            $table->dropColumn(['name', 'validity', 'terms', 'attachment_path', 'attachment_name']);
        });
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('region_id');
            $table->dropColumn(['name', 'year', 'registration_state', 'registration_document_reference', 'vehicle_use', 'motor_kw', 'battery_serial', 'payload_kg', 'battery_percentage', 'odometer_km', 'condition', 'supplier', 'warranty_expiry', 'amount', 'notes', 'attachment_path', 'attachment_name', 'gallery_paths']);
        });
        Schema::table('agencies', function (Blueprint $table): void {
            $table->dropColumn(['business_type', 'registration_authority', 'permit_reference', 'permit_expiry', 'district', 'ward', 'attachment_path', 'attachment_name']);
        });
    }
};
