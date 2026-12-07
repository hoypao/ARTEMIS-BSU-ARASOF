<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentCampusSignInTest extends TestCase
{
    use DatabaseTransactions;

    public function test_campus_email_uses_the_same_student_account_and_recovery(): void
    {
        $contact = 'campus-signin@example.test';
        $alias = '98-700001@g.batstate-u.edu.ph';
        $password = bin2hex(random_bytes(12));
        $studentId = $this->createStudent('98-700001', $contact, $password);

        $this->post('/login', ['email' => strtoupper($alias), 'password' => $password])
            ->assertRedirect('/student/dashboard')
            ->assertSessionHas('user.user_id', $studentId)
            ->assertSessionHas('user.email', $contact);
        $this->get('/logout');

        $this->postJson('/forgot-password', ['email' => $alias])
            ->assertOk()
            ->assertExactJson(['success' => true, 'message' => 'If that email is registered, a reset link is on its way.']);
        $this->assertDatabaseHas('password_resets', ['user_id' => $studentId]);
        $this->assertDatabaseHas('users', ['user_id' => $studentId, 'email' => $contact]);
    }

    public function test_contact_email_and_campus_email_share_the_login_lockout(): void
    {
        $contact = 'campus-lockout@example.test';
        $alias = '98-700002@g.batstate-u.edu.ph';
        $password = bin2hex(random_bytes(12));
        $this->createStudent('98-700002', $contact, $password);

        foreach (range(1, LOGIN_MAX_ATTEMPTS) as $attempt) {
            $this->post('/login', ['email' => $attempt % 2 ? $alias : $contact, 'password' => 'invalid-password'])
                ->assertRedirect('/login')->assertSessionMissing('user');
        }
        $this->assertSame(LOGIN_MAX_ATTEMPTS, DB::table('login_attempts')->where('email', $contact)->count());
        $this->assertDatabaseMissing('login_attempts', ['email' => $alias]);

        $this->post('/login', ['email' => $alias, 'password' => $password])
            ->assertRedirect('/login')->assertSessionMissing('user')
            ->assertSessionHas('flash.error', fn (string $message) => str_starts_with($message, 'Too many failed attempts.'));
    }

    public function test_a_student_number_alias_cannot_override_a_registered_email(): void
    {
        $assignedEmail = '98-700003@g.batstate-u.edu.ph';
        $password = bin2hex(random_bytes(12));
        $assignedPassword = bin2hex(random_bytes(12));
        $this->createStudent('98-700003', 'campus-owner@example.test', $password);
        $assignedStudent = $this->createStudent('98-700004', $assignedEmail, $assignedPassword);

        $this->post('/login', ['email' => $assignedEmail, 'password' => $password])
            ->assertRedirect('/login')->assertSessionMissing('user');
        $this->post('/login', ['email' => $assignedEmail, 'password' => $assignedPassword])
            ->assertRedirect('/student/dashboard')->assertSessionHas('user.user_id', $assignedStudent);
    }

    private function createStudent(string $studentNumber, string $email, string $password): int
    {
        return (int) DB::table('users')->insertGetId([
            'role' => 'student', 'status' => 'active', 'id_number' => $studentNumber, 'email' => $email,
            'first_name' => 'Campus', 'last_name' => 'Sign-in', 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ], 'user_id');
    }
}
