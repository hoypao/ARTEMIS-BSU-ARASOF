<?php

namespace Tests\Feature;

use App\Services\PublicFeedVisibility;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentWorkspaceOrganizationTest extends TestCase
{
    use DatabaseTransactions;

    private function student(): array
    {
        $id = DB::table('applications as a')->join('users as u', 'u.user_id', '=', 'a.user_id')->where('u.role', 'student')->value('u.user_id');
        $this->assertNotNull($id);
        $user = (array) DB::table('users')->where('user_id', $id)->first();
        unset($user['password'], $user['password_hash']);
        return $user;
    }

    public function test_membership_benefits_and_profile_forms_have_one_correct_home(): void
    {
        $response = $this->withSession(['user' => $this->student()])->get('/student/dashboard')->assertOk();
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('//*[@id="checkinQrBox"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-panel="rpag"]//*[@id="checkinQrBox"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-panel="support"]//*[@id="student-granted-benefits"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-panel="profile"]//form[@id="photoUploadForm"]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-panel="support"]//form[contains(@action,"/academic/report")]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-panel="profile"]//*[contains(@class,"student-talent-list")]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-panel="dashboard"]//canvas')->length);
        $register = $xpath->query('//*[@data-panel="applications"]//section[contains(@class,"student-applications-register")]')->item(0);
        $calls = $xpath->query('//*[@data-panel="applications"]//section[contains(@class,"student-open-calls")]')->item(0);
        $this->assertNotNull($register);
        $this->assertNotNull($calls);
        // Both workspaces must remain present once in the applications panel;
        // their visual order can change without removing either workflow.
        $this->assertSame(1, $xpath->query('//*[@data-panel="applications"]//section[contains(@class,"student-applications-register")]')->length);
        $this->assertSame(1, $xpath->query('//*[@data-panel="applications"]//section[contains(@class,"student-open-calls")]')->length);
    }

    public function test_student_announcements_do_not_expose_another_application_reference(): void
    {
        $student = $this->student();
        $code = DB::table('applications')->where('user_id', $student['user_id'])->value('application_code');
        foreach ([['Missing document: '.$code, 'OWN-CORRECTION-NOTICE'], ['Missing document: APP-2099-UNRELATED', 'OTHER-STUDENT-PRIVATE-NOTICE']] as [$title,$content]) {
            DB::table('announcements')->insert(['title'=>$title,'content'=>$content,'tag'=>'Action Required','audience'=>'All Students','is_urgent'=>1,'created_at'=>now()]);
        }
        $this->withSession(['user' => $student])->get('/student/dashboard')->assertOk()
            ->assertViewHas('announcements', function ($notices) {
                $contents = array_column($notices, 'content');
                return in_array('OWN-CORRECTION-NOTICE', $contents, true) && !in_array('OTHER-STUDENT-PRIVATE-NOTICE', $contents, true);
            })->assertDontSee('OTHER-STUDENT-PRIVATE-NOTICE');
    }

    public function test_oca_can_publish_readable_student_notices_and_limit_member_notices_to_active_members(): void
    {
        $student = $this->student();
        $admin = (array) DB::table('users')->where('role', 'admin')->where('status', 'active')->first();
        unset($admin['password_hash']);
        DB::table('performer_profiles')->updateOrInsert(['user_id' => $student['user_id']], ['active_member' => 0]);
        $this->withSession(['user' => $admin]);
        $base = ['action' => 'save', 'type' => 'General'];
        $this->postJson('/admin/announcements', $base + [
            'title' => str_repeat('A', 201), 'content' => '', 'audience' => 'All Students',
        ])->assertUnprocessable();

        $message = 'Bring your music folder to the rehearsal.';
        $studentNotice = $this->postJson('/admin/announcements', $base + [
            'title' => 'Campus rehearsal update', 'content' => $message, 'audience' => 'All Students',
        ])->assertOk()->json('announcement_id');
        $memberMessage = 'Active performers should meet at Studio B.';
        $memberNotice = $this->postJson('/admin/announcements', $base + [
            'title' => 'RPAG rehearsal coordination', 'content' => $memberMessage, 'audience' => 'Active Members',
        ])->assertOk()->json('announcement_id');
        $this->assertDatabaseHas('announcements', ['announcement_id' => $memberNotice, 'posted_by' => $admin['user_id']]);

        $this->withSession(['user' => $student])->get('/student/dashboard')->assertOk()
            ->assertViewHas('announcements', function ($notices) use ($studentNotice, $memberNotice) {
                $ids = array_map('intval', array_column($notices, 'announcement_id'));
                return in_array($studentNotice, $ids, true) && !in_array($memberNotice, $ids, true);
            })
            ->assertSee('data-ann-id="'.$studentNotice.'"', false)
            ->assertSee('class="student-announcement-message">'.$message, false)
            ->assertDontSee($memberMessage);

        DB::table('performer_profiles')->where('user_id', $student['user_id'])->update(['active_member' => 1]);
        $this->get('/student/dashboard')->assertOk()
            ->assertSee('class="student-announcement-message">'.$memberMessage, false);
    }

    public function test_legacy_personal_notices_require_ownership_and_staff_notices_stay_private(): void
    {
        $notice = ['title'=>'Missing document: APP-2026-001','content'=>'Please replace the file.','tag'=>'Action Required','audience'=>'All Students'];
        $this->assertTrue(PublicFeedVisibility::studentAnnouncement($notice, ['APP-2026-001']));
        $this->assertFalse(PublicFeedVisibility::studentAnnouncement($notice, ['APP-2026-002']));
        $notice['audience'] = 'All Staff';
        $this->assertFalse(PublicFeedVisibility::studentAnnouncement($notice, ['APP-2026-001']));
        $notice = ['title'=>'Campus arts update','content'=>'Registration schedule.','tag'=>'General','audience'=>'All Students'];
        $this->assertTrue(PublicFeedVisibility::studentAnnouncement($notice, []));
        $notice['title'] = 'Missing document'; $notice['tag'] = 'Action Required';
        $this->assertFalse(PublicFeedVisibility::studentAnnouncement($notice, []));
    }
}
