<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_stock_movements', function (Blueprint $table): void {
            /*
             * Inventory Adjustment References
             */
            $table->foreignId('inventory_adjustment_id')
                ->nullable()
                ->after('goods_issue_item_id')
                ->constrained('inventory_adjustments')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('inventory_adjustment_item_id')
                ->nullable()
                ->after('inventory_adjustment_id')
                ->constrained('inventory_adjustment_items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            /*
             * Prevent Duplicate Posting
             *
             * One adjustment item can only produce
             * one stock movement.
             */
            $table->unique(
                'inventory_adjustment_item_id',
                'ism_inventory_adjustment_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('inventory_stock_movements', function (Blueprint $table): void {
            $table->dropUnique(
                'ism_inventory_adjustment_item_unique'
            );

            $table->dropForeign(['inventory_adjustment_item_id']);
            $table->dropForeign(['inventory_adjustment_id']);

            $table->dropColumn([
                'inventory_adjustment_item_id',
                'inventory_adjustment_id',
            ]);
        });
    }
};