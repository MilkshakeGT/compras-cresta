<?php
declare(strict_types=1);

final class CsrfProtection
{
    private const KEY = 'cresta_csrf';

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new LogicException('Active session required');
        }
        if (!isset($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function validate(mixed $token): bool
    {
        return session_status() === PHP_SESSION_ACTIVE
            && is_string($token)
            && is_string($_SESSION[self::KEY] ?? null)
            && hash_equals($_SESSION[self::KEY], $token);
    }
}
