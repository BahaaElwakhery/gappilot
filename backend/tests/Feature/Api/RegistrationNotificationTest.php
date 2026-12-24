<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_email_verification_notification(): void
    {
        Notification::fake();

        $this->getJson('/api/v1/auth/csrf')
            ->assertOk();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'GapPilot Registration Test',
            'email' => 'registration-test@example.invalid',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
            'organization_name' => 'Registration Test Organisation',
        ]);

        $response->assertCreated();

        $user = User::query()
            ->where('email', 'registration-test@example.invalid')
            ->firstOrFail();

        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo(
            $user,
            QueuedVerifyEmail::class,
            1
        );
    }
}
