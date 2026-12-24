<?php

namespace Tests\Feature\Api;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(): array
    {
        return [
            'name' => 'Example User',
            'email' => 'example@example.com',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
            'organization_name' => 'Example Company',
        ];
    }

    public function test_registration_creates_user_organization_and_owner_membership(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationData())
            ->assertCreated()
            ->assertJsonPath('user.email', 'example@example.com');

        $user = User::where('email', 'example@example.com')->firstOrFail();

        $organization = Organization::where('owner_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('organization_memberships', [
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => OrganizationMembership::OWNER,
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'example@example.com']);

        $this->postJson('/api/v1/auth/register', $this->registrationData())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_registration_rejects_weak_password(): void
    {
        $data = $this->registrationData();
        $data['password'] = 'weak';
        $data['password_confirmation'] = 'weak';

        $this->postJson('/api/v1/auth/register', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_login_accepts_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'example@example.com',
            'password' => 'StrongPassword123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'example@example.com',
            'password' => 'StrongPassword123',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'example@example.com',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'example@example.com',
            'password' => 'IncorrectPassword',
        ])->assertUnprocessable();
    }

    public function test_anonymous_user_cannot_access_profile(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_profile(): void
    {
        $user = User::factory()->create();

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_authenticated_user_can_create_organization(): void
    {
        $user = User::factory()->create();

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->postJson('/api/v1/organizations', [
                'name' => 'Second Company',
            ])
            ->assertCreated();

        $organization = Organization::where('owner_id', $user->id)
            ->where('name', 'Second Company')
            ->firstOrFail();

        $this->assertDatabaseHas('organization_memberships', [
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => OrganizationMembership::OWNER,
        ]);
    }

    public function test_user_cannot_access_another_users_organization(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        $organization = app(\App\Services\Organizations\CreateOrganization::class)
            ->handle($owner, 'Private Company');

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($outsider)
            ->getJson('/api/v1/organizations/'.$organization->public_id)
            ->assertNotFound();
    }

    public function test_logout_invalidates_authentication(): void
    {
        $user = User::factory()->create();

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertGuest();
    }
}
