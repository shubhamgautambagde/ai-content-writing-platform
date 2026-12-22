<?php
declare(strict_types=1);

namespace Tests;

use App\Services\Db;
use App\Services\Encryption;
use App\Services\Markdown;
use App\Services\Audit;
use App\Services\Auth;

class SecurityTest extends TestCase
{
    public function testEncryptionRoundTripAndMaskingNeverExposesPlaintext(): void
    {
        $secret = 'sk-live-9f2cEXAMPLEsecretValue42';
        $blob = Encryption::encrypt($secret);
        $this->assertTrue($blob !== null && $blob !== '', 'ciphertext produced');
        $this->assertTrue(!str_contains((string)$blob, $secret), 'ciphertext must not contain plaintext');
        $this->assertEqual($secret, Encryption::decrypt($blob));

        $masked = Encryption::mask($secret);
        $this->assertTrue(!str_contains($masked, 'EXAMPLEsecret'), 'masked value hides the middle');
        $this->assertTrue(str_ends_with($masked, '42'), 'masked value keeps last characters');
    }

    public function testMarkdownEscapesRawHtml(): void
    {
        $html = Markdown::toHtml('<script>alert(1)</script><img src=x onerror=alert(2)>');
        $this->assertTrue(!str_contains(strtolower($html), '<script>'), 'raw script tag must be escaped');
        $this->assertTrue(str_contains($html, '&lt;script&gt;'), 'script tag appears entity-escaped');
    }

    public function testPasswordPolicyRejectsWeakAndAcceptsStrong(): void
    {
        $weak = Auth::validatePassword('short1');
        $this->assertTrue(count($weak) > 0, 'short password rejected');
        $weakNoDigit = Auth::validatePassword('allletterslongenough');
        $this->assertTrue(count($weakNoDigit) > 0, 'password without digit rejected');
        $strong = Auth::validatePassword('Correct-Horse-Battery-123');
        $this->assertEqual(0, count($strong), 'strong password accepted');
    }

    public function testAuditLogRedactsSecrets(): void
    {
        $this->truncate();
        $secret = 'sk-redacted-token-ABC123XYZ';
        Audit::log('test.login', 'user', null, ['api_key' => $secret, 'note' => 'visible note']);
        $row = Db::one('SELECT detail_json FROM audit_logs ORDER BY id DESC LIMIT 1');
        $this->assertTrue($row !== null, 'audit row written');
        $this->assertTrue(!str_contains((string)$row['detail_json'], $secret), 'secret token must not reach the log row');
        $this->assertTrue(str_contains((string)$row['detail_json'], 'visible note'), 'non-secret detail preserved');
    }
}
