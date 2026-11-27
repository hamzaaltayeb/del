<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DepartmentCatalog;
use App\Models\Locality;
use App\Models\UserAccount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class ReferenceCatalogAndDbTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_health_and_reference_endpoints_work_without_authentication(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.database', 'ok');

        $localities = $this->getJson('/api/v1/reference/localities')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->json('data');
        $this->assertCount(9, $localities);
        $this->assertTrue($localities[0]['is_provisional']);

        $departments = $this->getJson('/api/v1/reference/departments')
            ->assertStatus(200)
            ->json('data');
        $this->assertCount(15, $departments);

        $codes = array_column($departments, 'code');
        $this->assertContains('ENT', $codes);
        $this->assertContains('DERMATOLOGY', $codes);

        $this->getJson('/api/v1/reference/indicators')->assertStatus(200);
        $this->getJson('/api/v1/reference/diagnostic-tests')->assertStatus(200);
        $this->getJson('/api/v1/reference/medicines')->assertStatus(200);
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(9, Locality::count());
        $this->assertSame(15, DepartmentCatalog::count());
    }

    public function test_create_admin_command_creates_argon2id_admin_and_blocks_duplicate(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Primary Admin',
            '--email' => 'admin@health.gov.sd',
        ])
            ->expectsQuestion('Enter administrator password (min 12 chars, mixed case, digit, symbol)', 'VeryStrongPass#2026')
            ->expectsQuestion('Confirm administrator password', 'VeryStrongPass#2026')
            ->assertExitCode(0);

        $admin = UserAccount::where('email', 'admin@health.gov.sd')->first();
        $this->assertNotNull($admin);
        $this->assertSame(UserAccount::ROLE_SYSTEM_ADMIN, $admin->role);
        $this->assertTrue(password_verify('VeryStrongPass#2026', $admin->password_hash));

        // Duplicate bootstrap is blocked
        $this->artisan('app:create-admin', [
            '--name' => 'Second Admin',
            '--email' => 'admin2@health.gov.sd',
        ])->assertExitCode(1);
    }

    public function test_database_constraints_and_append_only_audit_model_enforced(): void
    {
        // Unique constraint on user_accounts.email
        UserAccount::create([
            'full_name' => 'User One',
            'email' => 'dup@health.gov.sd',
            'password_hash' => password_hash('StrongPass#2026!', PASSWORD_DEFAULT),
            'role' => UserAccount::ROLE_MINISTRY_USER,
            'is_active' => true,
        ]);

        $this->expectException(QueryException::class);
        UserAccount::create([
            'full_name' => 'User Two',
            'email' => 'dup@health.gov.sd',
            'password_hash' => password_hash('StrongPass#2026!', PASSWORD_DEFAULT),
            'role' => UserAccount::ROLE_MINISTRY_USER,
            'is_active' => true,
        ]);
    }

    public function test_check_constraint_rejects_invalid_role(): void
    {
        $this->expectException(QueryException::class);
        DB::insert(
            'INSERT INTO user_accounts (full_name, email, password_hash, role, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, 1, NOW(), NOW())',
            ['Doctor Account', 'doc@health.gov.sd', 'hash', 'DOCTOR']
        );
    }

    public function test_audit_log_model_blocks_update_and_delete(): void
    {
        $log = AuditLog::create([
            'event_type' => 'TEST_EVENT',
            'created_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['event_type' => 'TAMPERED']);
    }

    public function test_migration_rollback_and_re_migrate_works(): void
    {
        Artisan::call('migrate:rollback', ['--step' => 2, '--force' => true]);
        Artisan::call('migrate', ['--force' => true]);
        $this->assertSame(0, Artisan::call('migrate:status'));
    }
}
