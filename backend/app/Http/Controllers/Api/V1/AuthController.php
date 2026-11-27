<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuthSession;
use App\Models\UserAccount;
use App\Services\AuthSessionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    public function __construct(private readonly AuthSessionService $authSessionService) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
        ]);

        try {
            $result = $this->authSessionService->attemptLogin(
                $validated['email'],
                $validated['password'],
                $request
            );
        } catch (AuthenticationException) {
            return response()->json([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => 'Invalid credentials or inactive account.',
                ],
            ], 401);
        }

        return $this->tokenResponse($result);
    }

    public function refresh(Request $request): JsonResponse
    {
        $cookieName = (string) config('jwt.refresh_cookie_name', 'nh_refresh_token');
        $rawRefreshToken = $request->cookie($cookieName);

        if (! is_string($rawRefreshToken) || trim($rawRefreshToken) === '') {
            return response()->json([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'Missing refresh token cookie.',
                ],
            ], 401);
        }

        try {
            $result = $this->authSessionService->refreshSession($rawRefreshToken, $request);
        } catch (AuthenticationException $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'REFRESH_FAILED',
                    'message' => $e->getMessage(),
                ],
            ], 401)->withCookie($this->expiredRefreshCookie());
        }

        return $this->tokenResponse($result);
    }

    public function logout(Request $request): JsonResponse
    {
        $cookieName = (string) config('jwt.refresh_cookie_name', 'nh_refresh_token');
        $rawRefreshToken = $request->cookie($cookieName);
        /** @var AuthSession|null $activeSession */
        $activeSession = $request->attributes->get('auth_session');

        $this->authSessionService->revokeSession(
            is_string($rawRefreshToken) ? $rawRefreshToken : null,
            $activeSession,
            $request
        );

        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Logged out successfully.',
            ],
        ])->withCookie($this->expiredRefreshCookie());
    }

    public function me(Request $request): JsonResponse
    {
        /** @var UserAccount $user */
        $user = $request->attributes->get('auth_user');

        return response()->json([
            'success' => true,
            'data' => $this->formatUser($user),
        ]);
    }

    private function tokenResponse(array $result): JsonResponse
    {
        /** @var UserAccount $user */
        $user = $result['user'];

        return response()->json([
            'success' => true,
            'data' => [
                'access_token' => $result['access_token'],
                'token_type' => $result['token_type'],
                'expires_in' => $result['expires_in'],
                'csrf_token' => $result['csrf_token'],
                'user' => $this->formatUser($user),
            ],
        ])->withCookie($this->makeRefreshCookie($result['refresh_token']));
    }

    private function formatUser(UserAccount $user): array
    {
        return [
            'id' => $user->id,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    private function makeRefreshCookie(string $rawToken): Cookie
    {
        return cookie(
            name: (string) config('jwt.refresh_cookie_name', 'nh_refresh_token'),
            value: $rawToken,
            minutes: (int) ceil(((int) config('jwt.refresh_ttl_seconds', 604800)) / 60),
            path: '/api/v1/auth',
            domain: null,
            secure: (bool) config('jwt.cookie_secure', false),
            httpOnly: true,
            raw: false,
            sameSite: (string) config('jwt.cookie_same_site', 'Lax')
        );
    }

    private function expiredRefreshCookie(): Cookie
    {
        return cookie(
            name: (string) config('jwt.refresh_cookie_name', 'nh_refresh_token'),
            value: '',
            minutes: -60,
            path: '/api/v1/auth',
            domain: null,
            secure: (bool) config('jwt.cookie_secure', false),
            httpOnly: true,
            raw: false,
            sameSite: (string) config('jwt.cookie_same_site', 'Lax')
        );
    }
}
