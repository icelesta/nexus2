<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_adjustments', function (Blueprint $table): void {
            $table->foreignId('allocation_journal_coa_id')
                ->nullable()
                ->after('adjustment_type')
                ->constrained('chart_of_accounts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('inventory_adjustment_items', function (Blueprint $table): void {
            $table->foreignId('allocation_journal_coa_id')
                ->nullable()
                ->after('adjustment_type')
                ->constrained('chart_of_accounts')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_adjustment_items', function (Blueprint $table): void {
            $table->dropForeign(['allocation_journal_coa_id']);
            $table->dropColumn('allocation_journal_coa_id');
        });

        Schema::table('inventory_adjustments', function (Blueprint $table): void {
            $table->dropForeign(['allocation_journal_coa_id']);
            $table->dropColumn('allocation_journal_coa_id');
        });
    }
};