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
        $this->addMissingQuotationItemColumns();
        $this->backfillQuotationItems();
        $this->makeRequiredColumnsNonNullable();
        $this->removeLegacyVehicleReference();
        $this->addMissingAssignmentReferences();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('vehicle_quotation_items')->exists()) {
            throw new RuntimeException('Quotation model quantities cannot be converted back to individual vehicle lines after data has been created.');
        }

        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reserved_for_quotation_item_id');
        });

        Schema::table('vehicle_agency_assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('vehicle_quotation_item_id');
        });

        Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
            $table->dropColumn(['manufacturer', 'model', 'quantity']);
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->unique(['vehicle_quotation_id', 'vehicle_id']);
            $table->index('vehicle_id');
        });
    }

    private function addMissingQuotationItemColumns(): void
    {
        if (! Schema::hasColumn('vehicle_quotation_items', 'manufacturer')) {
            Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
                $table->string('manufacturer')->nullable()->after('vehicle_quotation_id');
            });
        }

        if (! Schema::hasColumn('vehicle_quotation_items', 'model')) {
            Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
                $table->string('model')->nullable()->after('manufacturer');
            });
        }

        if (! Schema::hasColumn('vehicle_quotation_items', 'quantity')) {
            Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
                $table->unsignedSmallInteger('quantity')->nullable()->after('model');
            });
        }
    }

    private function backfillQuotationItems(): void
    {
        if (! Schema::hasColumn('vehicle_quotation_items', 'vehicle_id')) {
            return;
        }

        DB::table('vehicle_quotation_items')
            ->where(function ($query): void {
                $query->whereNull('model')
                    ->orWhere('model', '')
                    ->orWhereNull('quantity');
            })
            ->orderBy('id')
            ->chunkById(250, function ($items): void {
                foreach ($items as $item) {
                    $vehicle = DB::table('vehicles')->where('id', $item->vehicle_id)->first(['manufacturer', 'model']);
                    if ($vehicle === null) {
                        throw new RuntimeException('A quoted vehicle is missing; quotation items cannot be migrated safely.');
                    }

                    DB::table('vehicle_quotation_items')->where('id', $item->id)->update([
                        'manufacturer' => $item->manufacturer ?? $vehicle->manufacturer,
                        'model' => $item->model ?: $vehicle->model,
                        'quantity' => $item->quantity ?? 1,
                    ]);
                }
            });
    }

    private function makeRequiredColumnsNonNullable(): void
    {
        $columns = collect(Schema::getColumns('vehicle_quotation_items'))->keyBy('name');

        if (($columns->get('model')['nullable'] ?? false) || ($columns->get('quantity')['nullable'] ?? false)) {
            Schema::table('vehicle_quotation_items', function (Blueprint $table) use ($columns): void {
                if ($columns->get('model')['nullable'] ?? false) {
                    $table->string('model')->nullable(false)->change();
                }

                if ($columns->get('quantity')['nullable'] ?? false) {
                    $table->unsignedSmallInteger('quantity')->nullable(false)->change();
                }
            });
        }
    }

    private function removeLegacyVehicleReference(): void
    {
        if (! Schema::hasColumn('vehicle_quotation_items', 'vehicle_id')) {
            return;
        }

        $hasStandaloneQuotationIndex = collect(Schema::getIndexes('vehicle_quotation_items'))
            ->contains(fn (array $index): bool => $index['columns'] === ['vehicle_quotation_id']);

        if (! $hasStandaloneQuotationIndex) {
            Schema::table('vehicle_quotation_items', function (Blueprint $table): void {
                $table->index('vehicle_quotation_id');
            });
        }

        $foreignKeys = collect(Schema::getForeignKeys('vehicle_quotation_items'))
            ->filter(fn (array $foreignKey): bool => in_array('vehicle_id', $foreignKey['columns'], true));
        $indexes = collect(Schema::getIndexes('vehicle_quotation_items'))
            ->filter(fn (array $index): bool => in_array('vehicle_id', $index['columns'], true));

        Schema::table('vehicle_quotation_items', function (Blueprint $table) use ($foreignKeys, $indexes): void {
            foreach ($foreignKeys as $foreignKey) {
                $table->dropForeign($foreignKey['name']);
            }

            foreach ($indexes as $index) {
                $table->dropIndex($index['name']);
            }

            $table->dropColumn('vehicle_id');
        });
    }

    private function addMissingAssignmentReferences(): void
    {
        if (! Schema::hasColumn('vehicles', 'reserved_for_quotation_item_id')) {
            Schema::table('vehicles', function (Blueprint $table): void {
                $table->foreignId('reserved_for_quotation_item_id')->nullable()->after('reserved_for_quotation_id')
                    ->constrained('vehicle_quotation_items')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('vehicle_agency_assignments', 'vehicle_quotation_item_id')) {
            Schema::table('vehicle_agency_assignments', function (Blueprint $table): void {
                $table->foreignId('vehicle_quotation_item_id')->nullable()->after('vehicle_sales_order_id')
                    ->constrained('vehicle_quotation_items')->nullOnDelete();
            });
        }
    }
};
