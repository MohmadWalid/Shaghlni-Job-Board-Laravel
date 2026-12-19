<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_demo_credentials_come_from_config(): void
    {
        config([
            'demo.enabled' => true,
            'demo.accounts' => [['role' => 'Job Seeker', 'email' => 'demo@example.test', 'password' => 'secret-demo']],
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Try the demo account')
            ->assertSee('demo@example.test')
            ->assertSee('secret-demo');
    }

    public function test_demo_credentials_can_be_hidden(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Try the demo account');
    }
}
