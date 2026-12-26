<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_demo_credentials_come_from_config(): void
    {
        config([
            'demo.enabled' => true,
            'demo.accounts' => [
                ['role' => 'Admin', 'email' => 'admin-demo@example.test', 'password' => 'secret-admin'],
                ['role' => 'Company Owner', 'email' => 'owner-demo@example.test', 'password' => 'secret-owner'],
            ],
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Try a demo account')
            ->assertSee('admin-demo@example.test')
            ->assertSee('secret-admin')
            ->assertSee('owner-demo@example.test')
            ->assertSee('Company Owner');
    }

    public function test_demo_credentials_can_be_hidden(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Try a demo account');
    }
}
