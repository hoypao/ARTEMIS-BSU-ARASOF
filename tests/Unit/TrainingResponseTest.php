<?php

namespace Tests\Unit;

use Tests\TestCase;

class TrainingResponseTest extends TestCase
{
    public function test_scanner_receives_validation_errors_as_json_before_roster_access(): void
    {
        $this->withSession(['user' => ['role' => 'trainer', 'user_id' => 7]])
            ->postJson('/training/1/scan', ['token' => 'invalid', 'mode' => 'in'])
            ->assertStatus(422)->assertJsonValidationErrors(['token']);
    }

    public function test_training_forms_retain_browser_redirects_and_ajax_errors(): void
    {
        $this->withSession(['user' => ['role' => 'admin', 'user_id' => 1]]);
        $this->post('/training', [])->assertRedirect()->assertSessionHasErrors('title');
        $this->postJson('/training', [])->assertStatus(422)->assertJsonValidationErrors('title');
    }
}
