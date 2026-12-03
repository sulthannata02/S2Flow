<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_can_register_and_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();

        $registerRes = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@s2flow.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $registerRes->assertRedirect(route('wallets.index'));
        $this->assertAuthenticated();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => 'test@s2flow.test',
            'password' => 'secret1234',
        ])->assertRedirect(route('wallets.index'));

        $this->assertAuthenticatedAs(User::where('email', 'test@s2flow.test')->first());
    }
}
