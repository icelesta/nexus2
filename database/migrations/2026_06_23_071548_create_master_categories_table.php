<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('master_categories')) {
            return;
        }

        Schema::create('master_categories', function (Blueprint $table) {

            // PRIMARY KEY
            $table->id();
            $table->uuid('uuid')->unique();

            // COMPANY
            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            // HIERARCHY
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('master_categories')
                ->nullOnDelete();

            $table->unsignedTinyInteger('level')->default(1);

            // GENERAL INFORMATION
            $table->string('category_code', 50);
            $table->string('category_name', 200);
            $table->string('module', 100);
            $table->text('description')->nullable();

            // STATUS
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            // AUDIT
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // TIMESTAMP
            $table->timestamps();
            $table->softDeletes();

            // CONSTRAINTS
            $table->unique([
                'company_id',
                'module',
                'category_code',
            ]);

            // INDEX
            $table->index('company_id');
            $table->index('parent_id');
            $table->index('module');
            $table->index('category_name');
            $table->index('level');
            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        // Intentionally empty to protect existing database tables.
    }
};