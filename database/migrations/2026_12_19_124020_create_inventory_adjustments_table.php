<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_adjustments', function (Blueprint $table): void {
            $table->id();

            /*
             * Document Identity
             */
            $table->uuid('uuid')->unique();
            $table->string('adjustment_no', 50)->unique();

            /*
             * Organization and Warehouse
             */
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            /*
             * Transaction Information
             */
            $table->date('adjustment_date');

            $table->string('status', 30)->default('DRAFT');

            $table->text('remarks')->nullable();

            /*
             * Submission
             */
            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('submitted_at')->nullable();

            /*
             * Final Approval
             */
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('approved_at')->nullable();

            /*
             * Rejection
             */
            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('rejected_at')->nullable();

            $table->text('rejection_reason')->nullable();

            /*
             * Stock Posting
             */
            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('posted_at')->nullable();

            /*
             * Cancellation
             */
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamp('cancelled_at')->nullable();

            $table->text('cancellation_reason')->nullable();

            /*
             * Record Ownership
             */
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->timestamps();

            /*
             * Indexes
             */
            $table->index(
                ['company_id', 'adjustment_date'],
                'ia_company_date_index'
            );

            $table->index(
                ['warehouse_id', 'status'],
                'ia_warehouse_status_index'
            );

            $table->index(
                ['status', 'adjustment_date'],
                'ia_status_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustments');
    }
};