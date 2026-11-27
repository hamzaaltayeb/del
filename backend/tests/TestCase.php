<?php

namespace Tests;

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $basePath = dirname(__DIR__);

        // Force-load .env.testing with mutable semantics so Docker-injected OS env vars
        // (e.g., DB_DATABASE=nile_health, DB_USERNAME=nile_health_app) cannot override tests.
        if (is_file($basePath.'/.env.testing')) {
            Dotenv::createMutable($basePath, '.env.testing')->load();
        }

        /** @var Application $app */
        $app = require $basePath.'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        $this->assertIsolatedTestDatabase($app);

        return $app;
    }

    private function assertIsolatedTestDatabase(Application $app): void
    {
        $defaultConnection = (string) $app['config']->get('database.default');
        if ($defaultConnection !== 'mysql') {
            throw new RuntimeException("Test preflight aborted: expected mysql connection, got '{$defaultConnection}'.");
        }

        $configuredDb = (string) $app['config']->get('database.connections.mysql.database');
        $configuredUser = (string) $app['config']->get('database.connections.mysql.username');

        if ($configuredDb !== 'nile_health_test') {
            throw new RuntimeException("Test preflight aborted: configured database must be 'nile_health_test', got '{$configuredDb}'.");
        }

        if (in_array($configuredUser, ['nile_health_app', 'root', ''], true)) {
            throw new RuntimeException("Test preflight aborted: prohibited DB user '{$configuredUser}' for tests.");
        }

        $row = DB::connection('mysql')->selectOne('SELECT DATABASE() AS db');
        $actualDb = is_object($row) ? ($row->db ?? null) : null;

        if ($actualDb !== 'nile_health_test') {
            throw new RuntimeException(
                "Test preflight aborted: actual MySQL DATABASE() is '".(string) $actualDb."', expected 'nile_health_test'."
            );
        }
    }
}
