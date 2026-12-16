<?php

namespace TechnoSapiens;

/**
 * Time-limited HMAC tokens for Gravity Forms redirect tracking.
 * Pure crypto helpers take an explicit secret so they can be unit-tested without WordPress.
 */
class FormTrackingToken {

    /**
     * Default lifetime for thank-you URL tokens (12 hours).
     */
    public const DEFAULT_TTL_SECONDS = 43200;

    /**
     * Build a token: `{expiry}.{hmac}` where hmac covers `{entryId}|{expiry}`.
     * @param int $entryId
     * @param string $secret
     * @param int|null $expiryUnix
     * @param int|null $nowUnix
     * @return string
     */
    public static function create(int $entryId, string $secret, ?int $expiryUnix = null, ?int $nowUnix = null): string {
        $now = $nowUnix ?? time();
        $expiry = $expiryUnix ?? ($now + self::DEFAULT_TTL_SECONDS);
        $payload = $entryId . '|' . $expiry;
        return $expiry . '.' . hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Verify token for entryId; rejects empty, malformed, wrong signature, or expired tokens.
     * @param int $entryId
     * @param string $token
     * @param string $secret
     * @param int|null $nowUnix
     * @return bool
     */
    public static function verify(int $entryId, string $token, string $secret, ?int $nowUnix = null): bool {
        if ($entryId < 1 || $token === '' || $secret === '') {
            return false;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return false;
        }

        [$expiryRaw, $signature] = $parts;
        if ($expiryRaw === '' || $signature === '' || !ctype_digit($expiryRaw)) {
            return false;
        }

        $expiry = (int)$expiryRaw;
        $now = $nowUnix ?? time();
        if ($expiry < $now) {
            return false;
        }

        $expected = hash_hmac('sha256', $entryId . '|' . $expiry, $secret);
        return hash_equals($expected, $signature);
    }
}
