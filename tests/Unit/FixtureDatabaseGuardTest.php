<?php

namespace Tests\Unit;

use App\Support\FixtureDatabaseGuard;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FixtureDatabaseGuardTest extends TestCase
{
    public function test_fixture_seeding_is_permitted_in_an_isolated_test_database(): void
    {
        FixtureDatabaseGuard::assertAllowed('testing', 'artemis_test');
        FixtureDatabaseGuard::assertAllowed('testing', 'artemis_qa_20261020_191241_c07e');
        $this->addToAssertionCount(2);
    }

    public function test_a_live_database_is_rejected_even_when_environment_is_testing(): void
    {
        $this->expectException(RuntimeException::class);
        FixtureDatabaseGuard::assertAllowed('testing', 'artemis_db');
    }

    public function test_a_local_environment_cannot_seed_fixtures(): void
    {
        $this->expectException(RuntimeException::class);
        FixtureDatabaseGuard::assertAllowed('local', 'artemis_test');
    }
}
