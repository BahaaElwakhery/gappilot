<?php

namespace Tests\Feature\Api;

use App\Models\PlatformAdministrator;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private function settings(): array
    {
        return [
            'provider' => 'smtp2go',
            'host' => 'smtp.example.invalid',
            'port' => 2525,
            'encryption' => 'tls',
            'username' => 'test-user',
            'password' => 'secret-value',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ];
    }

    public function test_anonymous_user_cannot_access_admin_settings(): void
    {
        $this->getJson('/api/v1/admin/email-settings')
            ->assertUnauthorized();
    }

    public function test_ordinary_user_cannot_read_admin_settings(): void
    {
        $user = User::factory()->create();

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->getJson('/api/v1/admin/email-settings')
            ->assertForbidden();
    }

    public function test_ordinary_user_cannot_change_admin_settings(): void
    {
        $user = User::factory()->create();

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->putJson('/api/v1/admin/email-settings', $this->settings())
            ->assertForbidden();

        $this->assertDatabaseCount('platform_email_settings', 0);
    }

    public function test_platform_admin_can_read_safe_configuration(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->getJson('/api/v1/admin/email-settings')
            ->assertOk()
            ->assertJsonPath('settings', null)
            ->assertJsonPath('oauth_available', false);
    }

    public function test_platform_admin_can_save_without_exposing_credentials(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        $response = $this
            ->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->putJson('/api/v1/admin/email-settings', $this->settings());

        $response->assertOk()
            ->assertJsonPath('settings.provider', 'smtp2go')
            ->assertJsonPath('settings.enabled', false)
            ->assertJsonMissing(['password' => 'secret-value']);

        $this->assertStringNotContainsString(
            'secret-value',
            $response->getContent()
        );

        $this->assertDatabaseCount('platform_email_settings', 1);
        $this->assertDatabaseCount('platform_admin_audit_logs', 1);
    }

    public function test_revoked_admin_is_denied(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
            'revoked_at' => now(),
        ]);

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->getJson('/api/v1/admin/email-settings')
            ->assertForbidden();
    }

    public function test_cli_grant_requires_explicit_confirmation(): void
    {
        $user = User::factory()->create();

        $this->artisan('gappilot:admin-grant', [
            'user_id' => $user->id,
        ])->assertExitCode(1);

        $this->assertDatabaseCount('platform_administrators', 0);
    }

    public function test_cli_grant_creates_admin_and_audit_record(): void
    {
        $user = User::factory()->create();

        $this->artisan('gappilot:admin-grant', [
            'user_id' => $user->id,
            '--confirm' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('platform_administrators', [
            'user_id' => $user->id,
            'revoked_at' => null,
        ]);

        $this->assertSame(
            'platform.admin.granted.cli',
            PlatformAdminAuditLog::query()->firstOrFail()->action
        );
    }

    public function test_invalid_email_settings_do_not_create_audit_record(): void
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        $data = $this->settings();
        $data['provider'] = 'invalid-provider';

        $this->withSession(['gappilot_session_version' => 1])
            ->actingAs($user)
            ->putJson('/api/v1/admin/email-settings', $data)
            ->assertUnprocessable();

        $this->assertDatabaseCount('platform_email_settings', 0);
        $this->assertDatabaseCount('platform_admin_audit_logs', 0);
    }
}
