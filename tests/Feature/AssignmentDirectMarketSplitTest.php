<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApprovalTransaction;
use App\Models\ApprovalTransactionStep;
use App\Models\AssignmentDirectMarket;
use App\Models\AssignmentDirectMarketDocument;
use App\Models\AssignmentDirectMarketItem;
use App\Models\DirectMarket;
use App\Models\DirectMarketItem;
use App\Models\TransactionNumbering;
use App\Models\User;
use App\Services\Approval\ApprovalTransactionService;
use App\Services\Numbering\NumberingService;
use App\Services\Purchasing\AssignmentDirectMarketService;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use Illuminate\Database\QueryException;

class AssignmentDirectMarketSplitTest extends TestCase
{
    private const ACTOR_ID = 1;
    private const COMPANY_ID = 1;
    private const BRANCH_ID = 8;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();
        $this->createTestUser();
        $this->createNumberingConfigurations();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Auth::login(User::query()->findOrFail(self::ACTOR_ID));
    }

    protected function tearDown(): void
    {
        Auth::logout();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        parent::tearDown();
    }

    private function makeService(): AssignmentDirectMarketService
    {
        return new AssignmentDirectMarketService(
            new AssignmentDirectMarket(),
            new NumberingService(),
            app(DatabaseManager::class),
            Mockery::mock(ApprovalTransactionService::class),
        );
    }

    private function createTestUser(): void
    {
        DB::table('users')->insert([
            'id' => self::ACTOR_ID,
            'name' => 'DM Split Test User',
            'email' => 'dm-split-test@example.com',
            'password' => bcrypt('password'),
            'company_id' => self::COMPANY_ID,
            'is_active' => true,
        ]);

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Update:AssignmentDirectMarket',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('model_has_permissions')->insert([
            'permission_id' => $permissionId,
            'model_type' => User::class,
            'model_id' => self::ACTOR_ID,
        ]);
    }

    private function createNumberingConfigurations(): void
    {
        DB::table('companies')->insert([
            'id' => self::COMPANY_ID,
            'timezone' => 'Asia/Jakarta',
        ]);

        DB::table('branches')->insert([
            'id' => self::BRANCH_ID,
            'branch_code' => 'TEST',
        ]);

        DB::table('transaction_numberings')->insert([
            [
                'company_id' => self::COMPANY_ID,
                'business_unit_id' => null,
                'branch_id' => self::BRANCH_ID,
                'department_id' => null,
                'document_type' => TransactionNumbering::DOC_DIRECT_MARKET,
                'document_name' => 'Direct Market',
                'prefix' => 'DM',
                'number_separator' => '/',
                'current_number' => 10,
                'reset_type' => 'Never',
                'format_pattern' => '{PREFIX}/{RUNNING}',
                'running_digits' => 4,
                'start_number' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'company_id' => self::COMPANY_ID,
                'business_unit_id' => null,
                'branch_id' => self::BRANCH_ID,
                'department_id' => null,
                'document_type' => TransactionNumbering::DOC_ASSIGNMENT_DIRECT_MARKET,
                'document_name' => 'Assignment Direct Market',
                'prefix' => 'ADM',
                'number_separator' => '/',
                'current_number' => 20,
                'reset_type' => 'Never',
                'format_pattern' => '{PREFIX}/{RUNNING}',
                'running_digits' => 4,
                'start_number' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
    private function createTestSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role_code')->nullable();
            $table->string('guard_name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('timezone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_code')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('business_unit_id')->nullable();

            $table->string('department_code', 30)->unique();
            $table->string('department_name', 150);
            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });        

        Schema::create('transaction_numberings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('business_unit_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('document_type');
            $table->string('document_name')->nullable();
            $table->string('prefix')->nullable();
            $table->string('suffix')->nullable();
            $table->string('number_separator')->nullable();
            $table->unsignedInteger('current_number')->default(0);
            $table->string('reset_type')->nullable();
            $table->string('format_pattern')->nullable();
            $table->timestamp('last_generated_at')->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('module')->nullable();
            $table->unsignedInteger('running_digits')->default(4);
            $table->unsignedInteger('start_number')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('approval_masters', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('module');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_master_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('approval_master_id');
            $table->unsignedInteger('approval_level');
            $table->unsignedBigInteger('role_id');
            $table->boolean('is_required')->default(true);
            $table->timestamps();
        });

        Schema::create('approval_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('approval_master_id');
            $table->string('document_type');
            $table->unsignedBigInteger('document_id');
            $table->string('document_no')->nullable();
            $table->unsignedInteger('current_level');
            $table->string('status');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique([
                'approval_master_id',
                'document_type',
                'document_id',
            ]);
        });

        Schema::create('approval_transaction_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('approval_transaction_id');
            $table->unsignedBigInteger('approval_master_step_id')->nullable();
            $table->unsignedInteger('approval_level');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->string('role_code')->nullable();
            $table->string('role_name')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->string('status');
            $table->string('action')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique([
                'approval_transaction_id',
                'approval_level',
            ]);
        });

        Schema::create('direct_markets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('dm_no', 50)->unique();

            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('business_unit_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('currency_id');

            $table->string('material_type', 20)->default('PRODUCT');
            $table->unsignedBigInteger('allocation_journal_id')->nullable();

            $table->string('delivery_location')->nullable();
            $table->string('reference_no')->nullable();
            $table->text('remarks')->nullable();

            $table->date('request_date');
            $table->date('required_date')->nullable();
            $table->unsignedBigInteger('requester_id');

            $table->string('status', 30)->default('Draft');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('direct_market_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('direct_market_id');

            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('uom_id');

            $table->decimal('qty', 18, 4);
            $table->decimal('unit_price', 18, 4)->nullable();

            $table->date('required_date')->nullable();
            $table->unsignedBigInteger('allocation_journal_id')->nullable();
            $table->string('delivery_location')->nullable();
            $table->text('remarks')->nullable();

            $table->string('status', 30)->default('Draft');
            $table->boolean('is_split_item')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });        

        Schema::create('assignment_direct_markets', function (Blueprint $table) {
            $table->id();

            $table->string('document_no', 50)->nullable();
            $table->date('document_date');
            $table->unsignedBigInteger('direct_market_id')->unique();

            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('business_unit_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();

            $table->string('delivery_location')->nullable();
            $table->string('reference_no')->nullable();
            $table->date('request_date')->nullable();
            $table->date('required_date')->nullable();

            $table->unsignedBigInteger('shipping_address_id')->nullable();
            $table->text('payment_instruction')->nullable();

            $table->unsignedBigInteger('requester_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at')->nullable();

            $table->string('status', 30)->default('Draft');
            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('assignment_direct_market_items', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('assignment_direct_market_id');
            $table->unsignedBigInteger('direct_market_item_id')->unique();

            $table->unsignedBigInteger('item_id');
            $table->string('item_code', 50)->nullable();
            $table->string('item_name')->nullable();
            $table->text('item_description')->nullable();
            $table->text('specification')->nullable();

            $table->unsignedBigInteger('uom_id');
            $table->string('uom_code', 30)->nullable();
            $table->string('uom_name', 100)->nullable();

            $table->decimal('requested_qty', 18, 4)->default(0);
            $table->decimal('assigned_qty', 18, 4)->default(0);

            $table->date('required_date')->nullable();
            $table->string('delivery_location')->nullable();

            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->decimal('unit_price', 18, 2)->default(0);

            $table->string('quotation_number', 100)->nullable();
            $table->date('quotation_date')->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->date('delivery_date')->nullable();

            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);

            $table->unsignedBigInteger('tax_id')->nullable();
            $table->string('tax_name', 150)->nullable();
            $table->decimal('tax_percent', 8, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);

            $table->decimal('gross_amount', 18, 2)->default(0);
            $table->decimal('net_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);

            $table->boolean('is_selected_supplier')->default(false);
            $table->text('buyer_notes')->nullable();
            $table->text('remarks')->nullable();

            $table->string('status', 30)->default('Draft');
            $table->boolean('is_split_item')->default(false);
            $table->string('approval_status', 30)->default('Pending');

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });       
        
        Schema::create('assignment_direct_market_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_direct_market_id');
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('document_type')->default('SUPPLIER_QUOTATION');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('goods_receipt_id')->nullable();
            $table->unsignedBigInteger('purchase_order_item_id')->nullable();
            $table->unsignedBigInteger('assignment_direct_market_item_id')->nullable();
            $table->unsignedBigInteger('item_id');

            $table->decimal('received_qty', 18, 4)->default(0);
            $table->decimal('allocated_qty', 18, 4)->default(0);
            $table->decimal('draft_receive_qty', 18, 4)->default(0);

            $table->string('item_status', 30)->default('DRAFT');
            $table->boolean('qc_passed')->default(false);
            $table->unsignedBigInteger('qc_checked_by')->nullable();
            $table->timestamp('qc_checked_at')->nullable();

            $table->unsignedBigInteger('uom_id');
            $table->unsignedBigInteger('warehouse_id')->nullable();

            $table->decimal('accepted_qty', 18, 4)->default(0);
            $table->decimal('rejected_qty', 18, 4)->default(0);

            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                'assignment_direct_market_item_id',
                'idx_gri_adm_item'
            );
        });
    }

    public function test_split_items_creates_new_dm_and_adm_with_inherited_level_one_approval(): void
    {
        $sourceAssignment = $this->createSourceAssignment();

        $sourceItems = $sourceAssignment->items
            ->sortBy('id')
            ->values();

        $selectedItems = $sourceItems->take(2);
        $selectedIds = $selectedItems->pluck('id')->all();

        $newAssignment = $this->makeService()->splitItems(
            assignmentId: $sourceAssignment->id,
            itemIds: $selectedIds,
        );

        $sourceAssignment->refresh();
        $newAssignment->refresh();

        $this->assertNotSame(
            $sourceAssignment->id,
            $newAssignment->id
        );

        $this->assertNotSame(
            $sourceAssignment->direct_market_id,
            $newAssignment->direct_market_id
        );

        $this->assertSame(
            AssignmentDirectMarket::STATUS_DRAFT,
            $newAssignment->status
        );

        $this->assertSame(
            AssignmentDirectMarket::STATUS_DRAFT,
            $sourceAssignment->status
        );

        // Verify new DM header.
        $newDirectMarket = $newAssignment->directMarket;

        $this->assertNotNull($newDirectMarket);
        $this->assertSame(
            DirectMarket::STATUS_APPROVED,
            $newDirectMarket->status
        );

        // Verify selected ADM Item IDs are preserved and moved.
        foreach ($selectedItems as $sourceItem) {
            $movedItem = AssignmentDirectMarketItem::query()
                ->findOrFail($sourceItem->id);

            $this->assertSame(
                $newAssignment->id,
                $movedItem->assignment_direct_market_id
            );

            $this->assertSame(
                AssignmentDirectMarketItem::STATUS_DRAFT,
                $movedItem->status
            );

            $this->assertSame(
                AssignmentDirectMarketItem::APPROVAL_PENDING,
                $movedItem->approval_status
            );

            $this->assertNotSame(
                $sourceItem->direct_market_item_id,
                $movedItem->direct_market_item_id
            );

            $this->assertSame(
                $sourceItem->item_code,
                $movedItem->item_code
            );

            $this->assertSame(
                $sourceItem->quotation_number,
                $movedItem->quotation_number
            );

            $this->assertSame(
                $sourceItem->supplier_id,
                $movedItem->supplier_id
            );

            $this->assertEquals(
                $sourceItem->unit_price,
                $movedItem->unit_price
            );

            $this->assertEquals(
                $sourceItem->assigned_qty,
                $movedItem->assigned_qty
            );
        }

        // Verify selected source DM items are soft deleted.
        foreach ($selectedItems as $sourceItem) {
            $sourceDmItem = DirectMarketItem::withTrashed()
                ->findOrFail($sourceItem->direct_market_item_id);

            $this->assertNotNull(
                $sourceDmItem->deleted_at,
                'Selected source DM item must be soft deleted.'
            );

            $this->assertSame(
                self::ACTOR_ID,
                (int) $sourceDmItem->deleted_by
            );
        }

        // Verify unselected DM item remains active in source DM.
        $remainingAdmItem = $sourceItems->last();

        $remainingDmItem = DirectMarketItem::query()
            ->findOrFail($remainingAdmItem->direct_market_item_id);

        $this->assertSame(
            $sourceAssignment->direct_market_id,
            $remainingDmItem->direct_market_id
        );

        // Source DM must contain only one active item.
        $this->assertSame(
            1,
            DirectMarketItem::query()
                ->where('direct_market_id', $sourceAssignment->direct_market_id)
                ->count()
        );

        // New DM must contain exactly the two selected items.
        $this->assertSame(
            2,
            $newDirectMarket->items()->count()
        );        

        // One unselected item must remain in the source ADM.
        $remainingItem = $sourceItems->last();

        $this->assertSame(
            $sourceAssignment->id,
            $remainingItem->fresh()->assignment_direct_market_id
        );

        $this->assertSame(
            1,
            $sourceAssignment->fresh()->items()->count()
        );

        $this->assertSame(
            2,
            $newAssignment->fresh()->items()->count()
        );

        // Verify inherited DM Level 1 approval.
        $newApproval = ApprovalTransaction::query()
            ->where('document_type', TransactionNumbering::DOC_DIRECT_MARKET)
            ->where('document_id', $newDirectMarket->id)
            ->firstOrFail();

        $this->assertSame('APPROVED', $newApproval->status);
        $this->assertSame(1, (int) $newApproval->current_level);
        $this->assertNotNull($newApproval->completed_at);

        $this->assertSame(
            1,
            $newApproval->steps()->count()
        );

        $newApprovalStep = $newApproval->steps()->firstOrFail();

        $this->assertSame(1, (int) $newApprovalStep->approval_level);
        $this->assertSame('APPROVED', $newApprovalStep->status);

        // Split must not create an ADM approval transaction.
        $this->assertSame(
            0,
            ApprovalTransaction::query()
                ->where(
                    'document_type',
                    TransactionNumbering::DOC_ASSIGNMENT_DIRECT_MARKET
                )
                ->where('document_id', $newAssignment->id)
                ->count()
        );

        // Verify supporting document record is copied, not moved.
        $sourceDocument = $sourceAssignment->documents()->firstOrFail();
        $newDocument = $newAssignment->documents()->firstOrFail();

        $this->assertNotSame($sourceDocument->id, $newDocument->id);

        $this->assertSame(
            $sourceDocument->file_path,
            $newDocument->file_path
        );

        $this->assertSame(
            $sourceDocument->file_name,
            $newDocument->file_name
        );

        $this->assertSame(
            1,
            $sourceAssignment->documents()->count()
        );

        $this->assertSame(
            1,
            $newAssignment->documents()->count()
        );
    }

    public function test_split_rejects_items_referenced_by_receiving_records_including_soft_deleted_rows(): void
    {
        $sourceAssignment = $this->createSourceAssignment();

        $selectedItem = $sourceAssignment->items->first();

        DB::table('goods_receipt_items')->insert([
            'goods_receipt_id' => null,
            'purchase_order_item_id' => null,
            'assignment_direct_market_item_id' => $selectedItem->id,
            'item_id' => $selectedItem->item_id,
            'received_qty' => 0,
            'allocated_qty' => 0,
            'draft_receive_qty' => 0,
            'item_status' => 'DRAFT',
            'qc_passed' => false,
            'uom_id' => $selectedItem->uom_id,
            'warehouse_id' => null,
            'accepted_qty' => 0,
            'rejected_qty' => 0,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => now(),
        ]);

        try {
            $this->makeService()->splitItems(
                assignmentId: $sourceAssignment->id,
                itemIds: [$selectedItem->id],
            );

            $this->fail('Split should reject an item referenced by a Receiving Record.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertSame(
            $sourceAssignment->id,
            $selectedItem->fresh()->assignment_direct_market_id
        );

        $this->assertSame(
            1,
            AssignmentDirectMarket::query()->count()
        );

        $this->assertSame(
            1,
            DirectMarket::query()->count()
        );
    }

    public function test_split_rolls_back_all_changes_when_item_relinking_fails(): void
    {
        $sourceAssignment = $this->createSourceAssignment();

        $selectedItems = $sourceAssignment->items
            ->sortBy('id')
            ->take(2)
            ->values();

        $selectedIds = $selectedItems->pluck('id')->all();

        $dmCounterBefore = DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_DIRECT_MARKET)
            ->value('current_number');

        $admCounterBefore = DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_DIRECT_MARKET)
            ->value('current_number');

        DB::unprepared("
            CREATE TRIGGER fail_dm_split_item_relink
            BEFORE UPDATE ON assignment_direct_market_items
            WHEN NEW.assignment_direct_market_id != OLD.assignment_direct_market_id
            BEGIN
                SELECT RAISE(ABORT, 'forced split failure');
            END
        ");

        try {
            $this->makeService()->splitItems(
                assignmentId: $sourceAssignment->id,
                itemIds: $selectedIds,
            );

            $this->fail('Split should fail when item relinking is blocked.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString(
                'forced split failure',
                $exception->getMessage()
            );
        }

        // Original headers must remain the only headers.
        $this->assertSame(1, AssignmentDirectMarket::query()->count());
        $this->assertSame(1, DirectMarket::query()->count());

        // Only the original DM approval transaction may remain.
        $this->assertSame(
            1,
            ApprovalTransaction::query()->count()
        );

        // Selected items must remain linked to the original ADM.
        foreach ($selectedItems as $selectedItem) {
            $this->assertSame(
                $sourceAssignment->id,
                $selectedItem->fresh()->assignment_direct_market_id
            );
        }

        // Original supporting documents must remain unchanged.
        $this->assertSame(
            1,
            AssignmentDirectMarketDocument::query()->count()
        );

        // Numbering counters must be rolled back.
        $this->assertSame(
            $dmCounterBefore,
            DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_DIRECT_MARKET)
                ->value('current_number')
        );

        $this->assertSame(
            $admCounterBefore,
            DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_DIRECT_MARKET)
                ->value('current_number')
        );
    }

    private function createSourceAssignment(): AssignmentDirectMarket
    {
        $now = now();

        // Source Direct Market.
        $directMarket = DirectMarket::query()->create([
            'uuid' => (string) Str::uuid(),
            'dm_no' => 'BMS/009/DM/IT/11/26',

            'company_id' => self::COMPANY_ID,
            'branch_id' => self::BRANCH_ID,
            'currency_id' => 1,

            'material_type' => 'PRODUCT',
            'delivery_location' => 'Main Warehouse',
            'reference_no' => 'DM-SPLIT-TEST',
            'remarks' => 'Source DM for split test',

            'request_date' => today(),
            'required_date' => today()->addDays(14),
            'requester_id' => self::ACTOR_ID,

            'status' => DirectMarket::STATUS_APPROVED,
            'submitted_by' => self::ACTOR_ID,
            'created_by' => self::ACTOR_ID,
        ]);

        // Approval Master and its Level 1 definition.
        $approvalMasterId = DB::table('approval_masters')->insertGetId([
            'code' => 'DM-SPLIT-TEST',
            'name' => 'DM Split Test',
            'module' => 'DIRECT_MARKET',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $approvalMasterStepId = DB::table('approval_master_steps')
            ->insertGetId([
                'approval_master_id' => $approvalMasterId,
                'approval_level' => 1,
                'role_id' => 1,
                'is_required' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        // Source DM approval transaction.
        $sourceApproval = ApprovalTransaction::query()->create([
            'approval_master_id' => $approvalMasterId,
            'document_type' => TransactionNumbering::DOC_DIRECT_MARKET,
            'document_id' => $directMarket->id,
            'document_no' => $directMarket->dm_no,
            'current_level' => 1,
            'status' => 'APPROVED',
            'submitted_at' => $now->copy()->subHours(2),
            'completed_at' => $now->copy()->subHour(),
            'created_by' => self::ACTOR_ID,
            'updated_by' => self::ACTOR_ID,
        ]);

        ApprovalTransactionStep::query()->create([
            'approval_transaction_id' => $sourceApproval->id,
            'approval_master_step_id' => $approvalMasterStepId,
            'approval_level' => 1,
            'role_id' => 1,
            'role_code' => 'DM_APPROVER',
            'role_name' => 'DM Approver',
            'approved_by' => self::ACTOR_ID,
            'status' => 'APPROVED',
            'action' => 'APPROVED',
            'acted_at' => $now->copy()->subHour(),
            'remarks' => 'Source Level 1 approved',
        ]);

        // Source ADM header.
        $assignment = AssignmentDirectMarket::query()->create([
            'document_no' => 'BMS/009/ADM/IT/11/26',
            'document_date' => today(),
            'direct_market_id' => $directMarket->id,

            'company_id' => self::COMPANY_ID,
            'branch_id' => self::BRANCH_ID,

            'delivery_location' => 'Main Warehouse',
            'reference_no' => 'ADM-SPLIT-TEST',
            'request_date' => today(),
            'required_date' => today()->addDays(14),

            'requester_id' => self::ACTOR_ID,
            'assigned_by' => self::ACTOR_ID,
            'assigned_at' => $now,

            'status' => AssignmentDirectMarket::STATUS_DRAFT,
            'remarks' => 'Source ADM for split test',
            'created_by' => self::ACTOR_ID,
        ]);

        // Three source DM Items and their corresponding ADM Items.
        for ($index = 1; $index <= 3; $index++) {
            $dmItem = DirectMarketItem::query()->create([
                'uuid' => (string) Str::uuid(),
                'direct_market_id' => $directMarket->id,
                'item_id' => $index,
                'uom_id' => 1,
                'qty' => 10 * $index,
                'unit_price' => 100 * $index,
                'required_date' => today()->addDays(14),
                'delivery_location' => 'Main Warehouse',
                'remarks' => "Source DM Item {$index}",
                'status' => DirectMarketItem::STATUS_APPROVED,
                'created_by' => self::ACTOR_ID,
            ]);

            AssignmentDirectMarketItem::query()->create([
                'assignment_direct_market_id' => $assignment->id,
                'direct_market_item_id' => $dmItem->id,

                'item_id' => $index,
                'item_code' => "ITEM-00{$index}",
                'item_name' => "Test Item {$index}",
                'item_description' => "Description {$index}",
                'specification' => "Specification {$index}",

                'uom_id' => 1,
                'uom_code' => 'PCS',
                'uom_name' => 'Pieces',

                'requested_qty' => 10 * $index,
                'assigned_qty' => 8 * $index,

                'required_date' => today()->addDays(14),
                'delivery_location' => 'Main Warehouse',

                'supplier_id' => 1,
                'unit_price' => 125.50 * $index,

                'quotation_number' => "QUO-00{$index}",
                'quotation_date' => today(),
                'lead_time_days' => 7,
                'delivery_date' => today()->addDays(7),

                'discount_percent' => 5,
                'discount_amount' => 10 * $index,

                'tax_id' => 1,
                'tax_name' => 'VAT',
                'tax_percent' => 11,
                'tax_amount' => 15 * $index,

                'gross_amount' => 1000 * $index,
                'net_amount' => 990 * $index,
                'line_total' => 1100 * $index,
                'grand_total' => 1100 * $index,

                'is_selected_supplier' => true,
                'buyer_notes' => "Buyer note {$index}",
                'remarks' => "Commercial snapshot {$index}",

                'status' => AssignmentDirectMarketItem::STATUS_DRAFT,
                'approval_status' => AssignmentDirectMarketItem::APPROVAL_PENDING,
                'created_by' => self::ACTOR_ID,
            ]);
        }

        // Source supporting documents.
        AssignmentDirectMarketDocument::query()->create([
            'assignment_direct_market_id' => $assignment->id,
            'file_name' => 'quotation-test.pdf',
            'file_path' => 'assignment-direct-market/quotation-test.pdf',
            'file_size' => 102400,
            'document_type' => 'SUPPLIER_QUOTATION',
            'uploaded_by' => self::ACTOR_ID,
        ]);

        return $assignment->fresh(['items', 'directMarket', 'documents']);
    }
}    
