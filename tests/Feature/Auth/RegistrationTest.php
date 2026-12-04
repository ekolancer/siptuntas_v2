<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_screen_is_disabled(): void
    {
        $this->assertFalse(Features::enabled(Features::registration()));
        $this->get('/register')->assertNotFound();
    }

    public function test_public_registration_cannot_create_accounts(): void
    {
        $this->post('/register', [
            'name' => 'Test User', 'email' => 'test@example.com',
            'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42',
        ])->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
