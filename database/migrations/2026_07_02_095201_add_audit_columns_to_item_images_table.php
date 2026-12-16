<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('item_images')) {
            return;
        }

        // Add only missing columns.
        if (!Schema::hasColumn('item_images', 'uuid')) {
            Schema::table('item_images', function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->after('id');
            });
        }

        if (!Schema::hasColumn('item_images', 'created_by')) {
            Schema::table('item_images', function (Blueprint $table) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('uuid');
            });
        }

        if (!Schema::hasColumn('item_images', 'updated_by')) {
            Schema::table('item_images', function (Blueprint $table) {
                $table->foreignId('updated_by')
                    ->nullable()
                    ->after('created_by');
            });
        }

        if (!Schema::hasColumn('item_images', 'deleted_by')) {
            Schema::table('item_images', function (Blueprint $table) {
                $table->foreignId('deleted_by')
                    ->nullable()
                    ->after('updated_by');
            });
        }

        // Add missing foreign keys only.
        foreach (['created_by', 'updated_by', 'deleted_by'] as $column) {
            $foreignKey = DB::selectOne(
                'SELECT CONSTRAINT_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?
                   AND REFERENCED_TABLE_NAME = ?
                 LIMIT 1',
                ['item_images', $column, 'users']
            );

            if (!$foreignKey) {
                Schema::table('item_images', function (Blueprint $table) use ($column) {
                    $table->foreign($column)
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                });
            }
        }

        // Add UUID unique index only if it does not exist.
        $uniqueUuidIndex = DB::selectOne(
            'SELECT INDEX_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND NON_UNIQUE = 0
             GROUP BY INDEX_NAME
             HAVING COUNT(*) = 1
                AND MAX(COLUMN_NAME) = ?
             LIMIT 1',
            ['item_images', 'uuid']
        );

        if (!$uniqueUuidIndex) {
            Schema::table('item_images', function (Blueprint $table) {
                $table->unique('uuid', 'item_images_uuid_unique');
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty to protect existing database structure and data.
    }
};