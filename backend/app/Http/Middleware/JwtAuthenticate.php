<?php

namespace App\Http\Middleware;

use App\Models\AuthSession;
use App\Models\UserAccount;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwtService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization');
        if (! $authHeader || ! str_starts_with($authHeader, 'Bearer ')) {
            return $this->unauthorized('Missing or malformed Authorization header.');
        }

        $jwt = trim(substr($authHeader, 7));
        if ($jwt === '') {
            return $this->unauthorized('Empty bearer token.');
        }

        try {
            $claims = $this->jwtService->decodeAndValidate($jwt);
        } catch (Throwable) {
            return $this->unauthorized('Invalid or expired access token.');
        }

        $session = AuthSession::where('session_uuid', (string) $claims->sid)
            ->where('jti', (string) $claims->jti)
            ->first();

        if (! $session || $session->isRevoked() || $session->isExpired()) {
            return $this->unauthorized('Session is revoked or expired.');
        }

        $user = UserAccount::find((int) $claims->sub);
        if (! $user || ! $user->is_active || ! in_array($user->role, UserAccount::ALLOWED_ROLES, true)) {
            return $this->unauthorized('User account is inactive or invalid.');
        }

        $request->attributes->set('auth_user', $user);
        $request->attributes->set('auth_session', $session);

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'error' => [
                'code' => 'UNAUTHENTICATED',
                'message' => $message,
            ],
        ], 401);
    }
}
