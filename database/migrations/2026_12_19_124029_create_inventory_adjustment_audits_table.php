<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_adjustment_audits', function (Blueprint $table): void {
            $table->id();

            /*
             * Document References
             *
             * Intentionally without foreign keys so audit history
             * survives document or item deletion.
             */
            $table->unsignedBigInteger('inventory_adjustment_id');

            $table->unsignedBigInteger('inventory_adjustment_item_id')
                ->nullable();

            /*
             * Event
             */
            $table->string('event_type', 60);

            $table->string('field_name', 100)
                ->nullable();

            /*
             * Change Details
             */
            $table->longText('old_value')->nullable();

            $table->longText('new_value')->nullable();

            $table->text('reason')->nullable();

            $table->json('metadata')->nullable();

            /*
             * Actor
             */
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            /*
             * Server Timestamp
             */
            $table->timestamp('created_at')->useCurrent();

            /*
             * Indexes
             */
            $table->index(
                ['inventory_adjustment_id', 'created_at'],
                'ia_audit_document_created_index'
            );

            $table->index(
                ['inventory_adjustment_item_id', 'created_at'],
                'ia_audit_item_created_index'
            );

            $table->index('event_type');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustment_audits');
    }
};