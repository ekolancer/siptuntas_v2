<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_is_disabled(): void
    {
        $this->assertFalse(Features::enabled(Features::emailVerification()));
        $this->actingAs(User::factory()->unverified()->create())->get('/email/verify')->assertNotFound();
    }

    public function test_unverified_users_are_not_forced_into_disabled_email_verification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get(route('appearance.edit'))->assertOk();
    }

    public function test_valid_signed_link_cannot_verify_email_when_feature_is_disabled(): void
    {
        $user = User::factory()->unverified()->create();
        $this->assertVerificationBlocked($user, $user->id, sha1($user->email));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_invalid_hash_cannot_verify_email(): void
    {
        $user = User::factory()->unverified()->create();
        $this->assertVerificationBlocked($user, $user->id, sha1('wrong-email'));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_another_user_id_cannot_verify_email(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $this->assertVerificationBlocked($user, $other->id, sha1($other->email));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_verified_user_cannot_access_disabled_verification_prompt(): void
    {
        Event::fake([Verified::class]);
        $this->actingAs(User::factory()->create())->get('/email/verify')->assertNotFound();
        Event::assertNotDispatched(Verified::class);
    }

    public function test_verification_link_for_verified_user_does_not_fire_event_again(): void
    {
        $user = User::factory()->create();
        $this->assertVerificationBlocked($user, $user->id, sha1($user->email));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    private function assertVerificationBlocked(User $user, int $id, string $hash): void
    {
        Event::fake([Verified::class]);
        $url = URL::to('/email/verify/'.$id.'/'.$hash).'?expires='.now()->addMinutes(60)->timestamp;
        $url .= '&signature='.hash_hmac('sha256', $url, config('app.key'));
        $this->assertTrue(URL::hasValidSignature(Request::create($url)));
        $this->actingAs($user)->get($url)->assertNotFound();
        Event::assertNotDispatched(Verified::class);
    }
}
