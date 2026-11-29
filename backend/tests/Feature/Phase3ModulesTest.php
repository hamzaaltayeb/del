<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DepartmentCatalog;
use App\Models\DiagnosticTestCatalog;
use App\Models\FacilityDepartment;
use App\Models\FacilityEquipment;
use App\Models\HealthFacility;
use App\Models\InventoryBatch;
use App\Models\LabSupplyCatalog;
use App\Models\Locality;
use App\Models\MedicineCatalog;
use App\Models\OxygenCylinder;
use App\Models\OxygenCylinderMovement;
use App\Models\StockLedgerEntry;
use App\Models\UserAccount;
use App\Services\AuthSessionService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class Phase3ModulesTest extends TestCase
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
            'full_name' => 'Phase 3 Admin',
            'email' => 'phase3.admin@health.gov.sd',
            'password_hash' => password_hash('AdminPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);

        $this->ministryUser = UserAccount::create([
            'full_name' => 'Phase 3 Ministry',
            'email' => 'phase3.ministry@health.gov.sd',
            'password_hash' => password_hash('MinistryPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_MINISTRY_USER,
            'is_active' => true,
        ]);

        $sessions = app(AuthSessionService::class);
        $req = Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $this->adminToken = $sessions->attemptLogin($this->admin->email, 'AdminPass#2026!', $req)['access_token'];
        $this->ministryToken = $sessions->attemptLogin($this->ministryUser->email, 'MinistryPass#2026!', $req)['access_token'];
    }

    public function test_pharmacy_batch_validation_fefo_allocation_alerts_and_ledger_consistency(): void
    {
        $facility = $this->createFacility('KOSTI', 'PHARM-FAC-01', HealthFacility::PUBLICATION_PUBLISHED);
        $pharmacyCat = DepartmentCatalog::where('code', 'PHARMACY')->firstOrFail();
        $icuCat = DepartmentCatalog::where('code', 'ICU')->firstOrFail();

        $pharmacyDept = FacilityDepartment::create([
            'facility_id' => $facility->id,
            'department_catalog_id' => $pharmacyCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);
        $icuDept = FacilityDepartment::create([
            'facility_id' => $facility->id,
            'department_catalog_id' => $icuCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 8,
        ]);

        // Unauthenticated requests rejected
        $this->getJson('/api/v1/warehouses')->assertStatus(401);
        $this->getJson('/api/v1/inventory/batches')->assertStatus(401);
        $this->getJson('/api/v1/inventory/ledger')->assertStatus(401);

        // Create pharmacy store linked to facility
        $warehouseId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouses', [
                'code' => 'WH-PHARM-KOSTI',
                'name_ar' => 'صيدلية مستشفى كوستي',
                'name_en' => 'Kosti Hospital Pharmacy Store',
                'warehouse_type' => 'PHARMACY_STORE',
                'facility_id' => $facility->id,
                'facility_department_id' => $pharmacyDept->id,
            ])
            ->assertStatus(201)
            ->json('data.id');

        $medicine = MedicineCatalog::firstOrFail();

        // Extend medicine catalog cleanly
        $customMedId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/medicines', [
                'code' => 'MED_AZITHROMYCIN_500',
                'generic_name_ar' => 'أزيثرومايسين',
                'generic_name_en' => 'Azithromycin',
                'dosage_form' => 'Tablet',
                'strength' => '500 mg',
            ])
            ->assertStatus(201)
            ->json('data.id');
        $this->assertGreaterThan(0, $customMedId);

        // Reject expiry_date earlier than manufacturing_date
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'BAD-DATES',
                'quantity_received' => 100,
                'manufacturing_date' => '2026-10-01',
                'expiry_date' => '2026-09-01',
            ])
            ->assertStatus(422);

        // Reject negative quantity
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'NEG-QTY',
                'quantity_received' => -10,
            ])
            ->assertStatus(422);

        // Receive 3 batches:
        // 1) Expired batch (must be skipped in regular FEFO)
        $expiredDate = Carbon::today()->subDays(10)->toDateString();
        $nearDate = Carbon::today()->addDays(20)->toDateString();
        $laterDate = Carbon::today()->addDays(200)->toDateString();

        $expiredBatchId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'BATCH-EXP',
                'unit_of_measure' => 'BOX',
                'quantity_received' => 50,
                'low_stock_threshold' => 10,
                'expiry_date' => $expiredDate,
            ])
            ->assertStatus(201)
            ->json('data.id');

        // Duplicate batch number for same item in same warehouse rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'BATCH-EXP',
                'quantity_received' => 25,
                'expiry_date' => $laterDate,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'DUPLICATE_BATCH');

        // 2) Soon-to-expire valid batch (30 units)
        $batchNearId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'BATCH-NEAR',
                'unit_of_measure' => 'BOX',
                'quantity_received' => 30,
                'low_stock_threshold' => 15,
                'expiry_date' => $nearDate,
            ])
            ->assertStatus(201)
            ->json('data.id');

        // 3) Later-expiry batch (40 units)
        $batchLaterId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'BATCH-LATER',
                'unit_of_measure' => 'BOX',
                'quantity_received' => 40,
                'low_stock_threshold' => 15,
                'expiry_date' => $laterDate,
            ])
            ->assertStatus(201)
            ->json('data.id');

        // Insufficient eligible stock (eligible = 70; request 80 even though 50 expired exists) -> 422 atomic rollback
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'quantity' => 80,
                'destination_facility_id' => $facility->id,
                'destination_department_id' => $icuDept->id,
            ])
            ->assertStatus(422);

        $this->assertEquals(30.0, (float) InventoryBatch::findOrFail($batchNearId)->quantity_remaining);
        $this->assertEquals(40.0, (float) InventoryBatch::findOrFail($batchLaterId)->quantity_remaining);

        // Multi-batch FEFO issue of 35 units -> must take all 30 from BATCH-NEAR (0 remaining) and 5 from BATCH-LATER (35 remaining)
        $issueResult = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'quantity' => 35,
                'destination_facility_id' => $facility->id,
                'destination_department_id' => $icuDept->id,
                'reason' => 'ICU ward restock',
            ])
            ->assertStatus(200)
            ->json('data');

        $this->assertCount(2, $issueResult['allocations']);
        $this->assertSame('BATCH-NEAR', $issueResult['allocations'][0]['batch_number']);
        $this->assertEquals(30.0, (float) $issueResult['allocations'][0]['quantity_issued']);
        $this->assertSame('BATCH-LATER', $issueResult['allocations'][1]['batch_number']);
        $this->assertEquals(5.0, (float) $issueResult['allocations'][1]['quantity_issued']);

        // Expired batch untouched
        $this->assertEquals(50.0, (float) InventoryBatch::findOrFail($expiredBatchId)->quantity_remaining);
        $this->assertEquals(0.0, (float) InventoryBatch::findOrFail($batchNearId)->quantity_remaining);
        $this->assertEquals(35.0, (float) InventoryBatch::findOrFail($batchLaterId)->quantity_remaining);

        // Verify ledger reconciliation for every batch
        foreach ([$expiredBatchId, $batchNearId, $batchLaterId] as $bId) {
            $batch = InventoryBatch::findOrFail($bId);
            $ledgerSum = (float) StockLedgerEntry::where('batch_id', $bId)->sum('quantity_delta');
            $this->assertEquals((float) $batch->quantity_remaining, $ledgerSum);
        }

        // MINISTRY_USER cannot perform exceptional expired issue
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'quantity' => 40,
                'allow_expired_exception' => true,
                'reason' => 'Unauthorized override attempt',
            ])
            ->assertStatus(422);

        // Alerts endpoint detects expired and zero_stock
        $alerts = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->getJson("/api/v1/inventory/alerts?warehouse_id={$warehouseId}&days=90")
            ->assertStatus(200)
            ->json('data');
        $this->assertGreaterThanOrEqual(1, $alerts['counts']['expired']);
        $this->assertGreaterThanOrEqual(1, $alerts['counts']['zero_stock']);

        // Public facility endpoint MUST NOT expose pharmacy/warehouse/batch stock
        $publicFacility = $this->getJson("/api/v1/public/facilities/{$facility->id}")
            ->assertStatus(200)
            ->json('data');
        $this->assertArrayNotHasKey('warehouses', $publicFacility);
        $this->assertArrayNotHasKey('batches', $publicFacility);
        $this->assertArrayNotHasKey('oxygen_cylinders', $publicFacility);
    }

    public function test_warehouse_transfers_discrepancies_adjustments_and_immutable_ledger(): void
    {
        $facility = $this->createFacility('RABAK', 'WH-FAC-01');
        $kosti = Locality::where('code', 'KOSTI')->firstOrFail();

        $centralId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouses', [
                'code' => 'WH-CENTRAL-01',
                'name_ar' => 'المستودع المركزي بالولاية',
                'name_en' => 'State Central Warehouse',
                'warehouse_type' => 'CENTRAL_WAREHOUSE',
                'locality_id' => $kosti->id,
            ])
            ->assertStatus(201)
            ->json('data.id');

        $facilityStoreId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouses', [
                'code' => 'WH-RABAK-STORE',
                'name_ar' => 'مخزن مستشفى ربك',
                'name_en' => 'Rabak Facility Store',
                'warehouse_type' => 'FACILITY_STORE',
                'facility_id' => $facility->id,
            ])
            ->assertStatus(201)
            ->json('data.id');

        $med = MedicineCatalog::firstOrFail();

        $srcBatchId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $centralId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $med->id,
                'batch_number' => 'CENTRAL-B1',
                'quantity_received' => 100,
                'expiry_date' => Carbon::today()->addMonths(12)->toDateString(),
            ])
            ->assertStatus(201)
            ->json('data.id');

        // Dispatch transfer of 40 units from central to facility store
        $transfer = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouse-transfers', [
                'source_warehouse_id' => $centralId,
                'destination_warehouse_id' => $facilityStoreId,
                'notes' => 'Monthly medical supply replenishment',
                'items' => [
                    ['source_batch_id' => $srcBatchId, 'quantity' => 40],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'DISPATCHED')
            ->json('data');

        // Source stock immediately reduced to 60 (no duplicate stock in transit)
        $this->assertEquals(60.0, (float) InventoryBatch::findOrFail($srcBatchId)->quantity_remaining);

        $transferItemId = $transfer['items'][0]['id'];

        // Confirm partial receipt (38 received, 2 damaged/shortage discrepancy)
        $confirmed = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'discrepancy_notes' => '2 boxes damaged in transit',
                'items' => [
                    [
                        'transfer_item_id' => $transferItemId,
                        'quantity_received' => 38,
                        'discrepancy_reason' => 'Damaged carton',
                    ],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'PARTIALLY_RECEIVED')
            ->json('data');

        $this->assertEquals(2.0, (float) $confirmed['items'][0]['discrepancy_quantity']);
        $destBatchId = $confirmed['items'][0]['destination_batch_id'];
        $this->assertEquals(38.0, (float) InventoryBatch::findOrFail($destBatchId)->quantity_remaining);

        // Cannot double-receive a transfer
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/warehouse-transfers/{$transfer['id']}/confirm-receipt", [
                'items' => [
                    ['transfer_item_id' => $transferItemId, 'quantity_received' => 38],
                ],
            ])
            ->assertStatus(422);

        // MINISTRY_USER cannot perform ADJUSTMENT movement (403)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/inventory/batches/{$srcBatchId}/movement", [
                'movement_type' => 'ADJUSTMENT',
                'quantity' => -5,
                'reason' => 'Unauthorized adjustment',
            ])
            ->assertStatus(403);

        // SYSTEM_ADMIN can perform documented ADJUSTMENT
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson("/api/v1/inventory/batches/{$srcBatchId}/movement", [
                'movement_type' => 'ADJUSTMENT',
                'quantity' => -2,
                'reason' => 'Physical stock count reconciliation',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.balance_after', '58.000');

        // Warehouse reconciliation check
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->getJson("/api/v1/warehouses/{$centralId}")
            ->assertStatus(200)
            ->assertJsonPath('data.stock_reconciliation.is_consistent', true);

        // Ledger entry immutability enforced at model level
        $ledgerEntry = StockLedgerEntry::firstOrFail();
        $updateBlocked = false;
        try {
            $ledgerEntry->update(['quantity_delta' => 999]);
        } catch (LogicException) {
            $updateBlocked = true;
        }
        $this->assertTrue($updateBlocked);

        // MINISTRY_USER cannot delete warehouse (403); SYSTEM_ADMIN blocked with 409 if history exists
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/warehouses/{$centralId}")
            ->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/warehouses/{$centralId}")
            ->assertStatus(409);

        $this->assertNotNull(AuditLog::where('event_type', 'TRANSFER_DISPATCHED')->first());
        $this->assertNotNull(AuditLog::where('event_type', 'TRANSFER_RECEIVED')->first());
        $this->assertNotNull(AuditLog::where('event_type', 'STOCK_MOVEMENT_RECORDED')->first());
    }

    public function test_laboratory_operations_equipment_reagent_integration_and_no_patient_data(): void
    {
        $facilityA = $this->createFacility('KOSTI', 'LAB-A');
        $facilityB = $this->createFacility('AD_DUEIM', 'LAB-B');

        $labCat = DepartmentCatalog::where('code', 'LABORATORIES')->firstOrFail();
        $labDeptA = FacilityDepartment::create([
            'facility_id' => $facilityA->id,
            'department_catalog_id' => $labCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);

        $equipA = FacilityEquipment::create([
            'facility_id' => $facilityA->id,
            'facility_department_id' => $labDeptA->id,
            'asset_code' => 'LAB-HEM-01',
            'name_ar' => 'جهاز عد الدم الآلي',
            'name_en' => 'Automated Hematology Analyzer',
            'category' => 'LABORATORY',
            'quantity_total' => 2,
            'quantity_functional' => 2,
            'condition_status' => 'GOOD',
        ]);
        $equipB = FacilityEquipment::create([
            'facility_id' => $facilityB->id,
            'asset_code' => 'LAB-OTHER-01',
            'name_ar' => 'جهاز آخر',
            'category' => 'LABORATORY',
            'quantity_total' => 1,
            'quantity_functional' => 1,
            'condition_status' => 'GOOD',
        ]);

        // Extensible lab supply catalog
        $reagent = LabSupplyCatalog::firstOrFail();
        $newReagentId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/lab-supplies', [
                'code' => 'LAB_SUP_CRP_KIT',
                'name_ar' => 'طقم تحليل CRP',
                'name_en' => 'CRP Rapid Test Kit',
                'category' => 'KIT',
                'unit_of_measure' => 'KIT',
            ])
            ->assertStatus(201)
            ->json('data.id');
        $this->assertGreaterThan(0, $newReagentId);

        $diagTest = DiagnosticTestCatalog::where('category', 'LABORATORY')->firstOrFail();

        // Cross-facility equipment rejected (422)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityA->id}/lab-tests", [
                'diagnostic_test_catalog_id' => $diagTest->id,
                'facility_department_id' => $labDeptA->id,
                'facility_equipment_id' => $equipB->id,
                'availability_status' => 'AVAILABLE',
            ])
            ->assertStatus(422);

        // Configure test using existing diagnostic_test_catalog + Phase 2 equipment + Lab supply
        $facTestId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityA->id}/lab-tests", [
                'diagnostic_test_catalog_id' => $diagTest->id,
                'facility_department_id' => $labDeptA->id,
                'facility_equipment_id' => $equipA->id,
                'required_lab_supply_id' => $reagent->id,
                'availability_status' => 'AVAILABLE',
            ])
            ->assertStatus(201)
            ->json('data.id');

        // IDOR check: facility B route cannot modify facility A's lab test (404)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->putJson("/api/v1/facilities/{$facilityB->id}/lab-tests/{$facTestId}", [
                'availability_status' => 'LIMITED',
            ])
            ->assertStatus(404);

        // Lab store shares unified warehouse + FEFO inventory system
        $labStoreId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/warehouses', [
                'code' => 'WH-LAB-A',
                'name_ar' => 'مخزن المعمل',
                'warehouse_type' => 'LABORATORY_STORE',
                'facility_id' => $facilityA->id,
                'facility_department_id' => $labDeptA->id,
            ])
            ->assertStatus(201)
            ->json('data.id');

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $labStoreId,
                'item_type' => 'LAB_SUPPLY',
                'lab_supply_catalog_id' => $reagent->id,
                'batch_number' => 'REAG-001',
                'unit_of_measure' => 'KIT',
                'quantity_received' => 12,
                'expiry_date' => Carbon::today()->addMonths(4)->toDateString(),
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $labStoreId,
                'item_type' => 'LAB_SUPPLY',
                'lab_supply_catalog_id' => $reagent->id,
                'quantity' => 3,
                'destination_facility_id' => $facilityA->id,
                'destination_department_id' => $labDeptA->id,
                'reason' => 'Daily analyzer calibration & consumption',
            ])
            ->assertStatus(200);

        // MINISTRY_USER cannot delete facility lab test (403); SYSTEM_ADMIN can
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}/lab-tests/{$facTestId}")
            ->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}/lab-tests/{$facTestId}")
            ->assertStatus(200);

        // Confirm no patient tables or patient-identifier columns exist
        $this->assertFalse(Schema::hasTable('patients'));
        $this->assertFalse(Schema::hasColumn('facility_diagnostic_tests', 'patient_name'));
        $this->assertSame(15, DepartmentCatalog::count());
    }

    public function test_oxygen_cylinder_lifecycle_duplicate_allocation_prevention_and_rbac(): void
    {
        $facilityA = $this->createFacility('KOSTI', 'OXY-A');
        $facilityB = $this->createFacility('RABAK', 'OXY-B');
        $oxyCat = DepartmentCatalog::where('code', 'OXYGEN')->firstOrFail();
        $erCat = DepartmentCatalog::where('code', 'EMERGENCY_TRAUMA')->firstOrFail();

        $oxyDeptA = FacilityDepartment::create([
            'facility_id' => $facilityA->id,
            'department_catalog_id' => $oxyCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);
        $erDeptB = FacilityDepartment::create([
            'facility_id' => $facilityB->id,
            'department_catalog_id' => $erCat->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 12,
        ]);

        // Unauthenticated rejected
        $this->getJson('/api/v1/oxygen-cylinders')->assertStatus(401);

        // Register FULL cylinder
        $cylinderId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/oxygen-cylinders', [
                'facility_id' => $facilityA->id,
                'facility_department_id' => $oxyDeptA->id,
                'serial_number' => 'OXY-CYL-1001',
                'capacity_liters' => 40,
                'status' => 'FULL',
                'current_location_note' => 'Main Oxygen Bay',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'FULL')
            ->json('data.id');

        // Duplicate serial rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/oxygen-cylinders', [
                'facility_id' => $facilityA->id,
                'serial_number' => 'OXY-CYL-1001',
                'capacity_liters' => 40,
            ])
            ->assertStatus(422);

        // Cross-facility department allocation rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'DISPATCH',
                'to_department_id' => $erDeptB->id,
            ])
            ->assertStatus(422);

        // Valid DISPATCH -> IN_USE
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'DISPATCH',
                'current_location_note' => 'ICU Bed Unit',
                'reason' => 'Ward oxygen supply',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'IN_USE');

        // Duplicate DISPATCH of already IN_USE cylinder MUST be rejected (422)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'DISPATCH',
                'current_location_note' => 'Surgical Wing',
            ])
            ->assertStatus(422);

        // RETURN -> EMPTY
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'RETURN',
                'to_status' => 'EMPTY',
                'reason' => 'Returned empty for refilling',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'EMPTY');

        // FILL -> FULL
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'FILL',
                'pressure_bar' => 150,
                'volume_liters' => 6000,
                'reason' => 'Refilled at plant',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'FULL');

        // MARK_DAMAGED -> MAINTENANCE_START -> MAINTENANCE_COMPLETE -> WITHDRAW
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'MARK_DAMAGED',
                'reason' => 'Valve leak noticed',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'DAMAGED');

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'MAINTENANCE_START',
                'reason' => 'Valve overhaul',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'MAINTENANCE');

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'MAINTENANCE_COMPLETE',
                'reason' => 'Hydrostatic test passed',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'EMPTY');

        // MINISTRY_USER cannot perform ADJUSTMENT (403)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/oxygen-cylinders/{$cylinderId}/transition", [
                'movement_type' => 'ADJUSTMENT',
                'to_status' => 'FULL',
                'reason' => 'Unauthorized status override',
            ])
            ->assertStatus(403);

        // Append-only movement history cannot be mutated or deleted
        $movement = OxygenCylinderMovement::firstOrFail();
        $blocked = false;
        try {
            $movement->update(['to_status' => 'WITHDRAWN']);
        } catch (LogicException) {
            $blocked = true;
        }
        $this->assertTrue($blocked);

        // Summary counts returned cleanly on index
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->getJson("/api/v1/oxygen-cylinders?facility_id={$facilityA->id}")
            ->assertStatus(200)
            ->assertJsonPath('summary.empty', 1);

        // Confirm no extra user login accounts created (still 2 only)
        $this->assertSame(2, UserAccount::count());
        $this->assertFalse(DB::table('user_accounts')->whereNotIn('role', [UserAccount::ROLE_SYSTEM_ADMIN, UserAccount::ROLE_MINISTRY_USER])->exists());
    }

    public function test_system_admin_exceptional_expired_issue_and_transaction_rollback_safety(): void
    {
        $facility = $this->createFacility('KOSTI', 'EXC-FAC');
        $warehouseId = $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/warehouses', [
                'code' => 'WH-EXC-01',
                'name_ar' => 'مخزن الاستثناء',
                'warehouse_type' => 'PHARMACY_STORE',
                'facility_id' => $facility->id,
            ])
            ->assertStatus(201)
            ->json('data.id');

        $medicine = MedicineCatalog::firstOrFail();

        $batchId = $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/receive', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'batch_number' => 'EXP-EXC-1',
                'quantity_received' => 10,
                'expiry_date' => Carbon::today()->subDays(2)->toDateString(),
            ])
            ->assertStatus(201)
            ->json('data.id');

        // SYSTEM_ADMIN exceptional override without reason is rejected
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'quantity' => 5,
                'allow_expired_exception' => true,
            ])
            ->assertStatus(422);

        // SYSTEM_ADMIN exceptional override WITH documented reason succeeds and flags ledger
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'quantity' => 4,
                'allow_expired_exception' => true,
                'reason' => 'Emergency stability-tested shelf-life extension directive',
            ])
            ->assertStatus(200);

        $this->assertEquals(6.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);
        $this->assertTrue((bool) StockLedgerEntry::where('batch_id', $batchId)->where('movement_type', 'ISSUE')->firstOrFail()->is_exceptional_expired_issue);

        // Second sequential request for remaining 7 units must fail atomically leaving 6 intact
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/v1/inventory/issue-fefo', [
                'warehouse_id' => $warehouseId,
                'item_type' => 'MEDICINE',
                'medicine_catalog_id' => $medicine->id,
                'quantity' => 7,
                'allow_expired_exception' => true,
                'reason' => 'Over-issue attempt',
            ])
            ->assertStatus(422);

        $this->assertEquals(6.0, (float) InventoryBatch::findOrFail($batchId)->quantity_remaining);

        // Facility with Phase 3 warehouse dependency cannot be hard-deleted (409)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facility->id}")
            ->assertStatus(409);
    }

    private function createFacility(string $localityCode, string $code, string $pubStatus = HealthFacility::PUBLICATION_DRAFT): HealthFacility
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
            'total_beds' => 40,
            'icu_beds' => 6,
            'publication_status' => $pubStatus,
            'published_at' => $pubStatus === HealthFacility::PUBLICATION_PUBLISHED ? now() : null,
            'created_by_user_id' => $this->admin->id,
        ]);
    }
}
