<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StoreRequest;
use App\Models\User;
use App\Services\Approval\ApprovalTransactionService;
use App\Services\Inventory\StoreRequestAuditService;
use App\Services\Inventory\StoreRequestReservationService;
use App\Services\Inventory\StoreRequestService;
use App\Services\Inventory\StoreRequestItemService;
use App\Services\Numbering\NumberingService;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use Spatie\Permission\PermissionRegistrar;

class StoreRequestCancellationServiceTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();

        DB::table('users')->insert([
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'company_id' => 1,
            'is_active' => true,
        ]);

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Cancel:StoreRequest',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('model_has_permissions')->insert([
            'permission_id' => $permissionId,
            'model_type' => User::class,
            'model_id' => 1,
        ]);

        // Clear Spatie permission cache after inserting test permission.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Auth::login(User::query()->findOrFail(1));
    }

    protected function tearDown(): void
    {
        Auth::logout();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'store_request_audits',
            'item_stocks',
            'store_request_items',
            'store_requests',
            'warehouses',
            'role_has_permissions',
            'model_has_permissions',
            'model_has_roles',
            'roles',
            'permissions',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_approved_store_request_cancellation_releases_stock_and_records_audit(): void
    {
        $storeRequestId = $this->createApprovedStoreRequest(
            requestQty: 4,
            issuedQty: 0,
            reservedQty: 4,
        );

        $service = $this->makeService();

        $result = $service->cancel(
            $storeRequestId,
            'Cancellation test',
        );

        $this->assertSame(
            StoreRequest::STATUS_CANCELLED,
            $result->status,
        );

        $this->assertSame(1, (int) $result->cancelled_by);
        $this->assertSame('Cancellation test', $result->cancellation_reason);
        $this->assertNotNull($result->cancelled_at);

        $stock = DB::table('item_stocks')
            ->where('item_id', 100)
            ->where('warehouse_id', 10)
            ->first();

        $this->assertEquals(0, (float) $stock->qty_reserved);
        $this->assertEquals(20, (float) $stock->qty_available);

        $events = DB::table('store_request_audits')
            ->where('store_request_id', $storeRequestId)
            ->pluck('event_type')
            ->all();

        $this->assertContains('STOCK_RESERVATION_RELEASED', $events);
        $this->assertContains('CANCELLED', $events);
    }

    public function test_cancellation_rolls_back_when_reserved_stock_is_insufficient(): void
    {
        $storeRequestId = $this->createApprovedStoreRequest(
            requestQty: 4,
            issuedQty: 0,
            reservedQty: 2,
        );

        $service = $this->makeService();

        try {
            $service->cancel(
                $storeRequestId,
                'Cancellation rollback test',
            );

            $this->fail('Expected cancellation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'Reserved stock is insufficient',
                $exception->getMessage(),
            );
        }

        $storeRequest = DB::table('store_requests')
            ->where('id', $storeRequestId)
            ->first();

        $this->assertSame(
            StoreRequest::STATUS_APPROVED,
            $storeRequest->status,
        );

        $this->assertNull($storeRequest->cancelled_by);
        $this->assertNull($storeRequest->cancelled_at);
        $this->assertNull($storeRequest->cancellation_reason);

        $stock = DB::table('item_stocks')
            ->where('item_id', 100)
            ->where('warehouse_id', 10)
            ->first();

        $this->assertEquals(2, (float) $stock->qty_reserved);
        $this->assertEquals(18, (float) $stock->qty_available);

        $cancelAuditCount = DB::table('store_request_audits')
            ->where('store_request_id', $storeRequestId)
            ->where('event_type', 'CANCELLED')
            ->count();

        $this->assertSame(0, $cancelAuditCount);
    }

    private function makeService(): StoreRequestService
    {
        return new StoreRequestService(
            new StoreRequest(),
            Mockery::mock(NumberingService::class),
            Mockery::mock(StoreRequestItemService::class),
            new StoreRequestAuditService(),
            Mockery::mock(ApprovalTransactionService::class),
            new StoreRequestReservationService(),
            app(DatabaseManager::class),
        );
    }

    private function createApprovedStoreRequest(
        float $requestQty,
        float $issuedQty,
        float $reservedQty,
    ): int {
        $now = now();

        $storeRequestId = DB::table('store_requests')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'sr_no' => 'TEST-' . Str::upper(Str::random(8)),
            'company_id' => 1,
            'department_id' => 1,
            'warehouse_id' => 10,
            'sr_date' => $now->toDateString(),
            'required_date' => $now->toDateString(),
            'requester_id' => 1,
            'priority' => 'NORMAL',
            'purpose' => 'Cancellation test',
            'status' => StoreRequest::STATUS_APPROVED,
            'approved_at' => $now,
            'created_by' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('store_request_items')->insert([
            'store_request_id' => $storeRequestId,
            'item_id' => 100,
            'uom_id' => 1,
            'request_qty' => $requestQty,
            'available_qty_snapshot' => 20,
            'issued_qty' => $issuedQty,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('item_stocks')->insert([
            'item_id' => 100,
            'warehouse_id' => 10,
            'qty_on_hand' => 20,
            'qty_reserved' => $reservedQty,
            'qty_available' => 20 - $reservedQty,
        ]);

        return (int) $storeRequestId;
    }

    private function createTestSchema(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');

            $table->primary([
                'role_id',
                'model_id',
                'model_type',
            ]);
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');

            $table->primary([
                'permission_id',
                'model_id',
                'model_type',
            ]);
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');

            $table->primary(['permission_id', 'role_id']);
        });        

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('warehouse_code')->nullable();
            $table->string('name')->nullable();
            $table->softDeletes();
        });

        Schema::create('store_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->string('sr_no')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->date('sr_date')->nullable();
            $table->date('required_date')->nullable();
            $table->unsignedBigInteger('requester_id')->nullable();
            $table->string('priority')->nullable();
            $table->text('purpose')->nullable();
            $table->string('status');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_request_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_request_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->decimal('request_qty', 18, 4)->default(0);
            $table->decimal('available_qty_snapshot', 18, 4)->default(0);
            $table->decimal('issued_qty', 18, 4)->default(0);
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('item_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('qty_on_hand', 18, 4)->default(0);
            $table->decimal('qty_reserved', 18, 4)->default(0);
            $table->decimal('qty_available', 18, 4)->default(0);
            $table->date('last_stock_take')->nullable();
            $table->unique(['item_id', 'warehouse_id']);
        });

        Schema::create('store_request_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_request_id');
            $table->unsignedBigInteger('store_request_item_id')->nullable();
            $table->string('event_type');
            $table->string('field_name')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }
}