<?php

namespace App\Http\Controllers;

use App\Models\UserAccount;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class Controller
{
    protected function authUser(Request $request): UserAccount
    {
        /** @var UserAccount|null $user */
        $user = $request->attributes->get('auth_user');
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        return $user;
    }

    /**
     * Authorize an ability against the stateless JWT user via Laravel Gate/Policies.
     */
    protected function authorizeUser(Request $request, string $ability, mixed $arguments = []): void
    {
        Gate::forUser($this->authUser($request))->authorize($ability, $arguments);
    }

    protected function successResponse(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
        ], $status);
    }

    protected function paginatedResponse(LengthAwarePaginator $paginator, ?callable $mapper = null): JsonResponse
    {
        $items = $paginator->items();
        if ($mapper !== null) {
            $items = array_map($mapper, $items);
        }

        return response()->json([
            'success' => true,
            'data' => array_values($items),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    protected function errorResponse(
        string $code,
        string $message,
        int $status,
        ?array $details = null
    ): JsonResponse {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json([
            'success' => false,
            'data' => null,
            'error' => $error,
        ], $status);
    }

    protected function perPage(Request $request, int $default = 15, int $max = 100): int
    {
        return min($max, max(1, (int) $request->query('per_page', $default)));
    }

    /**
     * Ensure a nested child resource belongs to the parent facility (prevents IDOR/BOLA).
     */
    protected function assertBelongsToFacility(int $resourceFacilityId, int $facilityId): void
    {
        if ($resourceFacilityId !== $facilityId) {
            throw new NotFoundHttpException('The requested resource was not found for this facility.');
        }
    }
}
