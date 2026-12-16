<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'assignment_material_requisition_items';

        if (!Schema::hasTable($tableName)) {
            return;
        }

        // ITEM SNAPSHOT
        if (!Schema::hasColumn($tableName, 'item_id')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('item_id')
                    ->nullable()
                    ->after('purchase_requisition_item_id');
            });
        }

        if (!Schema::hasColumn($tableName, 'item_code')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('item_code', 100)
                    ->nullable()
                    ->after('item_id');
            });
        }

        if (!Schema::hasColumn($tableName, 'item_name')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('item_name', 255)
                    ->nullable()
                    ->after('item_code');
            });
        }

        if (!Schema::hasColumn($tableName, 'item_description')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('item_description')
                    ->nullable()
                    ->after('item_name');
            });
        }

        if (!Schema::hasColumn($tableName, 'specification')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('specification')
                    ->nullable()
                    ->after('item_description');
            });
        }

        // UOM SNAPSHOT
        if (!Schema::hasColumn($tableName, 'uom_id')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('uom_id')
                    ->nullable()
                    ->after('specification');
            });
        }

        if (!Schema::hasColumn($tableName, 'uom_code')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('uom_code', 50)
                    ->nullable()
                    ->after('uom_id');
            });
        }

        // QUANTITY SNAPSHOT
        if (!Schema::hasColumn($tableName, 'requested_qty')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('requested_qty', 18, 4)
                    ->default(0)
                    ->after('assigned_qty');
            });
        }

        if (!Schema::hasColumn($tableName, 'approved_qty')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('approved_qty', 18, 4)
                    ->default(0)
                    ->after('requested_qty');
            });
        }

        if (!Schema::hasColumn($tableName, 'remaining_qty')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('remaining_qty', 18, 4)
                    ->default(0)
                    ->after('approved_qty');
            });
        }

        // REQUIREMENT SNAPSHOT
        if (!Schema::hasColumn($tableName, 'warehouse_id')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('warehouse_id')
                    ->nullable()
                    ->after('remaining_qty');
            });
        }

        if (!Schema::hasColumn($tableName, 'required_date')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->date('required_date')
                    ->nullable()
                    ->after('warehouse_id');
            });
        }

        if (!Schema::hasColumn($tableName, 'delivery_location')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('delivery_location', 255)
                    ->nullable()
                    ->after('required_date');
            });
        }

        // FOREIGN KEYS
        $foreignKeys = [
            'item_id' => [
                'name' => 'fk_amri_item',
                'reference' => 'items',
            ],
            'uom_id' => [
                'name' => 'fk_amri_uom',
                'reference' => 'uoms',
            ],
            'warehouse_id' => [
                'name' => 'fk_amri_wh',
                'reference' => 'warehouses',
            ],
        ];

        foreach ($foreignKeys as $column => $config) {
            $existingForeignKey = DB::selectOne(
                'SELECT CONSTRAINT_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?
                   AND REFERENCED_TABLE_NAME = ?
                 LIMIT 1',
                [$tableName, $column, $config['reference']]
            );

            if (!$existingForeignKey) {
                Schema::table($tableName, function (Blueprint $table) use ($column, $config) {
                    $table->foreign($column, $config['name'])
                        ->references('id')
                        ->on($config['reference'])
                        ->nullOnDelete();
                });
            }
        }

        // INDEXES
        $indexes = [
            'idx_amri_item' => ['item_id'],
            'idx_amri_item_code' => ['item_code'],
            'idx_amri_wh' => ['warehouse_id'],
            'idx_amri_item_supplier' => ['item_id', 'supplier_id'],
        ];

        foreach ($indexes as $indexName => $columns) {
            $existingIndex = DB::selectOne(
                'SELECT INDEX_NAME
                 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND INDEX_NAME = ?
                 LIMIT 1',
                [$tableName, $indexName]
            );

            if (!$existingIndex) {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty to protect existing database structure and data.
    }
};