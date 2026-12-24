<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'gappilot.public_url' => 'http://127.0.0.1:3000',
        ]);
    }

    public function test_unverified_user_has_verification_status(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->withSession([
                'gappilot_session_version' => 1,
            ])
            ->getJson('/api/v1/auth/verification-status')
            ->assertOk()
            ->assertJsonPath('verified', false);
    }

    public function test_legacy_session_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_outdated_session_is_rejected(): void
    {
        $user = User::factory()->create([
            'session_version' => 3,
        ]);

        $this->actingAs($user)
            ->withSession([
                'gappilot_session_version' => 2,
            ])
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_valid_session_version_is_accepted(): void
    {
        $user = User::factory()->create([
            'session_version' => 3,
        ]);

        $this->actingAs($user)
            ->withSession([
                'gappilot_session_version' => 3,
            ])
            ->getJson('/api/v1/auth/me')
            ->assertOk();
    }

    public function test_recovery_does_not_disclose_account_existence(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $known = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);

        $unknown = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'missing@example.com',
        ]);

        $known->assertOk();
        $unknown->assertOk();

        $this->assertSame(
            $known->json('message'),
            $unknown->json('message')
        );

        Notification::assertSentTo($user, QueuedResetPassword::class);
    }

    public function test_password_reset_revokes_existing_sessions(): void
    {
        $user = User::factory()->create([
            'session_version' => 1,
        ]);

        $token = Password::createToken($user);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewStrongPassword123',
            'password_confirmation' => 'NewStrongPassword123',
        ]);

        $response->assertOk();

        $user->refresh();

        $this->assertSame(2, (int) $user->session_version);

        $this->assertTrue(
            Hash::check('NewStrongPassword123', $user->password)
        );

        $this->actingAs($user)
            ->withSession([
                'gappilot_session_version' => 1,
            ])
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'AnotherStrongPassword123',
            'password_confirmation' => 'AnotherStrongPassword123',
        ])->assertUnprocessable();
    }

    public function test_invalid_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'token' => 'invalid-token',
            'password' => 'NewStrongPassword123',
            'password_confirmation' => 'NewStrongPassword123',
        ])->assertUnprocessable();
    }

    public function test_signed_verification_link(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ],
            absolute: false
        );

        $this->postJson($url)->assertOk();

        $this->assertNotNull(
            $user->fresh()->email_verified_at
        );
    }


    public function test_get_cannot_verify_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ],
            absolute: false
        );

        $this->getJson($url)->assertStatus(405);

        $this->assertNull(
            $user->fresh()->email_verified_at
        );
    }

    public function test_expired_verification_signature_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinute(),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ],
            absolute: false
        );

        $this->postJson($url)->assertForbidden();

        $this->assertNull(
            $user->fresh()->email_verified_at
        );
    }

    public function test_invalid_verification_signature_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ],
            absolute: false
        );

        $this->postJson($url.'&signature=invalid')
            ->assertForbidden();

        $this->assertNull(
            $user->fresh()->email_verified_at
        );
    }

    public function test_verification_resend_uses_notification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->withSession([
                'gappilot_session_version' => 1,
            ])
            ->postJson('/api/v1/auth/resend-verification')
            ->assertOk();

        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }
}
