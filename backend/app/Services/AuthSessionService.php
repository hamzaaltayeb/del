<?php

namespace App\Services;

use App\Models\AuthSession;
use App\Models\UserAccount;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthSessionService
{
    public function __construct(
        private readonly JwtService $jwtService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function attemptLogin(string $email, string $password, Request $request): array
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $user = UserAccount::where('email', $normalizedEmail)->first();

        if (! $user || ! password_verify($password, $user->password_hash)) {
            $this->auditLogger->log(
                eventType: 'AUTH_LOGIN_FAILURE',
                actorUserId: $user?->id,
                targetType: 'user_account',
                targetId: $user ? (string) $user->id : null,
                metadata: ['reason' => 'invalid_credentials', 'email' => $normalizedEmail],
                request: $request
            );
            throw new AuthenticationException('Invalid credentials.');
        }

        if (! $user->is_active) {
            $this->auditLogger->log(
                eventType: 'AUTH_LOGIN_FAILURE',
                actorUserId: $user->id,
                targetType: 'user_account',
                targetId: (string) $user->id,
                metadata: ['reason' => 'account_inactive'],
                request: $request
            );
            throw new AuthenticationException('Account is inactive.');
        }

        if (! in_array($user->role, UserAccount::ALLOWED_ROLES, true)) {
            $this->auditLogger->log(
                eventType: 'AUTH_LOGIN_FAILURE',
                actorUserId: $user->id,
                targetType: 'user_account',
                targetId: (string) $user->id,
                metadata: ['reason' => 'invalid_role'],
                request: $request
            );
            throw new AuthenticationException('Account role is not permitted.');
        }

        return DB::transaction(function () use ($user, $request): array {
            $rawRefreshToken = bin2hex(random_bytes(32));
            $rawCsrfToken = bin2hex(random_bytes(24));
            $sessionUuid = (string) Str::uuid();
            $jti = (string) Str::uuid();

            $jwtResult = $this->jwtService->issueAccessToken($user, $sessionUuid, $jti);

            AuthSession::create([
                'session_uuid' => $sessionUuid,
                'user_account_id' => $user->id,
                'refresh_token_hash' => hash('sha256', $rawRefreshToken),
                'csrf_token_hash' => hash('sha256', $rawCsrfToken),
                'jti' => $jti,
                'user_agent' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 512) : null,
                'ip_address' => $request->ip(),
                'expires_at' => now()->addSeconds((int) config('jwt.refresh_ttl_seconds', 604800)),
            ]);

            $user->forceFill(['last_login_at' => now()])->save();

            $this->auditLogger->log(
                eventType: 'AUTH_LOGIN_SUCCESS',
                actorUserId: $user->id,
                targetType: 'auth_session',
                targetId: $sessionUuid,
                metadata: ['role' => $user->role],
                request: $request
            );

            return [
                'access_token' => $jwtResult['token'],
                'token_type' => 'Bearer',
                'expires_in' => $jwtResult['expires_in'],
                'csrf_token' => $rawCsrfToken,
                'refresh_token' => $rawRefreshToken,
                'user' => $user->fresh(),
            ];
        });
    }

    public function refreshSession(string $rawRefreshToken, Request $request): array
    {
        $tokenHash = hash('sha256', $rawRefreshToken);

        $outcome = DB::transaction(function () use ($tokenHash, $request): array {
            /** @var AuthSession|null $session */
            $session = AuthSession::where('refresh_token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (! $session) {
                return ['error' => 'Invalid refresh session.'];
            }

            if ($session->isRevoked()) {
                // Reuse of a revoked refresh token triggers family revocation.
                // Return failure state so the transaction commits the revocation & audit log
                // before AuthenticationException is thrown below.
                AuthSession::where('user_account_id', $session->user_account_id)
                    ->whereNull('revoked_at')
                    ->update([
                        'revoked_at' => now(),
                        'revoked_reason' => 'refresh_token_reuse_detected',
                    ]);

                $this->auditLogger->log(
                    eventType: 'AUTH_REFRESH_REUSE_DETECTED',
                    actorUserId: $session->user_account_id,
                    targetType: 'auth_session',
                    targetId: $session->session_uuid,
                    metadata: ['previous_revoked_reason' => $session->revoked_reason],
                    request: $request
                );

                return ['error' => 'Refresh token reuse detected. Session family revoked.'];
            }

            if ($session->isExpired()) {
                $session->update([
                    'revoked_at' => now(),
                    'revoked_reason' => 'expired',
                ]);

                return ['error' => 'Refresh session expired.'];
            }

            /** @var UserAccount|null $user */
            $user = UserAccount::find($session->user_account_id);
            if (! $user || ! $user->is_active) {
                $session->update([
                    'revoked_at' => now(),
                    'revoked_reason' => 'account_inactive',
                ]);

                return ['error' => 'Account is inactive.'];
            }

            $newRawRefreshToken = bin2hex(random_bytes(32));
            $newRawCsrfToken = bin2hex(random_bytes(24));
            $newSessionUuid = (string) Str::uuid();
            $newJti = (string) Str::uuid();

            $jwtResult = $this->jwtService->issueAccessToken($user, $newSessionUuid, $newJti);

            $newSession = AuthSession::create([
                'session_uuid' => $newSessionUuid,
                'user_account_id' => $user->id,
                'refresh_token_hash' => hash('sha256', $newRawRefreshToken),
                'csrf_token_hash' => hash('sha256', $newRawCsrfToken),
                'jti' => $newJti,
                'user_agent' => $request->userAgent() ? substr((string) $request->userAgent(), 0, 512) : null,
                'ip_address' => $request->ip(),
                'expires_at' => now()->addSeconds((int) config('jwt.refresh_ttl_seconds', 604800)),
            ]);

            $session->update([
                'revoked_at' => now(),
                'revoked_reason' => 'rotated',
                'replaced_by_session_id' => $newSession->id,
            ]);

            return [
                'access_token' => $jwtResult['token'],
                'token_type' => 'Bearer',
                'expires_in' => $jwtResult['expires_in'],
                'csrf_token' => $newRawCsrfToken,
                'refresh_token' => $newRawRefreshToken,
                'user' => $user,
            ];
        });

        if (isset($outcome['error'])) {
            throw new AuthenticationException((string) $outcome['error']);
        }

        return $outcome;
    }

    public function revokeSession(?string $rawRefreshToken, ?AuthSession $activeSession, Request $request): void
    {
        $session = $activeSession;

        if (! $session && $rawRefreshToken) {
            $session = AuthSession::where('refresh_token_hash', hash('sha256', $rawRefreshToken))->first();
        }

        if ($session && ! $session->isRevoked()) {
            $session->update([
                'revoked_at' => now(),
                'revoked_reason' => 'logout',
            ]);

            $this->auditLogger->log(
                eventType: 'AUTH_LOGOUT',
                actorUserId: $session->user_account_id,
                targetType: 'auth_session',
                targetId: $session->session_uuid,
                request: $request
            );
        }
    }
}
