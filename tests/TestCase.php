<?php

namespace Tests;

use App\Support\FixtureDatabaseGuard;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        if (str_starts_with(static::class, 'Tests\\Feature\\')) {
            FixtureDatabaseGuard::ensure();
        }

        return $app;
    }
}
