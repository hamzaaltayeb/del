<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DepartmentCatalog;
use App\Models\FacilityDepartment;
use App\Models\HealthFacility;
use App\Models\InventoryBatch;
use App\Models\LabSupplyCatalog;
use App\Models\Locality;
use App\Models\MedicineCatalog;
use App\Models\OxygenCylinder;
use App\Models\OxygenCylinderMovement;
use App\Models\StockLedgerEntry;
use App\Models\UserAccount;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Services\AuditLogger;
use App\Services\AuthSessionService;
use App\Services\OxygenCylinderService;
use App\Services\WarehouseTransferService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class Phase3RemediationTest extends TestCase
{
    use RefreshDatabase;

    private UserAccount $admin;

    private UserAccount $ministryUser;

    private string $adminToken;

    private string $ministryToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = UserAccount::create([
            'full_name' => 'Remediation Admin',
            'email' => 'remediation.admin@health.gov.sd',
            'password_hash' => password_hash('AdminPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);

        $this->ministryUser = UserAccount::create([
            'full_name' => 'Remediation Ministry',
            'email' => 'remediation.ministry@health.gov.sd',
            'password_hash' => password_hash('MinistryPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_MINISTRY_USER,
            'is_active' => true,
        ]);

        $sessions = app(AuthSessionService::class);
        $req = Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $this->adminToken = $sessions->attemptLogin($this->admin->email, 'AdminPass#2026!', $req)['access_token'];
        $this->ministryToken = $sessions->attemptLogin($this->ministryUser->email, 'MinistryPass#2026!', $req)['access_token'];
    }

    public function test_transfer_confirm_receipt_rejects_duplicates_omissions_foreign_items_and_over_receipt(): void
    {
        [$srcWh, $dstWh, , $med] = $this->createTwoWarehouses();
        $labSupply = LabSupplyCatalog::firstOrFail();

        $batch1Id = $this->receiveMed($srcWh->id, $med->id, 'REM-M1', 50);
        $batch2Id = $this->receiveLab($srcWh->id, $labSupply->id, 'REM-L1', 40);

        $transfer = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouse-transfers', [
                'source_warehouse_id' => $srcWh->id,
                'destination_warehouse_id' => $dstWh->id,
                'notes' => 'Multi-item dispatch',
                'items' => [
                    ['source_batch_id' => $batch1Id, 'quantity' => 20],
                    ['source_batch_id' => $batch2Id, 'quantity' => 15],
                ],
            ])
            ->assertStatus(201)
            ->json('data');

        $item1Id = $transfer['items'][0]['id'];
        $item2Id = $transfer['items'][1]['id'];

        // Create a second transfer to obtain a foreign transfer_item_id
        $transferB = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouse-transfers', [
                'source_warehouse_id' => $srcWh->id,
                'destination_warehouse_id' => $dstWh->id,
                'items' => [
                    ['source_batch_id' => $batch1Id, 'quantity' => 5],
                ],
            ])
            ->assertStatus(201)
            ->json('data');
        $foreignItemId = $transferB['items'][0]['id'];

        // 1. Duplicate transfer_item_id must be rejected cleanly with zero partial writes
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                ],
            ])
            ->assertStatus(422);

        $this->assertSame(WarehouseTransfer::STATUS_DISPATCHED, WarehouseTransfer::findOrFail($transfer['id'])->status);
        $this->assertSame(0, InventoryBatch::where('warehouse_id', $dstWh->id)->count());

        // 2. Omitting item2 must be rejected cleanly with zero partial writes
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                ],
            ])
            ->assertStatus(422);

        $this->assertSame(WarehouseTransfer::STATUS_DISPATCHED, WarehouseTransfer::findOrFail($transfer['id'])->status);
        $this->assertSame(0, InventoryBatch::where('warehouse_id', $dstWh->id)->count());

        // 3. Submitting foreign transfer_item_id belonging to transferB must be rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => $foreignItemId, 'quantity_received' => 5],
                ],
            ])
            ->assertStatus(422);

        $this->assertSame(0, InventoryBatch::where('warehouse_id', $dstWh->id)->count());

        // 4. Unknown item ID rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => 999999, 'quantity_received' => 15],
                ],
            ])
            ->assertStatus(422);

        // 5. Over-receipt (quantity_received > quantity_dispatched) rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 21],
                    ['transfer_item_id' => $item2Id, 'quantity_received' => 15],
                ],
            ])
            ->assertStatus(422);

        // 6. Mismatched explicit discrepancy_quantity rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => $item2Id, 'quantity_received' => 12, 'discrepancy_quantity' => 1, 'discrepancy_reason' => 'Wrong delta'],
                ],
            ])
            ->assertStatus(422);

        // 7. Partial receipt on item2 WITHOUT discrepancy_reason must reject AND roll back item1 too
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => $item2Id, 'quantity_received' => 12],
                ],
            ])
            ->assertStatus(422);

        $this->assertSame(WarehouseTransfer::STATUS_DISPATCHED, WarehouseTransfer::findOrFail($transfer['id'])->status);
        $this->assertSame(0, InventoryBatch::where('warehouse_id', $dstWh->id)->count());

        // 8. Inactive destination warehouse rejected
        $dstWh->update(['is_active' => false]);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => $item2Id, 'quantity_received' => 15],
                ],
            ])
            ->assertStatus(422);
        $dstWh->update(['is_active' => true]);

        // 9. Valid partial receipt WITH discrepancy_reason commits atomically
        $confirmed = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'discrepancy_notes' => '3 reagent vials broken in transit',
                'items' => [
                    ['transfer_item_id' => $item1Id, 'quantity_received' => 20],
                    ['transfer_item_id' => $item2Id, 'quantity_received' => 12, 'discrepancy_reason' => 'Breakage in cooler'],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', WarehouseTransfer::STATUS_PARTIALLY_RECEIVED)
            ->json('data');

        $this->assertEquals(20.0, (float) $confirmed['items'][0]['quantity_received']);
        $this->assertEquals(0.0, (float) $confirmed['items'][0]['discrepancy_quantity']);
        $this->assertEquals(12.0, (float) $confirmed['items'][1]['quantity_received']);
        $this->assertEquals(3.0, (float) $confirmed['items'][1]['discrepancy_quantity']);
        $this->assertSame(2, InventoryBatch::where('warehouse_id', $dstWh->id)->count());

        // 10. Multi-item full receipt on a fresh transfer reaches RECEIVED
        $transferFull = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouse-transfers', [
                'source_warehouse_id' => $srcWh->id,
                'destination_warehouse_id' => $dstWh->id,
                'items' => [
                    ['source_batch_id' => $batch1Id, 'quantity' => 5],
                    ['source_batch_id' => $batch2Id, 'quantity' => 5],
                ],
            ])
            ->assertStatus(201)
            ->json('data');

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transferFull['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $transferFull['items'][0]['id'], 'quantity_received' => 5],
                    ['transfer_item_id' => $transferFull['items'][1]['id'], 'quantity_received' => 5],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', WarehouseTransfer::STATUS_RECEIVED);
    }

    public function test_transfer_cancel_restores_stock_for_dispatched_only(): void
    {
        [$srcWh, $dstWh, , $med] = $this->createTwoWarehouses();
        $labSupply = LabSupplyCatalog::firstOrFail();

        $batch1Id = $this->receiveMed($srcWh->id, $med->id, 'CANC-M1', 100);
        $batch2Id = $this->receiveLab($srcWh->id, $labSupply->id, 'CANC-L1', 50);

        $transfer = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouse-transfers', [
                'source_warehouse_id' => $srcWh->id,
                'destination_warehouse_id' => $dstWh->id,
                'notes' => 'Transfer to be cancelled',
                'items' => [
                    ['source_batch_id' => $batch1Id, 'quantity' => 30],
                    ['source_batch_id' => $batch2Id, 'quantity' => 10],
                ],
            ])
            ->assertStatus(201)
            ->json('data');

        $this->assertEquals(70.0, (float) InventoryBatch::findOrFail($batch1Id)->quantity_remaining);
        $this->assertEquals(40.0, (float) InventoryBatch::findOrFail($batch2Id)->quantity_remaining);

        // Missing reason rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/cancel", [])
            ->assertStatus(422);

        // Valid cancellation restores source batches and writes ADJUSTMENT entries
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/cancel", [
                'reason' => 'Vehicle breakdown before departure',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', WarehouseTransfer::STATUS_CANCELLED);

        $this->assertEquals(100.0, (float) InventoryBatch::findOrFail($batch1Id)->quantity_remaining);
        $this->assertEquals(50.0, (float) InventoryBatch::findOrFail($batch2Id)->quantity_remaining);
        $this->assertSame(0, InventoryBatch::where('warehouse_id', $dstWh->id)->count());

        $this->assertSame(
            2,
            StockLedgerEntry::where('transfer_id', $transfer['id'])
                ->where('movement_type', StockLedgerEntry::TYPE_ADJUSTMENT)
                ->count()
        );

        // Reconciliation remains exact
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->getJson("/api/v1/warehouses/{$srcWh->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.stock_reconciliation.is_consistent', true);

        // Duplicate cancel rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/cancel", [
                'reason' => 'Second cancel attempt',
            ])
            ->assertStatus(422);

        // Cancelled transfer cannot be confirmed for receipt
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $transfer['items'][0]['id'], 'quantity_received' => 30],
                    ['transfer_item_id' => $transfer['items'][1]['id'], 'quantity_received' => 10],
                ],
            ])
            ->assertStatus(422);

        // Received & Partially-received transfers cannot be cancelled
        $transfer2 = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouse-transfers', [
                'source_warehouse_id' => $srcWh->id,
                'destination_warehouse_id' => $dstWh->id,
                'items' => [['source_batch_id' => $batch1Id, 'quantity' => 10]],
            ])
            ->assertStatus(201)
            ->json('data');

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer2['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $transfer2['items'][0]['id'], 'quantity_received' => 10],
                ],
            ])
            ->assertStatus(200);

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer2['id']}/cancel", [
                'reason' => 'Post-receipt cancel attempt',
            ])
            ->assertStatus(422);

        $this->assertNotNull(AuditLog::where('event_type', 'TRANSFER_CANCELLED')->first());
    }

    public function test_oxygen_return_restriction_and_cross_facility_transfer_integrity(): void
    {
        $facA = $this->createFacility('KOSTI', 'OXY-REM-A');
        $facB = $this->createFacility('RABAK', 'OXY-REM-B');

        $oxyCat = DepartmentCatalog::where('code', 'OXYGEN')->firstOrFail();
        $deptA = FacilityDepartment::create([
            'facility_id' => $facA->id,
            'department_catalog_id' => $oxyCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);
        $deptB = FacilityDepartment::create([
            'facility_id' => $facB->id,
            'department_catalog_id' => $oxyCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);

        $whA = Warehouse::create([
            'code' => 'WH-OXY-A',
            'name_ar' => 'مخزن أكسجين أ',
            'warehouse_type' => Warehouse::TYPE_OXYGEN,
            'facility_id' => $facA->id,
            'is_active' => true,
        ]);
        $whB = Warehouse::create([
            'code' => 'WH-OXY-B',
            'name_ar' => 'مخزن أكسجين ب',
            'warehouse_type' => Warehouse::TYPE_OXYGEN,
            'facility_id' => $facB->id,
            'is_active' => true,
        ]);

        $cyl = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/oxygen-cylinders', [
                'facility_id' => $facA->id,
                'warehouse_id' => $whA->id,
                'facility_department_id' => $deptA->id,
                'serial_number' => 'OXY-REM-101',
                'capacity_liters' => 40,
                'status' => 'FULL',
                'current_location_note' => 'Facility A Oxygen Bay',
            ])
            ->assertStatus(201)
            ->json('data');

        // Dispatch -> IN_USE
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'DISPATCH',
                'reason' => 'Ward deployment',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', OxygenCylinder::STATUS_IN_USE);

        // Forbidden RETURN target statuses rejected at HTTP AND Service layer (no bypass)
        foreach (['WITHDRAWN', 'IN_USE', 'MAINTENANCE'] as $forbidden) {
            $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
                ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                    'movement_type' => 'RETURN',
                    'to_status' => $forbidden,
                    'reason' => 'Invalid transition test',
                ])
                ->assertStatus(422);

            $serviceThrew = false;
            try {
                app(OxygenCylinderService::class)->transition(
                    OxygenCylinder::findOrFail($cyl['id']),
                    ['movement_type' => 'RETURN', 'to_status' => $forbidden, 'reason' => 'Direct service test'],
                    $this->admin
                );
            } catch (ValidationException) {
                $serviceThrew = true;
            }
            $this->assertTrue($serviceThrew, "Service failed to block RETURN to {$forbidden}");
        }

        $this->assertSame(OxygenCylinder::STATUS_IN_USE, OxygenCylinder::findOrFail($cyl['id'])->status);

        // RETURN as DAMAGED without reason -> 422; WITH reason -> 200
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'RETURN',
                'to_status' => 'DAMAGED',
            ])
            ->assertStatus(422);

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'RETURN',
                'to_status' => 'DAMAGED',
                'reason' => 'Regulator valve cracked',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', OxygenCylinder::STATUS_DAMAGED);

        // Repair & confirm RETURN -> FULL is also permitted cleanly
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", ['movement_type' => 'MAINTENANCE_START', 'reason' => 'Repair'])
            ->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", ['movement_type' => 'MAINTENANCE_COMPLETE', 'reason' => 'Done'])
            ->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", ['movement_type' => 'FILL', 'reason' => 'Refill'])
            ->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", ['movement_type' => 'DISPATCH', 'to_department_id' => $deptA->id, 'reason' => 'Standby'])
            ->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'RETURN',
                'to_status' => 'FULL',
                'reason' => 'Returned unused still full',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', OxygenCylinder::STATUS_FULL);

        // Re-assign warehouse A and dept A on cylinder before testing cross-facility TRANSFER
        OxygenCylinder::whereKey($cyl['id'])->update([
            'warehouse_id' => $whA->id,
            'facility_department_id' => $deptA->id,
            'current_location_note' => 'Facility A Store',
        ]);

        // Non-TRANSFER movement cannot change facility
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'DISPATCH',
                'to_facility_id' => $facB->id,
            ])
            ->assertStatus(422);

        // Cross-facility TRANSFER passing old/wrong facility's dept or warehouse rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'TRANSFER',
                'to_facility_id' => $facB->id,
                'to_department_id' => $deptA->id,
            ])
            ->assertStatus(422);

        // Cross-facility TRANSFER omitting dept/warehouse succeeds & clears old facA links
        $transferred = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'TRANSFER',
                'to_facility_id' => $facB->id,
                'reason' => 'Emergency redistribution to Facility B',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.facility_id', $facB->id)
            ->assertJsonPath('data.facility_department_id', null)
            ->assertJsonPath('data.warehouse_id', null)
            ->assertJsonPath('data.current_location_note', null)
            ->json('data');

        $this->assertSame($facB->id, $transferred['facility_id']);

        // Transfer back from B to A WITH valid target dept & warehouse assigns cleanly
        $returned = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl['id']}/transition", [
                'movement_type' => 'TRANSFER',
                'to_facility_id' => $facA->id,
                'to_department_id' => $deptA->id,
                'warehouse_id' => $whA->id,
                'current_location_note' => 'Back to Facility A',
                'reason' => 'Returned with destination links',
            ])
            ->assertStatus(200)
            ->json('data');

        $this->assertSame($facA->id, $returned['facility_id']);
        $this->assertSame($deptA->id, $returned['facility_department_id']);
        $this->assertSame($whA->id, $returned['warehouse_id']);

        $lastMovement = OxygenCylinderMovement::where('oxygen_cylinder_id', $cyl['id'])->orderByDesc('id')->firstOrFail();
        $this->assertSame($facB->id, $lastMovement->from_facility_id);
        $this->assertSame($facA->id, $lastMovement->to_facility_id);
        $this->assertSame($deptA->id, $lastMovement->to_department_id);
    }

    public function test_inventory_return_quantity_is_capped_by_net_unreturned_issued_history(): void
    {
        [$wh, , $dept, $med] = $this->createTwoWarehouses();
        $batchId = $this->receiveMed($wh->id, $med->id, 'RET-CAP-1', 50);

        // Cannot RETURN before any ISSUE exists (eligible = 0)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/inventory/batches/{$batchId}/movement", [
                'movement_type' => 'RETURN',
                'quantity' => 5,
                'reason' => 'Phantom return',
            ])
            ->assertStatus(422);

        // Issue 20 units via FEFO (remaining = 30, eligible to return = 20)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $wh->id,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'quantity' => 20,
                'destination_facility_id' => $wh->facility_id,
                'destination_department_id' => $dept->id,
                'reason' => 'Ward supply',
            ])
            ->assertStatus(200);

        // Return 12 units -> allowed (remaining = 42, eligible left = 8)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/inventory/batches/{$batchId}/movement", [
                'movement_type' => 'RETURN',
                'quantity' => 12,
                'reason' => 'Partial unused return',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.balance_after', '42.000');

        // Attempt second return of 10 -> rejected (exceeds 8 remaining eligible)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/inventory/batches/{$batchId}/movement", [
                'movement_type' => 'RETURN',
                'quantity' => 10,
                'reason' => 'Inflated repeated return attempt',
            ])
            ->assertStatus(422);

        $this->assertEquals(42.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);

        // Return exact remaining 8 -> allowed (remaining = 50, eligible left = 0)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/inventory/batches/{$batchId}/movement", [
                'movement_type' => 'RETURN',
                'quantity' => 8,
                'reason' => 'Final unused balance return',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.balance_after', '50.000');

        // Any further return rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/inventory/batches/{$batchId}/movement", [
                'movement_type' => 'RETURN',
                'quantity' => 1,
                'reason' => 'Excess return attempt',
            ])
            ->assertStatus(422);

        $ledgerSum = (float) StockLedgerEntry::where('batch_id', $batchId)->sum('quantity_delta');
        $this->assertEquals(50.0, $ledgerSum);
    }

    public function test_inventory_alerts_counts_are_accurate_beyond_50_item_limit(): void
    {
        [$wh, , , $med] = $this->createTwoWarehouses();
        $expiredDate = Carbon::today()->subDays(5)->toDateString();

        for ($i = 1; $i <= 52; $i++) {
            InventoryBatch::create([
                'warehouse_id' => $wh->id,
                'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
                'medicine_catalog_id' => $med->id,
                'batch_number' => sprintf('EXP-MANY-%03d', $i),
                'unit_of_measure' => 'BOX',
                'quantity_received' => 10,
                'quantity_remaining' => 5,
                'low_stock_threshold' => 10,
                'expiry_date' => $expiredDate,
                'received_by_user_id' => $this->admin->id,
            ]);
        }

        $alerts = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->getJson("/api/v1/inventory/alerts?warehouse_id={$wh->id}&days=90")
            ->assertStatus(200)
            ->json('data');

        $this->assertSame(52, $alerts['counts']['expired']);
        $this->assertSame(52, $alerts['counts']['low_stock']);
        $this->assertCount(50, $alerts['expired']);
        $this->assertCount(50, $alerts['low_stock']);
    }

    public function test_cross_facility_fefo_requires_explicit_emergency_flag_admin_and_reason(): void
    {
        [$whA, $whB, , $med] = $this->createTwoWarehouses();
        $batchId = $this->receiveMed($whA->id, $med->id, 'CROSS-FEF-1', 30);

        // Regular cross-facility direct FEFO without emergency flag -> 422
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $whA->id,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'quantity' => 5,
                'destination_facility_id' => $whB->facility_id,
                'reason' => 'Unflagged cross-facility attempt',
            ])
            ->assertStatus(422);

        // MINISTRY_USER cannot bypass via emergency flag -> 403
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $whA->id,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'quantity' => 5,
                'destination_facility_id' => $whB->facility_id,
                'allow_cross_facility_emergency' => true,
                'reason' => 'Ministry emergency attempt',
            ])
            ->assertStatus(403);

        // SYSTEM_ADMIN emergency flag without reason -> 422
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $whA->id,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'quantity' => 5,
                'destination_facility_id' => $whB->facility_id,
                'allow_cross_facility_emergency' => true,
            ])
            ->assertStatus(422);

        $this->assertEquals(30.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);

        // SYSTEM_ADMIN emergency flag WITH reason -> 200
        $res = $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $whA->id,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'quantity' => 5,
                'destination_facility_id' => $whB->facility_id,
                'allow_cross_facility_emergency' => true,
                'reason' => 'Flood emergency relief dispatch',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_cross_facility_emergency', true)
            ->json('data');

        $this->assertStringStartsWith('EMRG-', $res['reference_code']);
        $this->assertEquals(25.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);
    }

    public function test_audit_transaction_consistency_and_service_level_guards(): void
    {
        [$whA, $whB, $deptA, $med] = $this->createTwoWarehouses();
        $batchId = $this->receiveMed($whA->id, $med->id, 'AUD-TX-1', 40);

        // Service-level duplicate source_batch_id rejection on WarehouseTransferService::dispatch()
        $dupDispatchedRejected = false;
        try {
            app(WarehouseTransferService::class)->dispatch([
                'source_warehouse_id' => $whA->id,
                'destination_warehouse_id' => $whB->id,
                'items' => [
                    ['source_batch_id' => $batchId, 'quantity' => 5],
                    ['source_batch_id' => $batchId, 'quantity' => 5],
                ],
            ], $this->ministryUser);
        } catch (ValidationException) {
            $dupDispatchedRejected = true;
        }
        $this->assertTrue($dupDispatchedRejected);
        $this->assertEquals(40.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);

        // Register oxygen cylinder for atomic audit rollback check
        $cyl = app(OxygenCylinderService::class)->register([
            'facility_id' => $whA->facility_id,
            'serial_number' => 'OXY-AUD-TX-1',
            'capacity_liters' => 40,
            'status' => OxygenCylinder::STATUS_FULL,
        ], $this->admin);

        // Service-level invalid to_status rejection on ADJUSTMENT
        $invalidAdjStatusRejected = false;
        try {
            app(OxygenCylinderService::class)->transition($cyl, [
                'movement_type' => OxygenCylinderMovement::TYPE_ADJUSTMENT,
                'to_status' => 'NONEXISTENT_STATUS',
                'reason' => 'Invalid status test',
            ], $this->admin);
        } catch (ValidationException) {
            $invalidAdjStatusRejected = true;
        }
        $this->assertTrue($invalidAdjStatusRejected);

        // Force AuditLogger::log to throw during controller mutations; domain state + ledger MUST roll back atomically
        $failingAuditLogger = new class extends AuditLogger
        {
            public function log(
                string $eventType,
                ?int $actorUserId = null,
                ?string $targetType = null,
                ?string $targetId = null,
                array $metadata = [],
                ?Request $request = null
            ): AuditLog {
                throw new RuntimeException('Simulated audit failure');
            }
        };
        $this->app->instance(AuditLogger::class, $failingAuditLogger);

        $beforeLedgerCount = StockLedgerEntry::where('batch_id', $batchId)->count();
        $beforeCylMoves = OxygenCylinderMovement::where('oxygen_cylinder_id', $cyl->id)->count();

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $whA->id,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'quantity' => 10,
                'destination_facility_id' => $whA->facility_id,
                'destination_department_id' => $deptA->id,
                'reason' => 'Should roll back when audit fails',
            ])
            ->assertStatus(500);

        $this->assertEquals(40.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);
        $this->assertSame($beforeLedgerCount, StockLedgerEntry::where('batch_id', $batchId)->count());

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cyl->id}/transition", [
                'movement_type' => 'DISPATCH',
                'reason' => 'Should roll back when audit fails',
            ])
            ->assertStatus(500);

        $this->assertSame(OxygenCylinder::STATUS_FULL, OxygenCylinder::findOrFail($cyl->id)->status);
        $this->assertSame($beforeCylMoves, OxygenCylinderMovement::where('oxygen_cylinder_id', $cyl->id)->count());

        // Transfer confirmReceipt must also roll back if audit logging throws
        $this->app->forgetInstance(AuditLogger::class);
        $transfer = app(WarehouseTransferService::class)->dispatch([
            'source_warehouse_id' => $whA->id,
            'destination_warehouse_id' => $whB->id,
            'items' => [['source_batch_id' => $batchId, 'quantity' => 5]],
        ], $this->ministryUser);
        $trfItemId = $transfer->items->firstOrFail()->id;

        $this->app->instance(AuditLogger::class, $failingAuditLogger);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer->id}/confirm-receipt", [
                'items' => [['transfer_item_id' => $trfItemId, 'quantity_received' => 5]],
            ])
            ->assertStatus(500);

        $this->assertSame(WarehouseTransfer::STATUS_DISPATCHED, WarehouseTransfer::findOrFail($transfer->id)->status);
        $this->assertSame(0, InventoryBatch::where('warehouse_id', $whB->id)->count());
        $this->app->forgetInstance(AuditLogger::class);
    }

    /**
     * @return array{0: Warehouse, 1: Warehouse, 2: FacilityDepartment, 3: MedicineCatalog}
     */
    private function createTwoWarehouses(): array
    {
        $facA = $this->createFacility('KOSTI', 'REM-A');
        $facB = $this->createFacility('RABAK', 'REM-B');
        $pharmCat = DepartmentCatalog::where('code', 'PHARMACY')->firstOrFail();

        $deptA = FacilityDepartment::create([
            'facility_id' => $facA->id,
            'department_catalog_id' => $pharmCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);

        $whA = Warehouse::create([
            'code' => 'WH-REM-A',
            'name_ar' => 'مستودع أ',
            'name_en' => 'Warehouse A',
            'warehouse_type' => Warehouse::TYPE_FACILITY,
            'facility_id' => $facA->id,
            'is_active' => true,
        ]);

        $whB = Warehouse::create([
            'code' => 'WH-REM-B',
            'name_ar' => 'مستودع ب',
            'name_en' => 'Warehouse B',
            'warehouse_type' => Warehouse::TYPE_FACILITY,
            'facility_id' => $facB->id,
            'is_active' => true,
        ]);

        $med = MedicineCatalog::firstOrFail();

        return [$whA, $whB, $deptA, $med];
    }

    private function receiveMed(int $whId, int $medId, string $batchNo, float $qty): int
    {
        return (int) $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $whId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medId,
                'batch_number' => $batchNo,
                'unit_of_measure' => 'BOX',
                'quantity_received' => $qty,
                'expiry_date' => Carbon::today()->addMonths(8)->toDateString(),
            ])
            ->assertStatus(201)
            ->json('data.id');
    }

    private function receiveLab(int $whId, int $supId, string $batchNo, float $qty): int
    {
        return (int) $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $whId,
                'item_type' => 'LAB_SUPPLY',
                'lab_supply_catalog_id' => $supId,
                'batch_number' => $batchNo,
                'unit_of_measure' => 'KIT',
                'quantity_received' => $qty,
                'expiry_date' => Carbon::today()->addMonths(6)->toDateString(),
            ])
            ->assertStatus(201)
            ->json('data.id');
    }

    private function createFacility(string $localityCode, string $code): HealthFacility
    {
        $locality = Locality::where('code', $localityCode)->firstOrFail();

        return HealthFacility::create([
            'code' => $code,
            'name_ar' => 'مرفق '.$code,
            'name_en' => 'Facility '.$code,
            'facility_type' => 'GENERAL_HOSPITAL',
            'ownership_type' => 'GOVERNMENT',
            'locality_id' => $locality->id,
            'operational_status' => 'ACTIVE',
            'is_emergency_24_7' => true,
            'total_beds' => 30,
            'icu_beds' => 4,
            'publication_status' => HealthFacility::PUBLICATION_DRAFT,
            'created_by_user_id' => $this->admin->id,
        ]);
    }
}
