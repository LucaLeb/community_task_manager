<?php
/**
 * JwtService - JSON Web Token generation and validation
 * Uses HS256 (HMAC-SHA256) without external dependencies
 */

declare(strict_types=1);

namespace App\Core\Auth;

class JwtService
{
    private string $secret;
    private int $expirationTime;

    public function __construct(string $secret, int $expirationTime = 86400)
    {
        if (empty($secret) || strlen($secret) < 32) {
            throw new \InvalidArgumentException('JWT secret must be at least 32 characters');
        }

        $this->secret = $secret;
        $this->expirationTime = $expirationTime; // Default: 24 hours
    }

    /**
     * Generate JWT token for user
     */
    public function generate(array $payload): string
    {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        $issuedAt = time();
        $expiresAt = $issuedAt + $this->expirationTime;

        $claims = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expiresAt,
        ]);

        // Encode header and payload
        $headerEncoded = $this->base64UrlEncode(json_encode($header));
        $payloadEncoded = $this->base64UrlEncode(json_encode($claims));

        // Create signature
        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', "$headerEncoded.$payloadEncoded", $this->secret, true)
        );

        return "$headerEncoded.$payloadEncoded.$signature";
    }

    /**
     * Validate and decode JWT token
     *
     * @return array|null Returns payload if valid, null if invalid
     */
    public function validate(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$headerEncoded, $payloadEncoded, $signature] = $parts;

        // Verify signature
        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', "$headerEncoded.$payloadEncoded", $this->secret, true)
        );

        if (!hash_equals($expectedSignature, $signature)) {
            return null; // Invalid signature
        }

        // Decode payload
        $payload = json_decode($this->base64UrlDecode($payloadEncoded), true);

        if (!$payload) {
            return null; // Invalid JSON
        }

        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null; // Token expired
        }

        return $payload;
    }

    /**
     * Extract user ID from token
     */
    public function getUserId(string $token): ?int
    {
        $payload = $this->validate($token);
        return $payload['user_id'] ?? null;
    }

    /**
     * Check if token is expired
     */
    public function isExpired(string $token): bool
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return true;
        }

        $payload = json_decode($this->base64UrlDecode($parts[1]), true);
        if (!$payload || !isset($payload['exp'])) {
            return true;
        }

        return $payload['exp'] < time();
    }

    /**
     * Base64 URL-safe encode
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL-safe decode
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Get expiration time in seconds
     */
    public function getExpirationTime(): int
    {
        return $this->expirationTime;
    }
}
