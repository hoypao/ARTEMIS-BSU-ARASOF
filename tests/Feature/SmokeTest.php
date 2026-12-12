<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Read-only smoke coverage for the routes that gate everything else: if a
 * public page 500s or a role guard stops redirecting, every other feature is
 * unreachable anyway.
 *
 * These run against the normal dev database (see phpunit.xml) and never write
 * to it — no RefreshDatabase, no factories. The account credentials below are
 * the demo accounts created by the schema migration.
 */
class SmokeTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function publicPages(): array
    {
        return [
            'home'           => ['/'],
            'events'         => ['/events'],
            'track'          => ['/track'],
            'admission appeal' => ['/appeal/apply'],
            'ask spartan'    => ['/ask-spartan'],
            'login'          => ['/login'],
            'reset password' => ['/reset-password'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('publicPages')]
    public function test_public_pages_render(string $path): void
    {
        $this->get($path)->assertOk();
    }

    public function test_login_uses_account_credentials_without_a_visual_role_selector(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Secure account access')
            ->assertDontSee('ARTEMIS opens the dashboard authorized for your account automatically.')
            ->assertSee('Demo accounts')
            ->assertDontSee('PATHFit Faculty')
            ->assertDontSee('College Dean')
            ->assertDontSee('TAO Central')
            ->assertSee('<details id="demoBox" class="login-demo-panel">', false)
            ->assertDontSee('login-demo-drawer')
            ->assertDontSee('id="roleSelector"', false)
            ->assertDontSee('class="role-btn', false);
    }


    public function test_public_production_login_does_not_publish_account_shortcuts(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/login')->assertOk()
            ->assertDontSee('Demo accounts')
            ->assertDontSee('data-demo-password', false)
            ->assertDontSee('data-demo-email', false);
    }

    public function test_public_events_exposes_the_floating_calendar_explorer(): void
    {
        $response = $this->get('/events')
            ->assertOk()
            ->assertSee('id="eventsNav"', false)
            ->assertSee('id="eventsNavPill"', false)
            ->assertSee('Culture &amp; Arts Office', false)
            ->assertSee('Find your people.')
            ->assertSeeText('Event Calendar')
            ->assertSee('id="eventExplorer"', false)
            ->assertSee('id="filterBar"', false)
            ->assertSeeText('Requirements to join')
            ->assertDontSee('clearly organized.')
            ->assertDontSee('RSVP availability, eligibility, travel acknowledgments');

        $this->assertDoesNotMatchRegularExpression('/>\s*Sign in to RSVP\s*</', $response->getContent());
    }

    public function test_student_sees_their_profile_menu_on_the_public_events_page(): void
    {
        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ])->assertRedirect('/student/dashboard');

        $this->get('/events')
            ->assertOk()
            ->assertSee('id="eventsNavProfileBtn"', false)
            ->assertSee('id="eventsNavProfileDropdown"', false)
            ->assertSee('Student dashboard');
    }

    public function test_public_pages_share_the_artemis_floating_brand(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="mainNav"', false)
            ->assertSee('public-nav-shell', false)
            ->assertSee('Culture &amp; Arts Office', false);

        $this->get('/events')
            ->assertOk()
            ->assertSee('public-nav-shell', false)
            ->assertSee('Culture &amp; Arts Office', false);
    }

    /** @return array<string, array{string}> */
    public static function guardedDashboards(): array
    {
        return [
            'student' => ['/student/dashboard'],
            'trainer' => ['/trainer/dashboard'],
            'admin'   => ['/admin/dashboard'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('guardedDashboards')]
    public function test_dashboards_reject_anonymous_visitors(string $path): void
    {
        $this->get($path)->assertRedirect('/login');
    }

    public static function retiredDashboards(): array
    {
        return [
            'faculty' => ['pathfit_faculty', '/pathfit-faculty/dashboard'],
            'dean' => ['college_dean', '/dean/dashboard'],
            'tao' => ['tao_central', '/tao/dashboard'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('retiredDashboards')]
    public function test_retired_portal_and_old_role_session_have_no_access(string $role, string $dashboard): void
    {
        $this->get($dashboard)->assertNotFound();
        $this->withSession(['user' => ['user_id' => 999999, 'role' => $role]])
            ->get('/notifications/read-state')
            ->assertRedirect('/login')
            ->assertSessionMissing('user');
        $this->get('/login')->assertOk();
    }

    /** @return array<string, array{string, string, string}> */
    public static function accounts(): array
    {
        return [
            // email, password, own dashboard
            'admin'   => ['admin@batstate-u.edu.ph', 'admin123', '/admin/dashboard'],
            'student' => ['23-75900@g.batstate-u.edu.ph', 'student123', '/student/dashboard'],
            'trainer' => ['trainer@batstate-u.edu.ph', 'trainer123', '/trainer/dashboard'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('accounts')]
    public function test_each_role_can_log_in_and_load_its_dashboard(string $email, string $password, string $dashboard): void
    {
        $this->post('/login', ['email' => $email, 'password' => $password])
            ->assertRedirect($dashboard);

        $this->get($dashboard)->assertOk();
    }

    public function test_forgot_password_uses_a_generic_non_enumerating_response(): void
    {
        $expected = 'If that email is registered, a reset link is on its way.';

        $this->postJson('/forgot-password', ['email' => 'not-an-email'])
            ->assertOk()
            ->assertExactJson(['success' => true, 'message' => $expected]);

        $this->postJson('/forgot-password', ['email' => 'missing-account@example.test'])
            ->assertOk()
            ->assertExactJson(['success' => true, 'message' => $expected]);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'definitely-not-the-password',
        ])->assertRedirect('/login');

        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_login_guard_and_logout_complete_the_session_flow(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect('/admin/dashboard');

        $this->get('/login')->assertRedirect('/admin/dashboard');
        $this->get('/logout')->assertRedirect('/');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_a_role_cannot_reach_another_roles_dashboard(): void
    {
        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ]);

        // Wrong role bounces to the user's own dashboard, not to /login.
        $this->get('/admin/dashboard')->assertRedirect('/student/dashboard');
        $this->get('/trainer/dashboard')->assertRedirect('/student/dashboard');
    }

    public function test_track_lookup_requires_both_fields_to_match(): void
    {
        $this->postJson('/track/lookup', [
            'application_code' => 'APP-2026-002',
            'id_number' => 'definitely-not-a-real-id',
        ])->assertNotFound();
    }

    public function test_ask_spartan_answers(): void
    {
        $this->postJson('/chat', ['message' => 'How do I apply for a stipend?'])
            ->assertOk()
            ->assertJsonStructure(['reply', 'time']);
    }
}
