<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_request_items', function (Blueprint $table): void {
            $table->decimal('qty_on_hand_snapshot', 18, 4)
                ->nullable()
                ->after('available_qty_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('store_request_items', function (Blueprint $table): void {
            $table->dropColumn('qty_on_hand_snapshot');
        });
    }
};