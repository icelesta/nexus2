<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('store_requests', 'allocation_journal_coa_id')) {
                $table->foreignId('allocation_journal_coa_id')
                    ->nullable()
                    ->after('warehouse_id')
                    ->constrained('chart_of_accounts')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('store_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('store_requests', 'allocation_journal_coa_id')) {
                $table->dropForeign(['allocation_journal_coa_id']);
                $table->dropColumn('allocation_journal_coa_id');
            }
        });
    }
};