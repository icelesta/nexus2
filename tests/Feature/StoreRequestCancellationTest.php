<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StoreRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreRequestCancellationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('store_request_items');
        Schema::dropIfExists('store_requests');

        Schema::create('store_requests', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->nullable();
            $table->string('sr_no')->nullable();
            $table->string('status');
            $table->softDeletes();
        });

        Schema::create('store_request_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_request_id');
            $table->decimal('issued_qty', 18, 4)->default(0);
            $table->softDeletes();

            $table->index('store_request_id');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('store_request_items');
        Schema::dropIfExists('store_requests');

        parent::tearDown();
    }

    public function test_waiting_approval_store_request_can_be_cancelled(): void
    {
        $storeRequest = $this->createStoreRequest(
            StoreRequest::STATUS_WAITING_APPROVAL
        );

        $this->assertTrue($storeRequest->canCancel());
    }

    public function test_approved_store_request_can_be_cancelled(): void
    {
        $storeRequest = $this->createStoreRequest(
            StoreRequest::STATUS_APPROVED
        );

        $this->assertTrue($storeRequest->canCancel());
    }

    public function test_approved_store_request_cannot_be_cancelled_after_goods_issue(): void
    {
        $storeRequest = $this->createStoreRequest(
            StoreRequest::STATUS_APPROVED,
            issuedQty: 2
        );

        $this->assertFalse($storeRequest->canCancel());
    }

    public function test_draft_store_request_cannot_be_cancelled(): void
    {
        $storeRequest = $this->createStoreRequest(
            StoreRequest::STATUS_DRAFT
        );

        $this->assertFalse($storeRequest->canCancel());
    }

    private function createStoreRequest(
        string $status,
        float $issuedQty = 0
    ): StoreRequest {
        $id = DB::table('store_requests')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'sr_no' => 'TEST-' . Str::upper(Str::random(10)),
            'status' => $status,
        ]);

        DB::table('store_request_items')->insert([
            'store_request_id' => $id,
            'issued_qty' => $issuedQty,
        ]);

        return StoreRequest::query()->findOrFail($id);
    }
}