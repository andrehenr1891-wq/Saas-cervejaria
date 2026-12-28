<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_criar_admin_command_creates_user_that_can_log_in(): void
    {
        $this->artisan('saas:criar-admin', [
            'login' => 'admin',
            'senha' => 'Trocar@12345',
        ])->assertExitCode(0);

        $this->withSession(['_token' => 't'])
            ->post('/login/request', [
                '_token' => 't',
                'login' => 'admin',
                'senha' => 'Trocar@12345',
            ])
            ->assertRedirect('/admin');

        $this->get('/admin')->assertStatus(200);
    }
}
