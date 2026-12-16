<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('store_request_items', function (Blueprint $table) {
            $table->unsignedBigInteger('allocation_journal_coa_id')
                ->nullable()
                ->after('issued_qty');

            $table->boolean('allocation_journal_is_default')
                ->default(true)
                ->after('allocation_journal_coa_id');

            $table->foreign('allocation_journal_coa_id')
                ->references('id')
                ->on('chart_of_accounts')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_request_items', function (Blueprint $table) {
            $table->dropForeign(['allocation_journal_coa_id']);

            $table->dropColumn([
                'allocation_journal_coa_id',
                'allocation_journal_is_default',
            ]);
        });
    }
};
