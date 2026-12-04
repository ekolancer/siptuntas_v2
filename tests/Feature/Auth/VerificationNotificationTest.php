<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_verification_endpoint_does_not_notify_unverified_user(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post('/email/verification-notification')->assertNotFound();
        Notification::assertNothingSent();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_disabled_verification_endpoint_does_not_notify_verified_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->actingAs($user)->post('/email/verification-notification')->assertNotFound();
        Notification::assertNothingSent();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
