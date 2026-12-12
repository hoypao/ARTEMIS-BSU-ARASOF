<?php

namespace Tests\Feature;

use App\Support\CulturalProgramReference;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CulturalProgramsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertMatchesRegularExpression('/(?:^|_)(?:test|qa)(?:_|$)/i', DB::connection()->getDatabaseName());
        $this->artisan('artemis:import-cultural-programs', ['--apply' => true])->assertExitCode(0);
    }

    private function user(string $role = 'student'): array
    {
        return (array) DB::table('users')->where('role', $role)->first();
    }

    public function test_published_catalogue_identifies_source_and_pending_schedule_without_publishing_interested_students(): void
    {
        $response = $this->get('/events');
        $response->assertOk()->assertSeeText('Training dates and venues are announced by OCA once confirmed.')
            ->assertSeeText('HULMAHAN')
            ->assertSeeText('Sign in to express interest');
        $response->assertViewHas('culturalPrograms', fn ($programs) => count($programs) === 5
            && array_column($programs, 'title') === ['Music', 'Dance', 'Theater', 'Film', 'Visual Arts']);
        foreach (CulturalProgramReference::all() as $program) {
            $response->assertSeeText($program['description']);
        }
        $this->assertSame(5, DB::table('cultural_programs')->where('source_sha256', CulturalProgramReference::SHA256)->count());
        $eventsBefore = DB::table('events')->count();
        $this->artisan('artemis:import-cultural-programs', ['--apply' => true])->assertExitCode(0);
        $this->assertSame(5, DB::table('cultural_programs')->count());
        $this->assertSame($eventsBefore, DB::table('events')->count());
    }

    public function test_student_can_save_withdraw_and_rejoin_without_creating_participation_or_benefits(): void
    {
        $student = $this->user();
        $other = (array) DB::table('users')->where('role', 'student')->where('user_id', '!=', $student['user_id'])->first();
        $programId = DB::table('cultural_programs')->value('program_id');
        $before = [];
        foreach (['events', 'event_attendance', 'applications', 'benefit_records', 'performer_profiles'] as $table) $before[$table] = DB::table($table)->count();
        $payload = ['program_id' => $programId, 'action' => 'interested'];
        $this->withSession(['user' => $student])->post('/programs/interest', $payload)
            ->assertRedirect(route('events', ['focus' => 'programs']))->assertSessionHas('program_status');
        $this->postJson('/programs/interest', $payload)->assertOk()->assertJsonPath('success', true);
        $this->assertSame(1, DB::table('cultural_program_interests')->where('user_id', $student['user_id'])->where('program_id', $programId)->count());
        $this->withSession(['user' => $other])->postJson('/programs/interest', ['program_id' => $programId, 'action' => 'withdraw', 'user_id' => $student['user_id']])->assertOk();
        $this->assertDatabaseHas('cultural_program_interests', ['user_id' => $student['user_id'], 'program_id' => $programId, 'status' => 'Interested']);
        $this->withSession(['user' => $student])->get('/events')->assertSeeText('Interest saved')->assertSeeText('Withdraw interest');
        $this->postJson('/programs/interest', ['program_id' => $programId, 'action' => 'withdraw'])->assertOk();
        $this->assertDatabaseHas('cultural_program_interests', ['user_id' => $student['user_id'], 'program_id' => $programId, 'status' => 'Withdrawn']);
        $this->postJson('/programs/interest', $payload)->assertOk();
        foreach ($before as $table => $count) $this->assertSame($count, DB::table($table)->count(), $table.' must not be changed by program interest');
    }

    public function test_access_and_program_status_are_checked_on_the_server(): void
    {
        $programId = DB::table('cultural_programs')->value('program_id');
        $payload = ['program_id' => $programId, 'action' => 'interested'];
        $this->post('/programs/interest', $payload)->assertRedirect(route('login'));
        $this->withSession(['user' => $this->user('admin')])->post('/programs/interest', $payload)->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseCount('cultural_program_interests', 0);
        $this->withSession(['user' => $this->user()])->postJson('/programs/interest', ['program_id' => $programId, 'action' => 'attended'])->assertUnprocessable();
        $this->postJson('/programs/interest', ['program_id' => 2147483647, 'action' => 'interested'])->assertNotFound();
        DB::table('cultural_programs')->where('program_id', $programId)->update(['is_active' => false]);
        $this->postJson('/programs/interest', $payload)->assertStatus(409);
        $this->assertDatabaseCount('cultural_program_interests', 0);
    }

    public function test_oca_can_review_interest_while_public_pages_do_not_expose_the_student_list(): void
    {
        $student = $this->user();
        $programId = DB::table('cultural_programs')->value('program_id');
        $this->withSession(['user' => $this->user('admin')])->get('/admin/dashboard')->assertOk()
            ->assertDontSeeText('Student expressions of interest');
        $this->withSession(['user' => $student])->postJson('/programs/interest', ['program_id' => $programId, 'action' => 'interested'])->assertOk();
        $this->withSession(['user' => $this->user('admin')])->get('/admin/dashboard')->assertOk()
            ->assertSeeText('Student expressions of interest')
            ->assertViewHas('programInterests', fn ($rows) => count($rows) === 1 && $rows[0]['id_number'] === $student['id_number']);
        $this->flushSession();
        $this->get('/events')->assertOk()->assertDontSee('Student expressions of interest')->assertDontSee($student['id_number']);
    }

    public function test_long_announcements_offer_a_short_preview_and_preserve_the_complete_escaped_notice(): void
    {
        $content = str_repeat('Review the published training information. ', 12).'Source: Appendix A. <script>unsafeNotice()</script>';
        $id = DB::table('announcements')->insertGetId(['title' => 'Training information for students', 'content' => $content,
            'tag' => 'Program information', 'audience' => 'All Students', 'is_urgent' => false, 'created_at' => now()]);
        // Office notices belong to the signed-in student feed; the public home
        // intentionally omits these notices. Verify the actual disclosure control.
        $response = $this->withSession(['user' => $this->user()])->get('/');
        $response->assertOk()->assertSeeText('Read notice')->assertSee($content)->assertDontSee('<script>unsafeNotice()</script>', false);
        $dom = new \DOMDocument();
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);
        $preview = $xpath->query('//details[contains(@class,"home-notice-details")]//span[contains(@class,"home-notice-preview")]')->item(0);
        $this->assertNotNull($preview);
        $this->assertLessThan(180, mb_strlen($preview->textContent));
        $this->assertSame($content, DB::table('announcements')->where('announcement_id', $id)->value('content'));
    }
}
