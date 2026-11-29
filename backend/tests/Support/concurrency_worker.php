<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

$raw = stream_get_contents(STDIN);
$input = json_decode($raw ?: '{}', true);
if (! is_array($input) || empty($input['action'])) {
    fwrite(STDOUT, json_encode(['status' => 'error', 'message' => 'Invalid worker payload']));
    exit(1);
}

$baseDir = dirname(__DIR__, 2);
require $baseDir.'/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require $baseDir.'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$dbName = (string) config('database.connections.mysql.database');
if ($dbName !== 'nile_health_test') {
    fwrite(STDOUT, json_encode([
        'status' => 'error',
        'message' => "Safety abort: worker targeted unexpected database [{$dbName}]",
    ]));
    exit(2);
}

// Force simultaneous execution at barrier timestamp
$barrierMicro = isset($input['barrier_micro']) ? (float) $input['barrier_micro'] : 0.0;
if ($barrierMicro > 0.0) {
    $nowMicro = microtime(true);
    $waitUs = (int) round(($barrierMicro - $nowMicro) * 1_000_000);
    if ($waitUs > 0 && $waitUs < 10_000_000) {
        usleep($waitUs);
    }
}

try {
    $action = (string) $input['action'];

    if ($action === 'issue_fefo') {
        $actor = \App\Models\UserAccount::findOrFail((int) $input['actor_id']);
        $res = $app->make(\App\Services\InventoryService::class)->issueFefo($input['payload'], $actor);
        fwrite(STDOUT, json_encode(['status' => 'ok', 'reference_code' => $res['reference_code']]));
        exit(0);
    }

    if ($action === 'oxygen_dispatch') {
        $actor = \App\Models\UserAccount::findOrFail((int) $input['actor_id']);
        $cylinder = \App\Models\OxygenCylinder::findOrFail((int) $input['cylinder_id']);
        $res = $app->make(\App\Services\OxygenCylinderService::class)->transition($cylinder, $input['payload'], $actor);
        fwrite(STDOUT, json_encode(['status' => 'ok', 'cylinder_status' => $res->status]));
        exit(0);
    }

    if ($action === 'batch_return') {
        $actor = \App\Models\UserAccount::findOrFail((int) $input['actor_id']);
        $batch = \App\Models\InventoryBatch::findOrFail((int) $input['batch_id']);
        $entry = $app->make(\App\Services\InventoryService::class)->recordBatchMovement(
            $batch,
            \App\Models\StockLedgerEntry::TYPE_RETURN,
            (float) $input['quantity'],
            ['reason' => (string) ($input['reason'] ?? 'Concurrent return test')],
            $actor
        );
        fwrite(STDOUT, json_encode(['status' => 'ok', 'balance_after' => (string) $entry->balance_after]));
        exit(0);
    }

    if ($action === 'confirm_receipt') {
        $actor = \App\Models\UserAccount::findOrFail((int) $input['actor_id']);
        $transfer = \App\Models\WarehouseTransfer::findOrFail((int) $input['transfer_id']);
        $res = $app->make(\App\Services\WarehouseTransferService::class)->confirmReceipt($transfer, $input['payload'], $actor);
        fwrite(STDOUT, json_encode(['status' => 'ok', 'transfer_status' => $res->status]));
        exit(0);
    }

    if ($action === 'http_receive_duplicate') {
        $token = (string) $input['token'];
        $httpKernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
        $request = \Illuminate\Http\Request::create(
            '/api/v1/inventory/receive',
            'POST',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'REMOTE_ADDR' => '127.0.0.1',
            ],
            json_encode($input['payload'], JSON_THROW_ON_ERROR)
        );
        $response = $httpKernel->handle($request);
        $body = json_decode($response->getContent() ?: '{}', true);
        fwrite(STDOUT, json_encode([
            'status' => 'http',
            'http_code' => $response->getStatusCode(),
            'error_code' => $body['error']['code'] ?? null,
        ]));
        exit(0);
    }

    fwrite(STDOUT, json_encode(['status' => 'error', 'message' => "Unknown action: {$action}"]));
    exit(1);
} catch (\Illuminate\Validation\ValidationException $e) {
    fwrite(STDOUT, json_encode(['status' => 'validation_error', 'errors' => $e->errors()]));
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDOUT, json_encode([
        'status' => 'exception',
        'class' => get_class($e),
        'message' => $e->getMessage(),
    ]));
    exit(0);
}
