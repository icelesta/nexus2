<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('warehouse_types')) {
            return;
        }

        Schema::create('warehouse_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->nullOnDelete();

            $table->string('type_code', 20)->unique();
            $table->string('type_name', 100);
            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable();
            $table->string('color', 20)->default('#2563eb');

            $table->boolean('allow_receipt')->default(true);
            $table->boolean('allow_issue')->default(true);
            $table->boolean('allow_transfer')->default(true);
            $table->boolean('allow_production')->default(false);
            $table->boolean('allow_sales')->default(false);
            $table->boolean('allow_adjustment')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            $table->text('remarks')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('company_id');
            $table->index('type_code');
            $table->index('type_name');
            $table->index('is_default');
            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        // Intentionally empty to protect existing database tables.
    }
};