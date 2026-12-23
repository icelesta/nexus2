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
        /*
         * Validate historical data before schema changes.
         */
        $headers = DB::table('inventory_adjustments')
            ->select('id')
            ->orderBy('id')
            ->get();

        $backfill = [];

        foreach ($headers as $header) {
            $types = DB::table('inventory_adjustment_items')
                ->where('inventory_adjustment_id', $header->id)
                ->distinct()
                ->pluck('adjustment_type')
                ->map(fn ($type) => strtoupper(trim((string) $type)))
                ->filter()
                ->values();

            if ($types->count() !== 1) {
                throw new RuntimeException(
                    "Inventory Adjustment #{$header->id} must have exactly one valid Adjustment Type."
                );
            }

            if (! in_array($types->first(), ['INCREASE', 'DECREASE'], true)) {
                throw new RuntimeException(
                    "Invalid Adjustment Type on Inventory Adjustment #{$header->id}."
                );
            }

            $backfill[$header->id] = $types->first();
        }

        /*
         * Add Header Adjustment Type.
         */
        Schema::table('inventory_adjustments', function (Blueprint $table): void {
            $table->string('adjustment_type', 20)->nullable();
        });

        /*
         * Backfill existing documents from their Items.
         */
        foreach ($backfill as $headerId => $type) {
            DB::table('inventory_adjustments')
                ->where('id', $headerId)
                ->update([
                    'adjustment_type' => $type,
                ]);
        }

        /*
         * Enforce mandatory Header Adjustment Type.
         */
        Schema::table('inventory_adjustments', function (Blueprint $table): void {
            $table->string('adjustment_type', 20)
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_adjustments', function (Blueprint $table): void {
            $table->dropColumn('adjustment_type');
        });
    }
};