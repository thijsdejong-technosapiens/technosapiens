<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use TechnoSapiens\FormTrackingToken;

require_once dirname(__DIR__) . '/public/wp-content/themes/technosapiens/inc/app/integrations/FormTrackingToken.php';

/**
 * Unit tests for HMAC thank-you tokens (expiry + signature).
 */
final class FormTrackingTokenTest extends TestCase {

    private const SECRET = 'test-auth-salt';

    public function testCreateAndVerifyValidToken(): void {
        $now = 1_700_000_000;
        $token = FormTrackingToken::create(42, self::SECRET, $now + 3600, $now);

        $this->assertTrue(FormTrackingToken::verify(42, $token, self::SECRET, $now));
    }

    public function testVerifyRejectsExpiredToken(): void {
        $now = 1_700_000_000;
        $token = FormTrackingToken::create(42, self::SECRET, $now + 60, $now);

        $this->assertFalse(FormTrackingToken::verify(42, $token, self::SECRET, $now + 61));
    }

    public function testVerifyRejectsWrongEntryId(): void {
        $now = 1_700_000_000;
        $token = FormTrackingToken::create(42, self::SECRET, $now + 3600, $now);

        $this->assertFalse(FormTrackingToken::verify(43, $token, self::SECRET, $now));
    }

    public function testVerifyRejectsTamperedSignature(): void {
        $now = 1_700_000_000;
        $token = FormTrackingToken::create(42, self::SECRET, $now + 3600, $now);
        $parts = explode('.', $token, 2);
        $tampered = $parts[0] . '.' . str_repeat('a', strlen($parts[1]));

        $this->assertFalse(FormTrackingToken::verify(42, $tampered, self::SECRET, $now));
    }

    public function testVerifyRejectsEmptyOrMalformed(): void {
        $this->assertFalse(FormTrackingToken::verify(42, '', self::SECRET));
        $this->assertFalse(FormTrackingToken::verify(42, 'not-a-token', self::SECRET));
        $this->assertFalse(FormTrackingToken::verify(0, '1.abc', self::SECRET));
        $this->assertFalse(FormTrackingToken::verify(42, '1.abc', ''));
    }
}
