<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyCsrfOrOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $origin = $request->headers->get('Origin');
        $allowedOrigins = (array) config('jwt.allowed_origins', []);

        if ($origin !== null && $origin !== '' && ! in_array($origin, $allowedOrigins, true)) {
            return response()->json([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'INVALID_ORIGIN',
                    'message' => 'Request origin is not permitted.',
                ],
            ], 403);
        }

        if ($request->header('X-Requested-With') !== 'XMLHttpRequest' && ! $request->header('X-CSRF-Token')) {
            return response()->json([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'CSRF_VALIDATION_FAILED',
                    'message' => 'Missing required CSRF protection header.',
                ],
            ], 403);
        }

        return $next($request);
    }
}
