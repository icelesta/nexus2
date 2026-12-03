<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_request_audits', function (Blueprint $table): void {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | DOCUMENT REFERENCES
            |--------------------------------------------------------------------------
            | Intentionally without foreign keys so audit history survives
            | document or item deletion.
            */

            $table->unsignedBigInteger('store_request_id');

            $table->unsignedBigInteger('store_request_item_id')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | EVENT
            |--------------------------------------------------------------------------
            */

            $table->string('event_type', 60);

            $table->string('field_name', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | CHANGE DETAILS
            |--------------------------------------------------------------------------
            */

            $table->longText('old_value')->nullable();

            $table->longText('new_value')->nullable();

            $table->text('reason')->nullable();

            $table->json('metadata')->nullable();

            /*
            |--------------------------------------------------------------------------
            | ACTOR
            |--------------------------------------------------------------------------
            */

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            /*
            |--------------------------------------------------------------------------
            | TIMESTAMP
            |--------------------------------------------------------------------------
            */

            $table->timestamp('created_at')->useCurrent();

            /*
            |--------------------------------------------------------------------------
            | INDEXES
            |--------------------------------------------------------------------------
            */

            $table->index(
                ['store_request_id', 'created_at'],
                'sr_audit_document_created_index'
            );

            $table->index(
                ['store_request_item_id', 'created_at'],
                'sr_audit_item_created_index'
            );

            $table->index('event_type');

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_request_audits');
    }
};