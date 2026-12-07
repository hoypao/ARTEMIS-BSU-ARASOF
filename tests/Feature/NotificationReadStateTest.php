<?php

namespace Tests\Feature;

use App\Services\NotificationReadState;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationReadStateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_notification_read_state_is_authenticated_and_idempotent(): void
    {
        $this->getJson('/notifications/read-state')->assertRedirect('/login');

        $this->post('/login', [
            'email' => '23-75900@g.batstate-u.edu.ph',
            'password' => 'student123',
        ]);

        $key = 'notif' . strtolower(substr(bin2hex(random_bytes(8)), 0, 12));
        $pdo = getDB();
        try {
            $this->postJson('/notifications/read-state', ['keys' => [$key]])
                ->assertOk()
                ->assertJsonPath('recorded', 1);

            $this->postJson('/notifications/read-state', ['keys' => [$key]])
                ->assertOk()
                ->assertJsonPath('recorded', 1);

            $this->getJson('/notifications/read-state')
                ->assertOk()
                ->assertJsonFragment([$key]);

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM notification_reads WHERE notification_key=:key');
            $stmt->execute(['key' => $key]);
            $this->assertSame(1, (int) $stmt->fetchColumn());
        } finally {
            $pdo->prepare('DELETE FROM notification_reads WHERE notification_key=:key')->execute(['key' => $key]);
        }
    }

    public function test_notification_keys_are_validated(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ]);

        $this->postJson('/notifications/read-state', ['keys' => ['contains spaces']])
            ->assertUnprocessable();
    }

    public function test_a_visible_notification_still_renders_as_read_after_its_receipt_ages_out_of_the_recent_feed(): void
    {
        $email = '23-75900@g.batstate-u.edu.ph';
        $userId = DB::table('users')->where('email', $email)->value('user_id');
        $title = 'Student rehearsal notification';
        $announcementId = DB::table('announcements')->insertGetId([
            'title' => $title,
            'content' => 'Rehearsal details are available.',
            'tag' => 'General',
            'audience' => 'All Students',
            'is_urgent' => 0,
            'created_at' => now(),
        ], 'announcement_id');
        $key = NotificationReadState::itemKey(['id' => 'announcement-' . $announcementId, 'msg' => $title]);
        DB::table('notification_reads')->insert([
            'user_id' => $userId, 'notification_key' => $key, 'read_at' => now()->subDays(2),
        ]);
        DB::table('notification_reads')->insert(array_map(static fn (int $index): array => [
            'user_id' => $userId, 'notification_key' => hash('sha256', "$key:$index"), 'read_at' => now(),
        ], range(1, 500)));

        $this->post('/login', ['email' => $email, 'password' => 'student123'])->assertRedirect('/student/dashboard');
        $recentKeys = $this->getJson('/notifications/read-state')->assertOk()->json('keys');
        $this->assertNotContains($key, $recentKeys);
        $this->get('/student/dashboard')->assertOk()->assertSeeInOrder([
            'data-read-key="' . $key . '"', 'data-server-read', 'data-ann-id="' . $announcementId . '"',
        ], false);
    }
}
