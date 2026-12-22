<?php
declare(strict_types=1);

namespace App\Services;

class Encryption
{
    public static function hasKey(): bool
    {
        $key = (string)Config::get('security.secret_key', '');
        $decoded = base64_decode($key, true);
        return $decoded !== false && strlen($decoded) === 32;
    }

    private static function key(): string
    {
        $decoded = base64_decode((string)Config::get('security.secret_key', ''), true);
        if ($decoded === false || strlen($decoded) !== 32) {
            throw new \RuntimeException('Encryption key missing or invalid (32 bytes base64 required).');
        }
        return $decoded;
    }

    public static function encrypt(string $plain): ?string
    {
        if ($plain === '') {
            return null;
        }
        try {
            $iv = random_bytes(12);
            $tag = '';
            $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), 0, $iv, $tag);
            if ($cipher === false) {
                return null;
            }
            return base64_encode(json_encode(['iv' => base64_encode($iv), 'tag' => base64_encode($tag), 'c' => $cipher]));
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function decrypt(?string $blob): ?string
    {
        if ($blob === null || $blob === '') {
            return null;
        }
        try {
            $data = json_decode((string)base64_decode($blob, true), true);
            if (!is_array($data) || !isset($data['iv'], $data['tag'], $data['c'])) {
                return null;
            }
            $plain = openssl_decrypt(
                $data['c'],
                'aes-256-gcm',
                self::key(),
                0,
                base64_decode($data['iv'], true),
                base64_decode($data['tag'], true)
            );
            return $plain === false ? null : $plain;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function mask(?string $secret): string
    {
        if ($secret === null || $secret === '') {
            return '';
        }
        if (mb_strlen($secret) <= 4) {
            return '••••';
        }
        return '••••••••' . mb_substr($secret, -4);
    }
}
