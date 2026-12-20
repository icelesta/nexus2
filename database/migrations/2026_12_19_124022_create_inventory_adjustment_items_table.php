<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_adjustment_items', function (Blueprint $table): void {
            $table->id();

            /*
             * Document Reference
             */
            $table->foreignId('inventory_adjustment_id')
                ->constrained('inventory_adjustments')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            /*
             * Item Reference
             */
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('uom_id')
                ->constrained('uoms')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            /*
             * Adjustment Direction
             */
            $table->string('adjustment_type', 20);
            // INCREASE / DECREASE

            $table->decimal('quantity', 18, 4);

            /*
             * Valuation Method
             */
            $table->string('valuation_method', 30);
            // MANUAL_COST / LATEST_AVERAGE_COST / AVERAGE_COST

            /*
             * Cost Snapshot
             */
            $table->decimal('unit_cost', 18, 4);

            $table->decimal('total_cost', 18, 4);

            $table->decimal('avg_cost_before', 18, 4)->nullable();

            $table->decimal('avg_cost_after', 18, 4)->nullable();

            /*
             * Stock Snapshot
             */
            $table->decimal('qty_before', 18, 4);

            $table->decimal('qty_after', 18, 4);

            /*
             * Item Remarks
             */
            $table->text('remarks')->nullable();

            /*
             * Record Ownership
             */
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamps();

            /*
             * Indexes
             */
            $table->unique(
                ['inventory_adjustment_id', 'item_id'],
                'iai_adjustment_item_unique'
            );

            $table->index(
                ['item_id', 'adjustment_type'],
                'iai_item_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustment_items');
    }
};