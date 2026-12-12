<?php

namespace App\Support;

final class StudentSrCode
{
    public const PATTERN = '[0-9]{2}-[0-9]{4,10}';
    public const CENTURY = 2000;
    public const VALID_YEARS = 4;

    public static function expiryYear(?string $code): ?int
    {
        if (!preg_match('/\A'.self::PATTERN.'\z/D', $code ?? '')) {
            return null;
        }

        return self::CENTURY + (int) substr($code, 0, 2) + self::VALID_YEARS;
    }
}
