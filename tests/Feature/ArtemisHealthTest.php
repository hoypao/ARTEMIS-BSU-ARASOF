<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArtemisHealthTest extends TestCase
{
    public function test_health_reports_oca_ownership_and_does_not_create_legacy_history(): void
    {
        $before = [DB::table('application_decision_records')->count(), DB::table('admission_appeal_history')->count()];
        Artisan::call('artemis:health', ['--json' => true]);
        $result = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
        $checks = array_column($result['checks'], null, 'check');
        $this->assertSame('pass', $checks['Database connection']['status']);
        $this->assertSame('pass', $checks['Text PDF extraction']['status']);
        $this->assertStringContainsString('The former TAO portal is retired', $checks['Active appeal ownership']['detail']);
        $this->assertSame($before, [DB::table('application_decision_records')->count(), DB::table('admission_appeal_history')->count()]);
    }

    public function test_production_health_rejects_debug_and_insecure_settings(): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => true, 'app.url' => 'http://localhost', 'session.secure' => false]);
        $this->assertSame(1, Artisan::call('artemis:health', ['--json' => true]));
        $checks = array_column(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['checks'], null, 'check');
        $this->assertSame('fail', $checks['Environment']['status']);
    }
}
