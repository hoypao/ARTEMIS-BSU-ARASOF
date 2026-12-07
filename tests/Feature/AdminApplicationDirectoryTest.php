<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminApplicationDirectoryTest extends TestCase
{
    public function test_oca_can_search_and_paginate_the_application_directory_server_side(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);

        $response = $this->getJson('/admin/applications/directory?q=APP-&per_page=10&page=1')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['application_id', 'application_code', 'status', 'current_stage', 'student', 'type_code']],
                'meta' => ['page', 'per_page', 'total', 'last_page'],
            ]);

        $this->assertSame(10, $response->json('meta.per_page'));
        $this->assertLessThanOrEqual(10, count($response->json('data')));
        $this->assertGreaterThan(0, $response->json('meta.total'));
    }

    public function test_application_directory_validates_filters_and_is_admin_only(): void
    {
        $this->post('/login', ['email' => 'admin@batstate-u.edu.ph', 'password' => 'admin123']);
        $this->getJson('/admin/applications/directory?status=Invented')->assertUnprocessable();

        $this->get('/logout');
        $this->post('/login', ['email' => '23-75900@g.batstate-u.edu.ph', 'password' => 'student123']);
        $this->getJson('/admin/applications/directory')->assertRedirect('/student/dashboard');
    }
}
