<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_sessions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->char('session_uuid', 36)->unique();
            $table->foreignId('user_account_id')
                ->constrained('user_accounts')
                ->cascadeOnDelete();
            $table->char('refresh_token_hash', 64)->unique();
            $table->char('csrf_token_hash', 64);
            $table->char('jti', 36)->index();
            $table->string('user_agent', 512)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->string('revoked_reason', 100)->nullable();
            $table->foreignId('replaced_by_session_id')
                ->nullable()
                ->constrained('auth_sessions')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['user_account_id', 'revoked_at'], 'idx_auth_sessions_user_revoked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_sessions');
    }
};
