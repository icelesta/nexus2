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
            |--------------------------------------------------------------------------
            | GOODS ISSUE REFERENCES
            |--------------------------------------------------------------------------
            */

            $table->foreignId('goods_issue_id')
                ->nullable()
                ->after('goods_receipt_item_id')
                ->constrained('goods_issues')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('goods_issue_item_id')
                ->nullable()
                ->after('goods_issue_id')
                ->constrained('goods_issue_items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            /*
            |--------------------------------------------------------------------------
            | DUPLICATE POSTING PREVENTION
            |--------------------------------------------------------------------------
            */

            $table->unique(
                'goods_issue_item_id',
                'ism_goods_issue_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('inventory_stock_movements', function (Blueprint $table): void {

            $table->dropUnique('ism_goods_issue_item_unique');

            $table->dropForeign(['goods_issue_item_id']);
            $table->dropForeign(['goods_issue_id']);

            $table->dropColumn([
                'goods_issue_item_id',
                'goods_issue_id',
            ]);
        });
    }
};