<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserAccount extends Model
{
    use HasFactory;

    public const ROLE_SYSTEM_ADMIN = 'SYSTEM_ADMIN';

    public const ROLE_MINISTRY_USER = 'MINISTRY_USER';

    public const ALLOWED_ROLES = [
        self::ROLE_SYSTEM_ADMIN,
        self::ROLE_MINISTRY_USER,
    ];

    protected $table = 'user_accounts';

    protected $fillable = [
        'full_name',
        'email',
        'password_hash',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AuthSession::class, 'user_account_id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
