<?php

namespace Tests\Feature;

use Tests\TestCase;

class TaoCentralAppealTest extends TestCase
{
    public function test_retired_tao_account_cannot_sign_in(): void
    {
        $this->post('/login', [
            'email' => 'tao.central@batstate-u.edu.ph',
            'password' => 'tao123',
        ])->assertRedirect('/login')->assertSessionMissing('user');

        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_tao_mutation_route_is_removed_even_for_admin(): void
    {
        $this->post('/login', [
            'email' => 'admin@batstate-u.edu.ph',
            'password' => 'admin123',
        ])->assertRedirect('/admin/dashboard');

        foreach (['remark', 'advance', 'approve', 'reject'] as $action) {
            $this->postJson('/tao/admission-appeals', ['action' => $action])->assertNotFound();
        }
    }
}
