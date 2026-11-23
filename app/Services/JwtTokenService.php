<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use UnexpectedValueException;

final class JwtTokenService
{
    private const ALGORITHM = 'HS256';

    private const REVOCATION_PREFIX = 'jwt:revoked:';

    /** @return array{access_token: string, token_type: string, expires_in: int} */
    public function issue(int $userId): array
    {
        $now = time();
        $expiresIn = (int) config('jwt.ttl', 3600);
        $payload = [
            'iss' => (string) config('app.url'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $expiresIn,
            'sub' => (string) $userId,
            'jti' => (string) Str::uuid(),
        ];

        return [
            'access_token' => JWT::encode($payload, $this->secret(), self::ALGORITHM),
            'token_type' => 'Bearer',
            'expires_in' => $expiresIn,
        ];
    }

    public function decode(string $token): object
    {
        $payload = JWT::decode($token, new Key($this->secret(), self::ALGORITHM));

        if (! isset($payload->sub, $payload->jti, $payload->exp)) {
            throw new UnexpectedValueException('The token is missing required claims.');
        }

        if (Cache::has(self::REVOCATION_PREFIX.$payload->jti)) {
            throw new UnexpectedValueException('The token has been revoked.');
        }

        return $payload;
    }

    public function revoke(object $payload): void
    {
        if (! isset($payload->jti, $payload->exp)) {
            return;
        }

        $expiresAt = CarbonImmutable::createFromTimestamp((int) $payload->exp);

        if ($expiresAt->isPast()) {
            return;
        }

        Cache::put(self::REVOCATION_PREFIX.$payload->jti, true, $expiresAt);
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if ($secret === '') {
            throw new \RuntimeException('Set JWT_SECRET or APP_KEY before using JWT authentication.');
        }

        if (str_starts_with($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $secret;
    }
}
