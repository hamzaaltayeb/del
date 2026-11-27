<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthSession extends Model
{
    protected $table = 'auth_sessions';

    protected $fillable = [
        'session_uuid',
        'user_account_id',
        'refresh_token_hash',
        'csrf_token_hash',
        'jti',
        'user_agent',
        'ip_address',
        'expires_at',
        'revoked_at',
        'revoked_reason',
        'replaced_by_session_id',
    ];

    protected $hidden = [
        'refresh_token_hash',
        'csrf_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'user_account_id');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
