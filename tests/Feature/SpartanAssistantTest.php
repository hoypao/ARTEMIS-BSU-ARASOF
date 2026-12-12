<?php

namespace Tests\Feature;

use App\Services\SpartanKnowledge;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpartanAssistantTest extends TestCase
{
    use DatabaseTransactions;

    public function test_service_questions_and_typos_resolve_to_the_right_sourced_answer(): void
    {
        foreach ([
            ['Hi, how do I apply for a stipend?', 'stipend', 'authorized endorsement'],
            ['Magkano ang allowance per hour?', 'stipend', 'Php 60'],
            ['Pwede ba first-year student sa stipend?', 'stipend', 'two consecutive semesters'],
            ['Anong documents kailangan sa PATHFit?', 'pathfit', 'Written exemption request'],
            ['What is the BANTOG scoring?', 'bantog', '20%'],
            ['BANTOG first year pwede?', 'bantog', 'two years'],
            ['Paano mag apply?', 'apply', 'Submit application'],
            ['Audtion requirements po', 'audition', 'Performer Profile'],
            ['Can I get an excuse letter?', 'academic', 'five days'],
            ['How do I file an admission appeal?', 'appeal', 'OCA screens and evaluates your evidence, decides the appeal'],
            ['External invitation endorsement', 'external', 'OCA coordination'],
            ['How can I upload missing documents?', 'corrections', 'correction'],
            ['Ano ibig sabihin ng Pending?', 'status_meaning', 'waiting for review'],
        ] as [$question, $topic, $expected]) {
            $reply = SpartanKnowledge::answer($question);
            $this->assertSame($topic, $reply['topic'], $question);
            $this->assertStringContainsString($expected, $reply['reply'], $question);
            $this->assertNotEmpty($reply['sources']);
        }
    }

    public function test_followup_context_and_reset_do_not_mix_service_requirements(): void
    {
        $this->postJson('/chat', ['message' => 'Stipend info', 'reset_context' => true])->assertOk()->assertJsonPath('topic', 'stipend');
        $this->postJson('/chat', ['message' => 'Ano requirements po?'])->assertOk()->assertJsonPath('topic', 'stipend')->assertSee('membership certificate');
        $this->postJson('/chat', ['message' => 'PATHFit exemption'])->assertOk()->assertJsonPath('topic', 'pathfit');
        $this->postJson('/chat', ['message' => 'What documents?'])->assertOk()->assertJsonPath('topic', 'pathfit')->assertSee('Training hours');
        $this->postJson('/chat', ['message' => 'What documents?', 'reset_context' => true])->assertOk()->assertJsonPath('topic', 'documents');
    }

    public function test_unknown_questions_and_invalid_payloads_fail_honestly(): void
    {
        $this->postJson('/chat', ['message' => 'What is the capital of France?', 'reset_context' => true])
            ->assertOk()->assertJsonPath('topic', null)->assertSee('verified answer');
        foreach (['', [], str_repeat('x', 2001)] as $message) {
            $this->postJson('/chat', ['message' => $message])->assertStatus(422)->assertJsonStructure(['error']);
        }
        $this->postJson('/chat', ['message' => 'When is the stipend deadline?', 'reset_context' => true])
            ->assertOk()->assertSee('cannot invent a deadline');
    }

    public function test_guest_tracking_reveals_no_application_records_and_uses_login_for_student_actions(): void
    {
        $this->postJson('/chat', ['message' => 'Track my application', 'reset_context' => true])
            ->assertOk()->assertSee('matching Student ID or email')->assertDontSee('latest applications');
        $this->postJson('/chat', ['message' => 'Stipend requirements'])
            ->assertOk()->assertJsonPath('actions.0.path', '/login')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_signed_in_tracking_is_scoped_to_its_owner_and_current_stage_labels(): void
    {
        $owner = DB::table('applications')->select('user_id')->first();
        $this->assertNotNull($owner);
        $user = (array) DB::table('users')->where('user_id', $owner->user_id)->first();
        $user['role'] = 'student';
        $own = DB::table('applications')->where('user_id', $owner->user_id)->orderByDesc('submitted_at')->limit(3)->pluck('application_code');
        $other = DB::table('applications')->where('user_id', '!=', $owner->user_id)->pluck('application_code');
        $response = $this->withSession(['user' => $user])->postJson('/chat', ['message' => 'Track my application', 'reset_context' => true])->assertOk();
        foreach ($own as $code) $response->assertSee($code);
        foreach ($other as $code) $response->assertDontSee($code);
        $response->assertJsonPath('sources.0', 'Your signed-in ARTEMIS application records');
    }

    public function test_widget_and_standalone_share_the_panel_and_have_no_mojibake(): void
    {
        foreach (['/', '/ask-spartan'] as $url) {
            $this->get($url)->assertOk()->assertSee('spartan-composer')->assertSee('Start a new chat')->assertSee('OCA student guide')->assertDontSee('ARTEMIS AI Assistant');
        }
    }
}
