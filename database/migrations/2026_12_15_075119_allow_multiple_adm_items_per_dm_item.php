<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Create replacement index for the foreign key.
        Schema::table('assignment_direct_market_items', function (Blueprint $table) {
            $table->index(
                'direct_market_item_id',
                'idx_admi_dm_item'
            );
        });

        // Step 2: Drop the unique index after replacement exists.
        Schema::table('assignment_direct_market_items', function (Blueprint $table) {
            $table->dropUnique('uq_admi_dm_item');
        });
    }

    public function down(): void
    {
        // Restore unique index first.
        Schema::table('assignment_direct_market_items', function (Blueprint $table) {
            $table->unique(
                'direct_market_item_id',
                'uq_admi_dm_item'
            );
        });

        // Then remove the replacement index.
        Schema::table('assignment_direct_market_items', function (Blueprint $table) {
            $table->dropIndex('idx_admi_dm_item');
        });
    }
};