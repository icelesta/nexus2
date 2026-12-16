<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('direct_market_items', function (Blueprint $table) {
            $table->boolean('is_split_item')
                ->default(false)
                ->after('status');
        });

        Schema::table('assignment_direct_market_items', function (Blueprint $table) {
            $table->boolean('is_split_item')
                ->default(false)
                ->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('assignment_direct_market_items', function (Blueprint $table) {
            $table->dropColumn('is_split_item');
        });

        Schema::table('direct_market_items', function (Blueprint $table) {
            $table->dropColumn('is_split_item');
        });
    }
};