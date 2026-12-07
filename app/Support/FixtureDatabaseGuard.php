<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class FixtureDatabaseGuard
{
    public static function ensure(): void
    {
        self::assertAllowed(app()->environment(), DB::connection()->getDatabaseName());
    }

    public static function assertAllowed(string $environment, string $database): void
    {
        if ($environment !== 'testing' || !preg_match('/(?:^|_)(?:test|qa)(?:_|$)/i', $database)) {
            throw new RuntimeException('Demo and workflow fixtures may only be seeded into an isolated test or QA database in the testing environment.');
        }
    }
}
