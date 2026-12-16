<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_issue_items', function (Blueprint $table): void {

            /*
            |--------------------------------------------------------------------------
            | PRIMARY KEY
            |--------------------------------------------------------------------------
            */

            $table->id();
            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | GOODS ISSUE REFERENCE
            |--------------------------------------------------------------------------
            */

            $table->foreignId('goods_issue_id')
                ->constrained('goods_issues')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            /*
            |--------------------------------------------------------------------------
            | STORE REQUEST ITEM REFERENCE
            |--------------------------------------------------------------------------
            */

            $table->foreignId('store_request_item_id')
                ->constrained('store_request_items')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            /*
            |--------------------------------------------------------------------------
            | INVENTORY ITEM
            |--------------------------------------------------------------------------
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
            |--------------------------------------------------------------------------
            | ISSUE QUANTITY
            |--------------------------------------------------------------------------
            */

            $table->decimal('issue_qty', 18, 4);

            /*
            |--------------------------------------------------------------------------
            | REMARKS
            |--------------------------------------------------------------------------
            */

            $table->text('remarks')->nullable();

            /*
            |--------------------------------------------------------------------------
            | AUDIT INFORMATION
            |--------------------------------------------------------------------------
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

            /*
            |--------------------------------------------------------------------------
            | TIMESTAMPS
            |--------------------------------------------------------------------------
            */

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | INDEXES
            |--------------------------------------------------------------------------
            */

            $table->unique(
                ['goods_issue_id', 'store_request_item_id'],
                'gi_items_document_sr_item_unique'
            );

            $table->index('store_request_item_id');
            $table->index('item_id');
            $table->index('uom_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_issue_items');
    }
};