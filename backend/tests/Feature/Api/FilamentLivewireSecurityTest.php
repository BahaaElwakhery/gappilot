<?php

namespace Tests\Feature\Api;

use App\Filament\Pages\EmailSettings;
use App\Models\PlatformAdministrator;
use App\Models\PlatformEmailSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentLivewireSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(
            Filament::getPanel('admin')
        );
    }

    private function administrator(): User
    {
        $user = User::factory()->create();

        PlatformAdministrator::query()->create([
            'user_id' => $user->id,
        ]);

        return $user;
    }

    public function test_admin_can_render_native_email_form(): void
    {
        $this->actingAs($this->administrator());

        Livewire::test(EmailSettings::class)
            ->assertSuccessful();
    }

    public function test_admin_can_save_email_configuration(): void
    {
        $this->actingAs($this->administrator());

        Livewire::test(EmailSettings::class)
            ->set('data.provider', 'smtp2go')
            ->set('data.host', 'smtp.example.invalid')
            ->set('data.port', 2525)
            ->set('data.encryption', 'tls')
            ->set('data.username', 'smtp-user')
            ->set('data.password', 'smtp-secret')
            ->set('data.from_address', 'noreply@example.invalid')
            ->set('data.from_name', 'GapPilot')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('platform_email_settings', 1);
        $this->assertDatabaseCount('platform_admin_audit_logs', 1);

        $setting = PlatformEmailSetting::query()->firstOrFail();

        $this->assertSame('smtp-secret', $setting->password);
        $this->assertFalse($setting->enabled);
    }

    public function test_customer_cannot_save_admin_email_settings(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(EmailSettings::class)
            ->assertForbidden();

        $this->assertDatabaseCount('platform_email_settings', 0);
    }

    public function test_revoked_admin_cannot_save_email_settings(): void
    {
        $user = $this->administrator();

        PlatformAdministrator::query()
            ->where('user_id', $user->id)
            ->update(['revoked_at' => now()]);

        $this->actingAs($user);

        Livewire::test(EmailSettings::class)
            ->assertForbidden();

        $this->assertDatabaseCount('platform_email_settings', 0);
    }
    public function test_revocation_after_component_mount_blocks_save(): void
    {
        $user = $this->administrator();

        $this->actingAs($user);

        $component = Livewire::test(EmailSettings::class);

        PlatformAdministrator::query()
            ->where('user_id', $user->id)
            ->update(['revoked_at' => now()]);

        $component->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('platform_email_settings', 0);
        $this->assertDatabaseCount('platform_admin_audit_logs', 0);
    }

    public function test_credentials_are_cleared_from_component_after_save(): void
    {
        $this->actingAs($this->administrator());

        Livewire::test(EmailSettings::class)
            ->set('data.provider', 'smtp2go')
            ->set('data.host', 'smtp.example.invalid')
            ->set('data.port', 2525)
            ->set('data.encryption', 'tls')
            ->set('data.username', 'smtp-user')
            ->set('data.password', 'smtp-secret')
            ->set('data.from_address', 'noreply@example.invalid')
            ->set('data.from_name', 'GapPilot')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('data.username', '')
            ->assertSet('data.password', '');

        $this->assertDatabaseHas('platform_admin_audit_logs', [
            'action' => 'platform.email_settings.updated',
        ]);
    }

    public function test_saved_credentials_are_not_hydrated_into_admin_form(): void
    {
        $user = $this->administrator();

        app(\App\Services\Email\EmailSettingsService::class)->save([
            'provider' => 'smtp2go',
            'host' => 'smtp.example.invalid',
            'port' => 2525,
            'encryption' => 'tls',
            'username' => 'smtp-user',
            'password' => 'smtp-secret',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ]);

        $this->actingAs($user);

        Livewire::test(EmailSettings::class)
            ->assertSet('data.username', '')
            ->assertSet('data.password', '')
            ->assertSet('hasSavedCredentials', true);
    }

}
