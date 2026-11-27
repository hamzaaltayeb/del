<?php

namespace App\Console\Commands;

use App\Models\UserAccount;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
                            {--name= : Full name of the system administrator}
                            {--email= : Email address of the system administrator}';

    protected $description = 'Bootstrap the initial SYSTEM_ADMIN account with interactive password entry';

    public function handle(AuditLogger $auditLogger): int
    {
        if (UserAccount::where('role', UserAccount::ROLE_SYSTEM_ADMIN)->exists()) {
            $this->error('A SYSTEM_ADMIN account already exists. Duplicate bootstrap is blocked.');

            return self::FAILURE;
        }

        $fullName = trim((string) ($this->option('name') ?: $this->ask('Administrator full name')));
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email address'))));

        if ($fullName === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Valid full name and email address are required.');

            return self::FAILURE;
        }

        if (UserAccount::where('email', $email)->exists()) {
            $this->error('An account with that email address already exists.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Enter administrator password (min 12 chars, mixed case, digit, symbol)');
        $confirm = (string) $this->secret('Confirm administrator password');

        if ($password !== $confirm) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        if (! $this->isStrongPassword($password)) {
            $this->error('Password does not meet strength requirements (min 12 chars, upper, lower, digit, symbol).');

            return self::FAILURE;
        }

        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $passwordHash = password_hash($password, $algo);

        $admin = DB::transaction(function () use ($fullName, $email, $passwordHash, $auditLogger): UserAccount {
            $user = UserAccount::create([
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => UserAccount::ROLE_SYSTEM_ADMIN,
                'is_active' => true,
            ]);

            $auditLogger->log(
                eventType: 'USER_ACCOUNT_CREATED',
                actorUserId: $user->id,
                targetType: 'user_account',
                targetId: (string) $user->id,
                metadata: [
                    'role' => UserAccount::ROLE_SYSTEM_ADMIN,
                    'source' => 'app:create-admin',
                ]
            );

            return $user;
        });

        $this->info("System administrator account created (ID: {$admin->id}, Role: {$admin->role}).");

        return self::SUCCESS;
    }

    private function isStrongPassword(string $password): bool
    {
        if (strlen($password) < 12) {
            return false;
        }

        return (bool) preg_match('/[A-Z]/', $password)
            && (bool) preg_match('/[a-z]/', $password)
            && (bool) preg_match('/[0-9]/', $password)
            && (bool) preg_match('/[^A-Za-z0-9]/', $password);
    }
}
