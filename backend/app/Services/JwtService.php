<?php

namespace App\Services;

use App\Models\UserAccount;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

class JwtService
{
    private string $secret;

    private string $issuer;

    private string $audience;

    private int $accessTtlSeconds;

    public function __construct()
    {
        $this->secret = (string) config('jwt.secret');
        $this->issuer = (string) config('jwt.issuer', 'nile-health-api');
        $this->audience = (string) config('jwt.audience', 'nile-health-web');
        $this->accessTtlSeconds = max(60, (int) config('jwt.access_ttl_seconds', 900));
    }

    public function issueAccessToken(UserAccount $user, string $sessionUuid, ?string $jti = null): array
    {
        $secret = $this->requireValidSecret();
        $now = time();
        $tokenId = $jti ?? (string) Str::uuid();

        $payload = [
            'iss' => $this->issuer,
            'aud' => $this->audience,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $this->accessTtlSeconds,
            'jti' => $tokenId,
            'sub' => (string) $user->id,
            'sid' => $sessionUuid,
            'role' => $user->role,
        ];

        $token = JWT::encode($payload, $secret, 'HS256');

        return [
            'token' => $token,
            'jti' => $tokenId,
            'expires_in' => $this->accessTtlSeconds,
        ];
    }

    public function decodeAndValidate(string $jwt): object
    {
        $secret = $this->requireValidSecret();

        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new UnexpectedValueException('Malformed JWT structure.');
        }

        $headerJson = base64_decode(strtr($parts[0], '-_', '+/'), true);
        if ($headerJson === false) {
            throw new UnexpectedValueException('Invalid JWT header encoding.');
        }

        $header = json_decode($headerJson, true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'HS256') {
            throw new UnexpectedValueException('Unsupported JWT algorithm.');
        }

        JWT::$leeway = 5;
        $decoded = JWT::decode($jwt, new Key($secret, 'HS256'));

        if (($decoded->iss ?? null) !== $this->issuer) {
            throw new UnexpectedValueException('Invalid JWT issuer.');
        }

        if (($decoded->aud ?? null) !== $this->audience) {
            throw new UnexpectedValueException('Invalid JWT audience.');
        }

        if (empty($decoded->jti) || empty($decoded->sub) || empty($decoded->sid)) {
            throw new UnexpectedValueException('Missing required JWT claims.');
        }

        return $decoded;
    }

    private function requireValidSecret(): string
    {
        if (strlen($this->secret) < 32) {
            throw new RuntimeException('JWT_SECRET must be at least 256 bits (32 bytes).');
        }

        return $this->secret;
    }
}
