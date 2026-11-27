<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\AuthSession;
use App\Models\UserAccount;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private string $strongPassword = 'StrongMinistryPassword#2026';

    private function createUser(string $role = UserAccount::ROLE_MINISTRY_USER, bool $active = true): UserAccount
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

        return UserAccount::create([
            'full_name' => 'Test User',
            'email' => strtolower(Str::random(8)).'@health.gov.sd',
            'password_hash' => password_hash($this->strongPassword, $algo),
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    public function test_login_success_issues_hs256_jwt_and_httponly_refresh_cookie_and_audits(): void
    {
        $user = $this->createUser(UserAccount::ROLE_SYSTEM_ADMIN);

        $response = $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
        ])->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $this->strongPassword,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.user.role', UserAccount::ROLE_SYSTEM_ADMIN)
            ->assertCookie('nh_refresh_token');

        $accessToken = $response->json('data.access_token');
        $this->assertNotEmpty($accessToken);

        $meResponse = $this->withHeaders([
            'Authorization' => "Bearer {$accessToken}",
        ])->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('data.email', $user->email);

        $audit = AuditLog::where('event_type', 'AUTH_LOGIN_SUCCESS')->first();
        $this->assertNotNull($audit);
        $this->assertSame($user->id, $audit->actor_user_id);
        $this->assertStringNotContainsString($this->strongPassword, json_encode($audit->metadata));
        $this->assertStringNotContainsString($accessToken, json_encode($audit->metadata));
    }

    public function test_login_failure_and_inactive_account_rejection(): void
    {
        $activeUser = $this->createUser(UserAccount::ROLE_MINISTRY_USER, true);
        $inactiveUser = $this->createUser(UserAccount::ROLE_MINISTRY_USER, false);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $activeUser->email,
                'password' => 'WrongPassword#2026',
            ])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $inactiveUser->email,
                'password' => $this->strongPassword,
            ])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');

        $this->assertSame(2, AuditLog::where('event_type', 'AUTH_LOGIN_FAILURE')->count());
    }

    public function test_jwt_rejects_invalid_algorithm_signature_expiry_issuer_and_audience(): void
    {
        $user = $this->createUser(UserAccount::ROLE_MINISTRY_USER);

        $login = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => $this->strongPassword,
            ]);

        /** @var AuthSession $session */
        $session = AuthSession::where('user_account_id', $user->id)->firstOrFail();
        $secret = (string) config('jwt.secret');
        $now = time();

        // 1. alg: none
        $noneHeader = rtrim(strtr(base64_encode(json_encode(['alg' => 'none', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode(json_encode([
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 600,
            'jti' => $session->jti,
            'sub' => (string) $user->id,
            'sid' => $session->session_uuid,
        ])), '+/', '-_'), '=');
        $this->withHeaders(['Authorization' => "Bearer {$noneHeader}.{$payload}."])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // 2. Invalid signature
        $badSigJwt = JWT::encode([
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 600,
            'jti' => $session->jti,
            'sub' => (string) $user->id,
            'sid' => $session->session_uuid,
        ], 'wrong-secret-key-at-least-32-bytes-long-here', 'HS256');
        $this->withHeaders(['Authorization' => "Bearer {$badSigJwt}"])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // 3. Expired token
        $expiredJwt = JWT::encode([
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'iat' => $now - 1200,
            'nbf' => $now - 1200,
            'exp' => $now - 60,
            'jti' => $session->jti,
            'sub' => (string) $user->id,
            'sid' => $session->session_uuid,
        ], $secret, 'HS256');
        $this->withHeaders(['Authorization' => "Bearer {$expiredJwt}"])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // 4. Invalid issuer
        $badIssJwt = JWT::encode([
            'iss' => 'evil-issuer',
            'aud' => config('jwt.audience'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 600,
            'jti' => $session->jti,
            'sub' => (string) $user->id,
            'sid' => $session->session_uuid,
        ], $secret, 'HS256');
        $this->withHeaders(['Authorization' => "Bearer {$badIssJwt}"])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // 5. Invalid audience
        $badAudJwt = JWT::encode([
            'iss' => config('jwt.issuer'),
            'aud' => 'wrong-audience',
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 600,
            'jti' => $session->jti,
            'sub' => (string) $user->id,
            'sid' => $session->session_uuid,
        ], $secret, 'HS256');
        $this->withHeaders(['Authorization' => "Bearer {$badAudJwt}"])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_refresh_token_rotation_reuse_detection_and_logout_revocation(): void
    {
        $user = $this->createUser(UserAccount::ROLE_MINISTRY_USER);

        $loginResponse = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => $this->strongPassword,
            ]);

        $firstRefreshCookie = $loginResponse->getCookie('nh_refresh_token', false);
        $this->assertNotNull($firstRefreshCookie);
        $firstRawToken = (string) $firstRefreshCookie->getValue();

        // Rotate once
        $refreshResponse = $this->withCredentials()
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->withUnencryptedCookie('nh_refresh_token', $firstRawToken)
            ->postJson('/api/v1/auth/refresh');

        $refreshResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $secondRefreshCookie = $refreshResponse->getCookie('nh_refresh_token', false);
        $this->assertNotNull($secondRefreshCookie);
        $secondRawToken = (string) $secondRefreshCookie->getValue();
        $secondAccessToken = (string) $refreshResponse->json('data.access_token');
        $this->assertNotSame($firstRawToken, $secondRawToken);

        // Reuse the first (already rotated) refresh token -> triggers reuse detection & revokes family!
        $this->withCredentials()
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->withUnencryptedCookie('nh_refresh_token', $firstRawToken)
            ->postJson('/api/v1/auth/refresh')
            ->assertStatus(401);

        $this->assertNotNull(
            AuditLog::where('event_type', 'AUTH_REFRESH_REUSE_DETECTED')->first()
        );

        // Second token should also be revoked now!
        $this->withHeaders(['Authorization' => "Bearer {$secondAccessToken}"])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Fresh login then logout revocation test
        $login2 = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => $this->strongPassword,
            ]);
        $access2 = (string) $login2->json('data.access_token');
        $refresh2 = (string) $login2->getCookie('nh_refresh_token', false)?->getValue();

        $this->withHeaders([
            'Authorization' => "Bearer {$access2}",
            'X-Requested-With' => 'XMLHttpRequest',
        ])->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $this->withHeaders(['Authorization' => "Bearer {$access2}"])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        $this->withCredentials()
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->withUnencryptedCookie('nh_refresh_token', $refresh2)
            ->postJson('/api/v1/auth/refresh')
            ->assertStatus(401);

        $this->assertNotNull(AuditLog::where('event_type', 'AUTH_LOGOUT')->first());
    }

    public function test_rbac_enforces_system_admin_and_rejects_unauthenticated_requests(): void
    {
        $ministryUser = $this->createUser(UserAccount::ROLE_MINISTRY_USER);
        $adminUser = $this->createUser(UserAccount::ROLE_SYSTEM_ADMIN);

        // Unauthenticated
        $this->getJson('/api/v1/admin/audit-logs')->assertStatus(401);
        $this->getJson('/api/v1/auth/me')->assertStatus(401);

        // MINISTRY_USER denied on admin route
        $ministryLogin = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $ministryUser->email,
                'password' => $this->strongPassword,
            ]);
        $ministryJwt = (string) $ministryLogin->json('data.access_token');

        $this->withHeaders(['Authorization' => "Bearer {$ministryJwt}"])
            ->getJson('/api/v1/admin/audit-logs')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        // SYSTEM_ADMIN allowed
        $adminLogin = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => $adminUser->email,
                'password' => $this->strongPassword,
            ]);
        $adminJwt = (string) $adminLogin->json('data.access_token');

        $this->withHeaders(['Authorization' => "Bearer {$adminJwt}"])
            ->getJson('/api/v1/admin/audit-logs')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_login_rate_limiting_returns_429(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->postJson('/api/v1/auth/login', [
                    'email' => 'rate@health.gov.sd',
                    'password' => $this->strongPassword,
                ])
                ->assertStatus(401);
        }

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'rate@health.gov.sd',
                'password' => $this->strongPassword,
            ])
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED');
    }
}
