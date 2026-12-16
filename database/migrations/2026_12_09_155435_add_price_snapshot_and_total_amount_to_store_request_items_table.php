<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_request_items', function (Blueprint $table): void {
            $table->decimal('average_price_snapshot', 18, 4)
                ->nullable()
                ->after('request_qty');

            $table->decimal('total_amount', 36, 4)
                ->nullable()
                ->after('average_price_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('store_request_items', function (Blueprint $table): void {
            $table->dropColumn([
                'average_price_snapshot',
                'total_amount',
            ]);
        });
    }
};