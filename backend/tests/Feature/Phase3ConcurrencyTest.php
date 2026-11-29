<?php

namespace Tests\Feature;

use App\Models\DepartmentCatalog;
use App\Models\HealthFacility;
use App\Models\InventoryBatch;
use App\Models\Locality;
use App\Models\MedicineCatalog;
use App\Models\OxygenCylinder;
use App\Models\OxygenCylinderMovement;
use App\Models\StockLedgerEntry;
use App\Models\UserAccount;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Services\AuthSessionService;
use App\Services\InventoryService;
use App\Services\OxygenCylinderService;
use App\Services\WarehouseTransferService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Real parallel OS child-process concurrency tests against nile_health_test.
 * Does NOT wrap tests in uncommitted RefreshDatabase transactions so both child
 * connections see committed initial rows and contend on actual InnoDB row locks
 * and unique constraints.
 */
class Phase3ConcurrencyTest extends TestCase
{
    private array $createdBatchIds = [];

    private array $createdTransferIds = [];

    private array $createdCylinderIds = [];

    private array $createdWarehouseIds = [];

    private array $createdFacilityIds = [];

    private array $createdUserIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $dbName = DB::connection()->getDatabaseName();
        if ($dbName !== 'nile_health_test') {
            $this->fail("Concurrency tests may only execute against nile_health_test (got {$dbName}).");
        }

        if (! Schema::hasTable('warehouses')) {
            $this->artisan('migrate', ['--force' => true]);
        }

        if (Locality::count() === 0 || DepartmentCatalog::count() === 0 || MedicineCatalog::count() === 0) {
            $this->seed(DatabaseSeeder::class);
        }
    }

    protected function tearDown(): void
    {
        try {
            $this->cleanupCreatedRecords();
        } finally {
            parent::tearDown();
        }
    }

    public function test_concurrency_parallel_fefo_over_issue_prevents_negative_balance(): void
    {
        [$actor, $facility, $wh, , $med] = $this->createFixtures();
        $batch = app(InventoryService::class)->receiveBatch([
            'warehouse_id' => $wh->id,
            'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
            'medicine_catalog_id' => $med->id,
            'batch_number' => 'CONC-FEFO-'.Str::upper(Str::random(5)),
            'quantity_received' => 10,
            'expiry_date' => Carbon::today()->addMonths(6)->toDateString(),
        ], $actor);
        $this->createdBatchIds[] = $batch->id;

        $results = $this->runParallelWorkers([
            [
                'action' => 'issue_fefo',
                'actor_id' => $actor->id,
                'payload' => [
                    'warehouse_id' => $wh->id,
                    'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
                    'medicine_catalog_id' => $med->id,
                    'quantity' => 7,
                    'destination_facility_id' => $facility->id,
                    'reason' => 'Worker A FEFO',
                ],
            ],
            [
                'action' => 'issue_fefo',
                'actor_id' => $actor->id,
                'payload' => [
                    'warehouse_id' => $wh->id,
                    'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
                    'medicine_catalog_id' => $med->id,
                    'quantity' => 7,
                    'destination_facility_id' => $facility->id,
                    'reason' => 'Worker B FEFO',
                ],
            ],
        ]);

        $statuses = array_column($results, 'status');
        sort($statuses);
        $this->assertSame(['ok', 'validation_error'], $statuses, 'Expected exactly 1 FEFO success and 1 rejection: '.json_encode($results));

        $fresh = InventoryBatch::findOrFail($batch->id);
        $this->assertEquals(3.0, (float) $fresh->quantity_remaining);
        $this->assertEquals(3.0, (float) StockLedgerEntry::where('batch_id', $batch->id)->sum('quantity_delta'));
    }

    public function test_concurrency_parallel_oxygen_dispatch_prevents_double_dispatch(): void
    {
        [$actor, $facility] = $this->createFixtures();
        $cylinder = app(OxygenCylinderService::class)->register([
            'facility_id' => $facility->id,
            'serial_number' => 'CONC-OXY-'.Str::upper(Str::random(6)),
            'capacity_liters' => 40,
            'status' => OxygenCylinder::STATUS_FULL,
        ], $actor);
        $this->createdCylinderIds[] = $cylinder->id;

        $results = $this->runParallelWorkers([
            [
                'action' => 'oxygen_dispatch',
                'actor_id' => $actor->id,
                'cylinder_id' => $cylinder->id,
                'payload' => ['movement_type' => OxygenCylinderMovement::TYPE_DISPATCH, 'reason' => 'Worker A'],
            ],
            [
                'action' => 'oxygen_dispatch',
                'actor_id' => $actor->id,
                'cylinder_id' => $cylinder->id,
                'payload' => ['movement_type' => OxygenCylinderMovement::TYPE_DISPATCH, 'reason' => 'Worker B'],
            ],
        ]);

        $statuses = array_column($results, 'status');
        sort($statuses);
        $this->assertSame(['ok', 'validation_error'], $statuses, 'Expected exactly 1 oxygen dispatch and 1 rejection: '.json_encode($results));

        $fresh = OxygenCylinder::findOrFail($cylinder->id);
        $this->assertSame(OxygenCylinder::STATUS_IN_USE, $fresh->status);
        $this->assertSame(
            1,
            OxygenCylinderMovement::where('oxygen_cylinder_id', $cylinder->id)
                ->where('movement_type', OxygenCylinderMovement::TYPE_DISPATCH)
                ->count()
        );
    }

    public function test_concurrency_parallel_return_enforces_unreturned_issued_cap(): void
    {
        [$actor, $facility, $wh, , $med] = $this->createFixtures();
        $service = app(InventoryService::class);
        $batch = $service->receiveBatch([
            'warehouse_id' => $wh->id,
            'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
            'medicine_catalog_id' => $med->id,
            'batch_number' => 'CONC-RET-'.Str::upper(Str::random(5)),
            'quantity_received' => 20,
            'expiry_date' => Carbon::today()->addMonths(6)->toDateString(),
        ], $actor);
        $this->createdBatchIds[] = $batch->id;

        $service->issueFefo([
            'warehouse_id' => $wh->id,
            'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
            'medicine_catalog_id' => $med->id,
            'quantity' => 10,
            'destination_facility_id' => $facility->id,
            'reason' => 'Initial issue for return test',
        ], $actor);

        // Two workers attempt to return 7 each concurrently against only 10 eligible issued units
        $results = $this->runParallelWorkers([
            [
                'action' => 'batch_return',
                'actor_id' => $actor->id,
                'batch_id' => $batch->id,
                'quantity' => 7,
                'reason' => 'Worker A return',
            ],
            [
                'action' => 'batch_return',
                'actor_id' => $actor->id,
                'batch_id' => $batch->id,
                'quantity' => 7,
                'reason' => 'Worker B return',
            ],
        ]);

        $statuses = array_column($results, 'status');
        sort($statuses);
        $this->assertSame(['ok', 'validation_error'], $statuses, 'Expected exactly 1 return success and 1 cap rejection: '.json_encode($results));

        $fresh = InventoryBatch::findOrFail($batch->id);
        $this->assertEquals(17.0, (float) $fresh->quantity_remaining);
        $this->assertEquals(17.0, (float) StockLedgerEntry::where('batch_id', $batch->id)->sum('quantity_delta'));
    }

    public function test_concurrency_parallel_transfer_confirm_receipt_prevents_double_receipt(): void
    {
        [$actor, , $whA, $whB, $med] = $this->createFixtures();
        $batch = app(InventoryService::class)->receiveBatch([
            'warehouse_id' => $whA->id,
            'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
            'medicine_catalog_id' => $med->id,
            'batch_number' => 'CONC-TRF-'.Str::upper(Str::random(5)),
            'quantity_received' => 30,
            'expiry_date' => Carbon::today()->addMonths(6)->toDateString(),
        ], $actor);
        $this->createdBatchIds[] = $batch->id;

        $transfer = app(WarehouseTransferService::class)->dispatch([
            'source_warehouse_id' => $whA->id,
            'destination_warehouse_id' => $whB->id,
            'items' => [['source_batch_id' => $batch->id, 'quantity' => 10]],
        ], $actor);
        $this->createdTransferIds[] = $transfer->id;

        $transferItemId = $transfer->items->firstOrFail()->id;

        $results = $this->runParallelWorkers([
            [
                'action' => 'confirm_receipt',
                'actor_id' => $actor->id,
                'transfer_id' => $transfer->id,
                'payload' => ['items' => [['transfer_item_id' => $transferItemId, 'quantity_received' => 10]]],
            ],
            [
                'action' => 'confirm_receipt',
                'actor_id' => $actor->id,
                'transfer_id' => $transfer->id,
                'payload' => ['items' => [['transfer_item_id' => $transferItemId, 'quantity_received' => 10]]],
            ],
        ]);

        $statuses = array_column($results, 'status');
        sort($statuses);
        $this->assertSame(['ok', 'validation_error'], $statuses, 'Expected exactly 1 receipt confirmation and 1 rejection: '.json_encode($results));

        $destBatches = InventoryBatch::where('warehouse_id', $whB->id)->get();
        foreach ($destBatches as $dbatch) {
            $this->createdBatchIds[] = $dbatch->id;
        }
        $this->assertCount(1, $destBatches);
        $this->assertEquals(10.0, (float) $destBatches->firstOrFail()->quantity_remaining);
        $this->assertSame(WarehouseTransfer::STATUS_RECEIVED, WarehouseTransfer::findOrFail($transfer->id)->status);
    }

    public function test_concurrency_parallel_duplicate_batch_receive_returns_422_never_500(): void
    {
        [$actor, , $wh, , $med, $token] = $this->createFixtures();
        $dupBatchNo = 'CONC-DUP-'.Str::upper(Str::random(6));

        $payload = [
            'warehouse_id' => $wh->id,
            'item_type' => InventoryBatch::ITEM_TYPE_MEDICINE,
            'medicine_catalog_id' => $med->id,
            'batch_number' => $dupBatchNo,
            'quantity_received' => 25,
            'expiry_date' => Carbon::today()->addMonths(6)->toDateString(),
        ];

        $results = $this->runParallelWorkers([
            ['action' => 'http_receive_duplicate', 'token' => $token, 'payload' => $payload],
            ['action' => 'http_receive_duplicate', 'token' => $token, 'payload' => $payload],
        ]);

        $codes = array_column($results, 'http_code');
        sort($codes);

        $createdBatches = InventoryBatch::where('warehouse_id', $wh->id)
            ->where('batch_number', $dupBatchNo)
            ->get();
        foreach ($createdBatches as $b) {
            $this->createdBatchIds[] = $b->id;
        }

        $this->assertSame([201, 422], $codes, 'Expected one 201 and one clean 422 DUPLICATE_BATCH (never 500): '.json_encode($results));
        $this->assertCount(1, $createdBatches);
        $errorCodes = array_values(array_filter(array_column($results, 'error_code')));
        $this->assertSame(['DUPLICATE_BATCH'], $errorCodes);
    }

    /**
     * @param  array<int, array<string, mixed>>  $workerPayloads
     * @return array<int, array<string, mixed>>
     */
    private function runParallelWorkers(array $workerPayloads): array
    {
        $workerScript = base_path('tests/Support/concurrency_worker.php');
        $barrierMicro = microtime(true) + 0.35;

        $env = array_merge($_ENV, [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => (string) config('database.connections.mysql.database'),
            'DB_USERNAME' => (string) config('database.connections.mysql.username'),
            'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
        ]);

        $processes = [];
        foreach ($workerPayloads as $idx => $payload) {
            $payload['barrier_micro'] = $barrierMicro;
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open(
                [PHP_BINARY, $workerScript],
                $descriptors,
                $pipes,
                base_path(),
                $env
            );
            $this->assertNotFalse($proc, "Failed to spawn concurrency worker #{$idx}");

            fwrite($pipes[0], json_encode($payload, JSON_THROW_ON_ERROR));
            fclose($pipes[0]);

            $processes[] = ['proc' => $proc, 'pipes' => $pipes];
        }

        $outputs = [];
        foreach ($processes as $idx => $entry) {
            $stdout = stream_get_contents($entry['pipes'][1]);
            $stderr = stream_get_contents($entry['pipes'][2]);
            fclose($entry['pipes'][1]);
            fclose($entry['pipes'][2]);
            $exitCode = proc_close($entry['proc']);

            $decoded = json_decode((string) $stdout, true);
            $this->assertIsArray($decoded, "Worker #{$idx} invalid JSON (exit {$exitCode}): stdout={$stdout} stderr={$stderr}");
            $outputs[] = $decoded;
        }

        return $outputs;
    }

    /**
     * @return array{0: UserAccount, 1: HealthFacility, 2: Warehouse, 3: Warehouse, 4: MedicineCatalog, 5: string}
     */
    private function createFixtures(): array
    {
        $suffix = Str::upper(Str::random(6));
        $actor = UserAccount::create([
            'full_name' => 'Conc Test Admin '.$suffix,
            'email' => "conc.admin.{$suffix}@health.gov.sd",
            'password_hash' => password_hash('ConcPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);
        $this->createdUserIds[] = $actor->id;

        $token = app(AuthSessionService::class)->attemptLogin(
            $actor->email,
            'ConcPass#2026!',
            Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1'])
        )['access_token'];

        $locality = Locality::where('code', 'KOSTI')->firstOrFail();
        $facility = HealthFacility::create([
            'code' => 'CONC-FAC-'.$suffix,
            'name_ar' => 'مرفق تزامن '.$suffix,
            'name_en' => 'Conc Facility '.$suffix,
            'facility_type' => 'GENERAL_HOSPITAL',
            'ownership_type' => 'GOVERNMENT',
            'locality_id' => $locality->id,
            'operational_status' => 'ACTIVE',
            'is_emergency_24_7' => true,
            'total_beds' => 20,
            'icu_beds' => 4,
            'publication_status' => HealthFacility::PUBLICATION_DRAFT,
            'created_by_user_id' => $actor->id,
        ]);
        $this->createdFacilityIds[] = $facility->id;

        $whA = Warehouse::create([
            'code' => 'CONC-WHA-'.$suffix,
            'name_ar' => 'مخزن تزامن أ',
            'name_en' => 'Conc WH A',
            'warehouse_type' => Warehouse::TYPE_FACILITY,
            'facility_id' => $facility->id,
            'is_active' => true,
            'created_by_user_id' => $actor->id,
        ]);
        $whB = Warehouse::create([
            'code' => 'CONC-WHB-'.$suffix,
            'name_ar' => 'مخزن تزامن ب',
            'name_en' => 'Conc WH B',
            'warehouse_type' => Warehouse::TYPE_FACILITY,
            'facility_id' => $facility->id,
            'is_active' => true,
            'created_by_user_id' => $actor->id,
        ]);
        $this->createdWarehouseIds[] = $whA->id;
        $this->createdWarehouseIds[] = $whB->id;

        $med = MedicineCatalog::firstOrFail();

        return [$actor, $facility, $whA, $whB, $med, $token];
    }

    private function cleanupCreatedRecords(): void
    {
        if ($this->createdWarehouseIds !== []) {
            DB::table('stock_ledger_entries')->whereIn('warehouse_id', $this->createdWarehouseIds)->delete();
        }
        if ($this->createdBatchIds !== []) {
            DB::table('stock_ledger_entries')->whereIn('batch_id', $this->createdBatchIds)->delete();
        }
        if ($this->createdTransferIds !== []) {
            DB::table('warehouse_transfer_items')->whereIn('transfer_id', $this->createdTransferIds)->delete();
            DB::table('warehouse_transfers')->whereIn('id', $this->createdTransferIds)->delete();
        }
        if ($this->createdWarehouseIds !== []) {
            DB::table('warehouse_transfers')
                ->whereIn('source_warehouse_id', $this->createdWarehouseIds)
                ->orWhereIn('destination_warehouse_id', $this->createdWarehouseIds)
                ->delete();
        }
        if ($this->createdBatchIds !== []) {
            DB::table('inventory_batches')->whereIn('id', $this->createdBatchIds)->delete();
        }
        if ($this->createdWarehouseIds !== []) {
            DB::table('inventory_batches')->whereIn('warehouse_id', $this->createdWarehouseIds)->delete();
        }
        if ($this->createdCylinderIds !== []) {
            DB::table('oxygen_cylinder_movements')->whereIn('oxygen_cylinder_id', $this->createdCylinderIds)->delete();
            DB::table('oxygen_cylinders')->whereIn('id', $this->createdCylinderIds)->delete();
        }
        if ($this->createdWarehouseIds !== []) {
            DB::table('warehouses')->whereIn('id', $this->createdWarehouseIds)->delete();
        }
        if ($this->createdFacilityIds !== []) {
            DB::table('health_facilities')->whereIn('id', $this->createdFacilityIds)->delete();
        }
        if ($this->createdUserIds !== []) {
            DB::table('audit_logs')->whereIn('actor_user_id', $this->createdUserIds)->delete();
            DB::table('auth_sessions')->whereIn('user_account_id', $this->createdUserIds)->delete();
            DB::table('user_accounts')->whereIn('id', $this->createdUserIds)->delete();
        }

        $this->createdBatchIds = [];
        $this->createdTransferIds = [];
        $this->createdCylinderIds = [];
        $this->createdWarehouseIds = [];
        $this->createdFacilityIds = [];
        $this->createdUserIds = [];
    }
}
