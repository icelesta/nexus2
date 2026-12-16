<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AssignmentMaterialRequisition;
use App\Models\AssignmentMaterialRequisitionItem;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\TransactionNumbering;
use App\Models\User;
use App\Services\Approval\ApprovalTransactionService;
use App\Services\Numbering\NumberingService;
use App\Services\Purchasing\AssignmentMaterialRequisitionItemService;
use App\Services\Purchasing\AssignmentMaterialRequisitionService;
use App\Services\Purchasing\PricingService;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

use App\Models\ApprovalMaster;
use App\Models\ApprovalMasterStep;
use App\Models\ApprovalTransaction;
use App\Models\ApprovalTransactionStep;
use App\Services\Notifications\NotificationService;
use App\Services\Purchasing\PurchaseRequisitionItemService;
use App\Services\Purchasing\PurchaseRequisitionService;

class AssignmentMaterialRequisitionSplitTest extends TestCase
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

    public function test_split_creates_new_mr_and_amr_and_preserves_selected_amr_item_ids(): void
    {
        $source = $this->createSourceAssignment();

        $sourceItems = AssignmentMaterialRequisitionItem::query()
            ->where(
                'assignment_material_requisition_id',
                $source->id
            )
            ->orderBy('id')
            ->get();

        $selectedItem = $sourceItems->first();

        $oldMrItemId = $selectedItem->purchase_requisition_item_id;

        $oldMrItem = PurchaseRequisitionItem::query()
            ->findOrFail($oldMrItemId);

        $originalPrNumber = $source->purchaseRequisition->pr_no;
        $originalAmrNumber = $source->document_no;

        $originalMrCounter = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
            ->value('current_number');

        $originalAmrCounter = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_MATERIAL)
            ->value('current_number');

        $result = $this->makeService()->splitItems(
            (int) $source->id,
            [(int) $selectedItem->id],
        );

        $result->refresh();
        $result->load(['items', 'purchaseRequisition']);

        // New AMR header and new MR header.
        $this->assertNotSame((int) $source->id, (int) $result->id);

        $this->assertNotSame(
            (int) $source->purchase_requisition_id,
            (int) $result->purchase_requisition_id
        );

        $this->assertNotSame(
            $originalPrNumber,
            $result->purchaseRequisition->pr_no
        );

        $this->assertNotSame(
            $originalAmrNumber,
            $result->document_no
        );

        // Split MR inherits the source MR Level 1 business approval.
        $this->assertSame(
            PurchaseRequisition::STATUS_APPROVED,
            $result->purchaseRequisition->status
        );

        $this->assertSame(
            AssignmentMaterialRequisition::STATUS_DRAFT,
            $result->status
        );

        // The selected AMR Item ID must remain unchanged.
        $movedItem = $result->items->first();

        $this->assertNotNull($movedItem);

        $this->assertSame(
            (int) $selectedItem->id,
            (int) $movedItem->id
        );

        $this->assertSame(
            (int) $result->id,
            (int) $movedItem->assignment_material_requisition_id
        );

        // AMR Item must now reference the newly created MR Item.
        $this->assertNotSame(
            (int) $oldMrItemId,
            (int) $movedItem->purchase_requisition_item_id
        );

        $newMrItem = PurchaseRequisitionItem::query()
            ->findOrFail($movedItem->purchase_requisition_item_id);

        $this->assertSame(
            (int) $result->purchase_requisition_id,
            (int) $newMrItem->purchase_requisition_id
        );

        $this->assertEquals(
            $oldMrItem->quantity,
            $newMrItem->quantity
        );

        $this->assertSame(
            PurchaseRequisition::STATUS_APPROVED,
            $newMrItem->status
        );

        // Snapshot and commercial data must remain unchanged.
        $this->assertEquals(
            $selectedItem->requested_qty,
            $movedItem->requested_qty
        );

        $this->assertEquals(
            $selectedItem->approved_qty,
            $movedItem->approved_qty
        );

        $this->assertEquals(
            $selectedItem->remaining_qty,
            $movedItem->remaining_qty
        );

        $this->assertEquals(
            $selectedItem->unit_price,
            $movedItem->unit_price
        );

        $this->assertEquals(
            $selectedItem->grand_total,
            $movedItem->grand_total
        );

        // Original MR Item must be soft-deleted with audit user.
        $deletedOldMrItem = PurchaseRequisitionItem::withTrashed()
            ->findOrFail($oldMrItemId);

        $this->assertNotNull($deletedOldMrItem->deleted_at);

        $this->assertSame(
            self::ACTOR_ID,
            (int) $deletedOldMrItem->deleted_by
        );

        // The source AMR retains its unselected items.
        $this->assertSame(
            2,
            AssignmentMaterialRequisitionItem::query()
                ->where(
                    'assignment_material_requisition_id',
                    $source->id
                )
                ->count()
        );

        $this->assertSame(
            1,
            AssignmentMaterialRequisitionItem::query()
                ->where(
                    'assignment_material_requisition_id',
                    $result->id
                )
                ->count()
        );

        // Both numbering counters must increase exactly once.
        $this->assertSame(
            $originalMrCounter + 1,
            (int) DB::table('transaction_numberings')
                ->where(
                    'document_type',
                    TransactionNumbering::DOC_PURCHASE_REQUISITION
                )
                ->value('current_number')
        );

        $this->assertSame(
            $originalAmrCounter + 1,
            (int) DB::table('transaction_numberings')
                ->where(
                    'document_type',
                    TransactionNumbering::DOC_ASSIGNMENT_MATERIAL
                )
                ->value('current_number')
        );
    }

    public function test_split_is_rejected_when_selected_item_is_referenced_by_purchase_order(): void
    {
        $source = $this->createSourceAssignment();

        $selectedItem = AssignmentMaterialRequisitionItem::query()
            ->where('assignment_material_requisition_id', $source->id)
            ->orderBy('id')
            ->firstOrFail();

        $mrCounterBefore = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
            ->value('current_number');

        $amrCounterBefore = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_MATERIAL)
            ->value('current_number');

        DB::table('purchase_order_items')->insert([
            'assignment_material_requisition_item_id' => $selectedItem->id,
        ]);

        try {
            $this->makeService()->splitItems(
                (int) $source->id,
                [(int) $selectedItem->id],
            );

            $this->fail('Expected Split to be rejected because the item is referenced by a Purchase Order.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertStringContainsString(
                'referenced by a Purchase Order',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            3,
            AssignmentMaterialRequisitionItem::query()
                ->where('assignment_material_requisition_id', $source->id)
                ->count()
        );

        $this->assertSame(
            1,
            PurchaseRequisition::query()->count()
        );

        $this->assertSame(
            $mrCounterBefore,
            (int) DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
                ->value('current_number')
        );

        $this->assertSame(
            $amrCounterBefore,
            (int) DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_MATERIAL)
                ->value('current_number')
        );
    }

    public function test_split_is_rejected_when_original_mr_item_has_another_active_amr_reference(): void
    {
        $source = $this->createSourceAssignment();

        $selectedItem = AssignmentMaterialRequisitionItem::query()
            ->where('assignment_material_requisition_id', $source->id)
            ->orderBy('id')
            ->firstOrFail();

        $mrCounterBefore = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
            ->value('current_number');

        DB::table('assignment_material_requisition_items')->insert([
            'assignment_material_requisition_id' => $source->id,
            'purchase_requisition_item_id' => $selectedItem->purchase_requisition_item_id,
            'item_id' => $selectedItem->item_id,
            'item_code' => 'DUPLICATE-REFERENCE',
            'item_name' => 'Duplicate Reference',
            'requested_qty' => 1,
            'approved_qty' => 1,
            'remaining_qty' => 1,
            'status' => AssignmentMaterialRequisitionItem::STATUS_DRAFT,
            'approval_status' => AssignmentMaterialRequisitionItem::APPROVAL_PENDING,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->makeService()->splitItems(
                (int) $source->id,
                [(int) $selectedItem->id],
            );

            $this->fail('Expected Split to be rejected because the original MR Item has another active AMR reference.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertStringContainsString(
                'referenced by another active AMR Item',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            4,
            AssignmentMaterialRequisitionItem::query()
                ->where('assignment_material_requisition_id', $source->id)
                ->count()
        );

        $this->assertSame(
            1,
            PurchaseRequisition::query()->count()
        );

        $this->assertSame(
            $mrCounterBefore,
            (int) DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
                ->value('current_number')
        );
    }

    public function test_split_rolls_back_both_numbering_counters_when_item_move_fails(): void
    {
        $source = $this->createSourceAssignment();

        $selectedItem = AssignmentMaterialRequisitionItem::query()
            ->where('assignment_material_requisition_id', $source->id)
            ->orderBy('id')
            ->firstOrFail();

        $oldMrItemId = (int) $selectedItem->purchase_requisition_item_id;

        $mrCounterBefore = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
            ->value('current_number');

        $amrCounterBefore = (int) DB::table('transaction_numberings')
            ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_MATERIAL)
            ->value('current_number');

        DB::statement("
            CREATE TRIGGER fail_split_item_move
            BEFORE UPDATE OF assignment_material_requisition_id
            ON assignment_material_requisition_items
            BEGIN
                SELECT RAISE(ABORT, 'Forced Split rollback test');
            END
        ");

        try {
            $this->makeService()->splitItems(
                (int) $source->id,
                [(int) $selectedItem->id],
            );

            $this->fail('Expected Split transaction to fail.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString(
                'Forced Split rollback test',
                $exception->getMessage()
            );
        }

        // Both numbering counters must roll back.
        $this->assertSame(
            $mrCounterBefore,
            (int) DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_PURCHASE_REQUISITION)
                ->value('current_number')
        );

        $this->assertSame(
            $amrCounterBefore,
            (int) DB::table('transaction_numberings')
                ->where('document_type', TransactionNumbering::DOC_ASSIGNMENT_MATERIAL)
                ->value('current_number')
        );

        // No new MR or AMR header may remain.
        $this->assertSame(1, PurchaseRequisition::query()->count());
        $this->assertSame(1, AssignmentMaterialRequisition::query()->count());

        // The selected AMR Item must remain in its original assignment.
        $this->assertDatabaseHas('assignment_material_requisition_items', [
            'id' => $selectedItem->id,
            'assignment_material_requisition_id' => $source->id,
            'purchase_requisition_item_id' => $oldMrItemId,
            'deleted_at' => null,
        ]);

        // The original MR Item must not have been soft-deleted.
        $this->assertNull(
            PurchaseRequisitionItem::query()
                ->findOrFail($oldMrItemId)
                ->deleted_at
        );
    }

    public function test_split_mr_inherits_level_one_approval_and_keeps_own_pending_transaction(): void
    {
        $source = $this->createSourceAssignment();

        $selectedItem = AssignmentMaterialRequisitionItem::query()
            ->where('assignment_material_requisition_id', $source->id)
            ->orderBy('id')
            ->firstOrFail();

        $sourceMrId = (int) $source->purchase_requisition_id;
        $sourceMrNumber = $source->purchaseRequisition->pr_no;

        $sourceTransaction = ApprovalTransaction::query()
            ->where('document_type', 'MATERIAL_REQUISITION')
            ->where('document_id', $sourceMrId)
            ->firstOrFail();

        $newAssignment = $this->makeService()->splitItems(
            (int) $source->id,
            [(int) $selectedItem->id],
        );

        $newMr = $newAssignment->purchaseRequisition;

        $this->assertNotSame($sourceMrId, (int) $newMr->id);
        $this->assertNotSame($sourceMrNumber, $newMr->pr_no);
        $this->assertSame(PurchaseRequisition::STATUS_APPROVED, $newMr->status);

        // The source MR remains Approved and keeps its original approval transaction.
        $this->assertSame(
            PurchaseRequisition::STATUS_APPROVED,
            PurchaseRequisition::query()->findOrFail($sourceMrId)->status
        );
        $this->assertDatabaseHas('approval_transactions', [
            'id' => $sourceTransaction->id,
            'document_type' => 'MATERIAL_REQUISITION',
            'document_id' => $sourceMrId,
            'status' => 'PENDING',
            'current_level' => 1,
        ]);

        // The split MR receives its own pending transaction with inherited approved Level 1.
        $transaction = ApprovalTransaction::query()
            ->where('document_type', 'MATERIAL_REQUISITION')
            ->where('document_id', $newMr->id)
            ->firstOrFail();

        $this->assertNotSame((int) $sourceTransaction->id, (int) $transaction->id);
        $this->assertSame($newMr->pr_no, $transaction->document_no);
        $this->assertSame(1, (int) $transaction->current_level);
        $this->assertSame('PENDING', $transaction->status);
        $this->assertNotNull($transaction->submitted_at);
        $this->assertNull($transaction->completed_at);

        $steps = ApprovalTransactionStep::query()
            ->where('approval_transaction_id', $transaction->id)
            ->get();

        $this->assertCount(1, $steps);
        $this->assertSame(1, (int) $steps->first()->approval_level);
        $this->assertSame('APPROVED', $steps->first()->status);
        $this->assertNotNull($steps->first()->acted_at);

        // Both AMR documents remain Draft after Split.
        $this->assertSame(
            AssignmentMaterialRequisition::STATUS_DRAFT,
            $source->fresh()->status
        );
        $this->assertSame(
            AssignmentMaterialRequisition::STATUS_DRAFT,
            $newAssignment->fresh()->status
        );
    }

    private function makeService(): AssignmentMaterialRequisitionService
    {
        return new AssignmentMaterialRequisitionService(
            new AssignmentMaterialRequisition(),
            Mockery::mock(AssignmentMaterialRequisitionItemService::class),
            Mockery::mock(PricingService::class),
            new NumberingService(),
            Mockery::mock(ApprovalTransactionService::class),
            app(DatabaseManager::class),
        );
    }

    private function createTestUser(): void
    {
        DB::table('users')->insert([
            'id' => self::ACTOR_ID,
            'name' => 'Split Test User',
            'email' => 'split-test@example.com',
            'password' => bcrypt('password'),
            'company_id' => self::COMPANY_ID,
            'is_active' => true,
        ]);

        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Update:AssignmentMaterialRequisition',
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
                'document_type' => TransactionNumbering::DOC_PURCHASE_REQUISITION,
                'document_name' => 'Purchase Requisition',
                'prefix' => 'MR',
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
                'document_type' => TransactionNumbering::DOC_ASSIGNMENT_MATERIAL,
                'document_name' => 'Assignment Material Requisition',
                'prefix' => 'AMR',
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

    private function createSourceAssignment(): AssignmentMaterialRequisition
    {
        $this->createApprovalMaster();

        $now = now();

        $purchaseRequisitionId = DB::table('purchase_requisitions')
            ->insertGetId([
                'uuid' => (string) Str::uuid(),
                'pr_no' => 'MR/SOURCE/001',
                'company_id' => self::COMPANY_ID,
                'branch_id' => self::BRANCH_ID,
                'currency_id' => 1,
                'exchange_rate' => 1,
                'request_date' => $now->toDateString(),
                'requester_id' => self::ACTOR_ID,
                'requirement_type' => 'MATERIAL',
                'material_type' => 'PRODUCT',
                'priority' => 'medium',
                'status' => PurchaseRequisition::STATUS_APPROVED,
                'created_by' => self::ACTOR_ID,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        $approvalMaster = ApprovalMaster::query()
            ->where('module', 'MATERIAL_REQUISITION')
            ->firstOrFail();

        $levelOneMasterStep = ApprovalMasterStep::query()
            ->where('approval_master_id', $approvalMaster->id)
            ->where('approval_level', 1)
            ->firstOrFail();

        $levelOneRole = DB::table('roles')->where('id', $levelOneMasterStep->role_id)->first();
        $levelOneApproverId = DB::table('model_has_roles')
            ->where('role_id', $levelOneMasterStep->role_id)
            ->where('model_type', User::class)
            ->value('model_id');

        $sourceApprovalTransactionId = DB::table('approval_transactions')->insertGetId([
            'approval_master_id' => $approvalMaster->id,
            'document_type' => 'MATERIAL_REQUISITION',
            'document_id' => $purchaseRequisitionId,
            'document_no' => 'MR/SOURCE/001',
            'current_level' => 1,
            'status' => 'PENDING',
            'submitted_at' => $now,
            'completed_at' => null,
            'created_by' => self::ACTOR_ID,
            'updated_by' => self::ACTOR_ID,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('approval_transaction_steps')->insert([
            'approval_transaction_id' => $sourceApprovalTransactionId,
            'approval_master_step_id' => $levelOneMasterStep->id,
            'approval_level' => 1,
            'role_id' => $levelOneMasterStep->role_id,
            'role_code' => $levelOneRole->role_code,
            'role_name' => $levelOneRole->name,
            'approved_by' => $levelOneApproverId,
            'status' => 'APPROVED',
            'action' => 'APPROVE',
            'acted_at' => $now,
            'remarks' => 'Inherited Level 1 approval for Split test fixture.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $assignmentId = DB::table('assignment_material_requisitions')
            ->insertGetId([
                'document_no' => 'AMR/SOURCE/001',
                'document_date' => $now->toDateString(),
                'purchase_requisition_id' => $purchaseRequisitionId,
                'pr_number' => 'MR/SOURCE/001',
                'company_id' => self::COMPANY_ID,
                'branch_id' => self::BRANCH_ID,
                'currency_id' => 1,
                'exchange_rate' => 1,
                'requester_id' => self::ACTOR_ID,
                'request_date' => $now->toDateString(),
                'priority' => 'medium',
                'assigned_by' => self::ACTOR_ID,
                'assigned_at' => $now,
                'status' => AssignmentMaterialRequisition::STATUS_DRAFT,
                'created_by' => self::ACTOR_ID,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        for ($index = 1; $index <= 3; $index++) {
            $mrItemId = DB::table('purchase_requisition_items')
                ->insertGetId([
                    'uuid' => (string) Str::uuid(),
                    'purchase_requisition_id' => $purchaseRequisitionId,
                    'requirement_type' => 'MATERIAL',
                    'item_id' => 100 + $index,
                    'uom_id' => 1,
                    'quantity' => 10 * $index,
                    'estimated_unit_price' => 100,
                    'status' => PurchaseRequisition::STATUS_APPROVED,
                    'created_by' => self::ACTOR_ID,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('assignment_material_requisition_items')
                ->insert([
                    'assignment_material_requisition_id' => $assignmentId,
                    'purchase_requisition_item_id' => $mrItemId,
                    'item_id' => 100 + $index,
                    'item_code' => 'ITEM-' . $index,
                    'item_name' => 'Test Item ' . $index,
                    'requested_qty' => 10 * $index,
                    'approved_qty' => 10 * $index,
                    'remaining_qty' => 10 * $index,
                    'assigned_qty' => 0,
                    'unit_price' => 100,
                    'gross_amount' => 1000 * $index,
                    'net_amount' => 1000 * $index,
                    'grand_total' => 1000 * $index,
                    'status' => AssignmentMaterialRequisitionItem::STATUS_DRAFT,
                    'approval_status' => AssignmentMaterialRequisitionItem::APPROVAL_PENDING,
                    'created_by' => self::ACTOR_ID,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
        }

        return AssignmentMaterialRequisition::query()
            ->findOrFail($assignmentId);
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
        });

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
            $table->string('role_code')->nullable(); // Tambahkan di sini
            $table->string('guard_name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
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
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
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
            $table->string('department_code')->nullable();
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

        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('pr_no')->unique();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('business_unit_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('allocation_journal_id')->nullable();
            $table->string('requirement_type')->default('MATERIAL');
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->string('delivery_location')->nullable();
            $table->string('reference_no')->nullable();
            $table->text('remarks')->nullable();
            $table->date('request_date');
            $table->string('material_type')->default('PRODUCT');
            $table->date('required_date')->nullable();
            $table->string('priority')->default('medium');
            $table->unsignedBigInteger('requester_id');
            $table->string('status')->default('Draft');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_requisition_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('purchase_requisition_id');
            $table->string('requirement_type')->default('MATERIAL');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('uom_id');
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('allocation_journal_id')->nullable();
            $table->unsignedBigInteger('expense_account_id')->nullable();
            $table->decimal('quantity', 18, 4);
            $table->decimal('estimated_unit_price', 18, 2)->default(0);
            $table->date('required_date')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status')->default('Draft');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('assignment_material_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('document_no')->nullable();
            $table->date('document_date')->nullable();
            $table->unsignedBigInteger('purchase_requisition_id');
            $table->unsignedBigInteger('direct_market_id')->nullable();
            $table->unsignedBigInteger('purchase_order_id')->nullable();
            $table->string('pr_number')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('business_unit_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('shipping_address_id')->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->unsignedBigInteger('requester_id')->nullable();
            $table->date('request_date')->nullable();
            $table->date('required_date')->nullable();
            $table->string('priority')->nullable();
            $table->string('reference_no')->nullable();
            $table->text('delivery_location')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->string('status')->default('Draft');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->text('remarks')->nullable();
            $table->text('payment_instruction')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('assignment_material_requisition_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_material_requisition_id');
            $table->unsignedBigInteger('purchase_requisition_item_id');
            $table->unsignedBigInteger('direct_market_item_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('item_code')->nullable();
            $table->string('item_name')->nullable();
            $table->text('item_description')->nullable();
            $table->text('specification')->nullable();
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->string('uom_code')->nullable();
            $table->string('uom_name')->nullable();
            $table->decimal('requested_qty', 18, 4)->default(0);
            $table->decimal('approved_qty', 18, 4)->default(0);
            $table->decimal('remaining_qty', 18, 4)->default(0);
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('warehouse_code')->nullable();
            $table->string('warehouse_name')->nullable();
            $table->date('required_date')->nullable();
            $table->string('delivery_location')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->decimal('assigned_qty', 18, 4)->default(0);
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->string('quotation_number')->nullable();
            $table->date('quotation_date')->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->date('delivery_date')->nullable();
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->string('tax_name')->nullable();
            $table->decimal('gross_amount', 18, 2)->default(0);
            $table->decimal('net_amount', 18, 2)->default(0);
            $table->decimal('tax_percent', 8, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->boolean('is_selected_supplier')->default(false);
            $table->text('buyer_notes')->nullable();
            $table->string('status')->default('Draft');
            $table->string('approval_status')->default('Pending');
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_material_requisition_item_id')->nullable();
        });
    }

    private function createApprovalMaster(): void
    {
        $masterId = DB::table('approval_masters')->insertGetId([
            'code' => 'TEST-MR-APPROVAL',
            'name' => 'Test Material Requisition Approval',
            'module' => 'MATERIAL_REQUISITION',
            'is_active' => true,
            'created_by' => self::ACTOR_ID,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([1, 2] as $level) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'Test Approver ' . $level,
                'role_code' => 'TEST_APPROVER_' . $level,
                'guard_name' => 'web',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $approverId = DB::table('users')->insertGetId([
                'name' => 'Approver ' . $level,
                'email' => 'approver' . $level . '@example.com',
                'password' => bcrypt('password'),
                'company_id' => self::COMPANY_ID,
                'is_active' => true,
            ]);

            DB::table('model_has_roles')->insert([
                'role_id' => $roleId,
                'model_type' => User::class,
                'model_id' => $approverId,
            ]);

            DB::table('approval_master_steps')->insert([
                'approval_master_id' => $masterId,
                'approval_level' => $level,
                'role_id' => $roleId,
                'is_required' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}