<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    private const FORBIDDEN_KEYS = [
        'password',
        'password_hash',
        'token',
        'access_token',
        'refresh_token',
        'csrf_token',
        'jwt',
        'secret',
        'secret_key',
        'authorization',
        'cookie',
    ];

    public function log(
        string $eventType,
        ?int $actorUserId = null,
        ?string $targetType = null,
        ?string $targetId = null,
        array $metadata = [],
        ?Request $request = null
    ): AuditLog {
        $sanitizedMetadata = $this->sanitize($metadata);

        return AuditLog::create([
            'actor_user_id' => $actorUserId,
            'event_type' => $eventType,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 512) : null,
            'metadata' => empty($sanitizedMetadata) ? null : $sanitizedMetadata,
            'created_at' => now(),
        ]);
    }

    private function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if (in_array($normalizedKey, self::FORBIDDEN_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
