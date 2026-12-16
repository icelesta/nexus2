<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_issues', function (Blueprint $table) {
            $table->char('qr_token_hash', 64)
                ->nullable()
                ->unique();

            $table->timestamp('qr_generated_at')
                ->nullable();

            $table->string('recipient_name', 255)
                ->nullable();

            $table->string('recipient_identifier', 100)
                ->nullable();

            $table->string('recipient_signature_path', 500)
                ->nullable();

            $table->char('recipient_signature_sha256', 64)
                ->nullable();

            $table->timestamp('receipt_confirmed_at')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('goods_issues', function (Blueprint $table) {
            $table->dropUnique(
                'goods_issues_qr_token_hash_unique'
            );

            $table->dropColumn([
                'qr_token_hash',
                'qr_generated_at',
                'recipient_name',
                'recipient_identifier',
                'recipient_signature_path',
                'recipient_signature_sha256',
                'receipt_confirmed_at',
            ]);
        });
    }
};