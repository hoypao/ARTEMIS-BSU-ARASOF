<?php

namespace App\Support;

final class StudentSrCode
{
    public const PATTERN = '[0-9]{2}-[0-9]{4,10}';
    public const CENTURY = 2000;
    public const VALID_YEARS = 4;

    /** Only reserved demo aliases can enter the archive without graduation. */
    public static function archivedDemoIds(): array
    {
        return array_values(array_filter(
            config('artemis.archived_rpag_demo_ids', []),
            static fn ($code) => is_string($code) && preg_match('/\ATEST-RPAG-[0-9]+\z/', $code),
        ));
    }

    public static function expiryYear(?string $code): ?int
    {
        if (!preg_match('/\A'.self::PATTERN.'\z/D', $code ?? '')) {
            return null;
        }

        return self::CENTURY + (int) substr($code, 0, 2) + self::VALID_YEARS;
    }
}
