<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_accounts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('full_name', 150);
            $table->string('email', 190)->unique();
            $table->string('password_hash', 255);
            $table->string('role', 30);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->index(['role', 'is_active'], 'idx_user_accounts_role_active');
        });

        DB::statement(
            "ALTER TABLE user_accounts ADD CONSTRAINT chk_user_accounts_role CHECK (role IN ('SYSTEM_ADMIN', 'MINISTRY_USER'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('user_accounts');
    }
};
