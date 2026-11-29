<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ConfigureDbPrivilegesCommand extends Command
{
    protected $signature = 'app:configure-db-privileges
                            {--user=nile_health_app : Runtime MySQL username}
                            {--host=% : Runtime MySQL host}';

    protected $description = 'Enforce MySQL least-privilege grants for the runtime application user (append-only audit_logs)';

    public function handle(): int
    {
        $database = (string) config('database.connections.mysql.database');
        $user = preg_replace('/[^A-Za-z0-9_]/', '', (string) $this->option('user'));
        $host = (string) $this->option('host');

        if ($database === '' || $user === '') {
            $this->error('Database name and runtime user are required.');

            return self::FAILURE;
        }

        $tables = DB::select(
            'SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_type = ?',
            [$database, 'BASE TABLE']
        );

        DB::statement("REVOKE ALL PRIVILEGES, GRANT OPTION FROM '{$user}'@'{$host}'");

        $appendOnlyTables = ['audit_logs', 'stock_ledger_entries', 'oxygen_cylinder_movements'];

        foreach ($tables as $row) {
            $tableName = $row->table_name ?? $row->TABLE_NAME;
            if (in_array($tableName, $appendOnlyTables, true)) {
                DB::statement(
                    "GRANT SELECT, INSERT ON `{$database}`.`{$tableName}` TO '{$user}'@'{$host}'"
                );
            } else {
                DB::statement(
                    "GRANT SELECT, INSERT, UPDATE, DELETE ON `{$database}`.`{$tableName}` TO '{$user}'@'{$host}'"
                );
            }
        }

        DB::statement('FLUSH PRIVILEGES');
        $this->info("Least-privilege grants applied to '{$user}'@'{$host}' on `{$database}`.");

        return self::SUCCESS;
    }
}
