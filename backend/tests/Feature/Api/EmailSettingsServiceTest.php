<?php

namespace Tests\Feature\Api;

use App\Models\PlatformEmailSetting;
use App\Services\Email\EmailSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EmailSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_smtp_credentials_are_encrypted_and_delivery_disabled(): void
    {
        $setting = app(EmailSettingsService::class)->save([
            'provider' => 'smtp2go',
            'host' => 'mail.example.invalid',
            'port' => 2525,
            'encryption' => 'tls',
            'username' => 'test-user',
            'password' => 'test-secret',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ]);

        $this->assertFalse($setting->enabled);

        $raw = $setting->getRawOriginal('password');

        $this->assertNotSame('test-secret', $raw);
        $this->assertSame('test-secret', $setting->password);

        $this->assertArrayNotHasKey(
            'password',
            $setting->toArray()
        );

        $this->assertSame(
            1,
            PlatformEmailSetting::query()->count()
        );
    }

    public function test_unsupported_provider_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(EmailSettingsService::class)->save([
            'provider' => 'unknown',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ]);
    }

    public function test_outlook_requires_oauth(): void
    {
        $this->expectException(ValidationException::class);

        app(EmailSettingsService::class)->save([
            'provider' => 'outlook',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ]);
    }
    public function test_gmail_requires_oauth(): void
    {
        $this->expectException(ValidationException::class);

        app(EmailSettingsService::class)->save([
            'provider' => 'gmail',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ]);
    }

    public function test_credentials_are_preserved_for_same_provider(): void
    {
        $service = app(EmailSettingsService::class);

        $service->save($this->smtpSettings());

        $updated = $this->smtpSettings();
        unset($updated['username'], $updated['password']);
        $updated['from_name'] = 'GapPilot Updated';

        $setting = $service->save($updated);

        $this->assertSame('test-secret', $setting->password);
        $this->assertSame('test-user', $setting->username);
        $this->assertSame('GapPilot Updated', $setting->from_name);
        $this->assertFalse($setting->enabled);
    }

    public function test_provider_switch_requires_new_credentials(): void
    {
        $service = app(EmailSettingsService::class);

        $service->save($this->smtpSettings());

        $changed = $this->smtpSettings();
        $changed['provider'] = 'zoho';
        unset($changed['username'], $changed['password']);

        try {
            $service->save($changed);
            $this->fail('Provider switch accepted inherited credentials.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'smtp2go',
                PlatformEmailSetting::query()->firstOrFail()->provider
            );
        }
    }

    public function test_provider_switch_with_new_credentials_succeeds(): void
    {
        $service = app(EmailSettingsService::class);

        $service->save($this->smtpSettings());

        $changed = $this->smtpSettings();
        $changed['provider'] = 'zoho';
        $changed['username'] = 'zoho-user';
        $changed['password'] = 'zoho-secret';

        $setting = $service->save($changed);

        $this->assertSame('zoho', $setting->provider);
        $this->assertSame('zoho-secret', $setting->password);
        $this->assertFalse($setting->enabled);
        $this->assertSame(1, PlatformEmailSetting::query()->count());
    }

    public function test_safe_configuration_never_exposes_credentials(): void
    {
        $service = app(EmailSettingsService::class);

        $service->save($this->smtpSettings());

        $configuration = $service->safeConfiguration();

        $this->assertTrue($configuration['has_username']);
        $this->assertTrue($configuration['has_password']);
        $this->assertArrayNotHasKey('username', $configuration);
        $this->assertArrayNotHasKey('password', $configuration);
        $this->assertFalse($configuration['enabled']);
    }

    public function test_insecure_smtp_is_rejected(): void
    {
        $data = $this->smtpSettings();
        $data['encryption'] = 'none';

        $this->expectException(ValidationException::class);

        app(EmailSettingsService::class)->save($data);
    }

    private function smtpSettings(): array
    {
        return [
            'provider' => 'smtp2go',
            'host' => 'mail.example.invalid',
            'port' => 2525,
            'encryption' => 'tls',
            'username' => 'test-user',
            'password' => 'test-secret',
            'from_address' => 'noreply@example.invalid',
            'from_name' => 'GapPilot',
        ];
    }

    public function test_safe_configuration_is_null_before_initial_setup(): void
    {
        $this->assertNull(
            app(EmailSettingsService::class)->safeConfiguration()
        );
    }

    public function test_provider_update_clears_previous_test_status(): void
    {
        $service = app(EmailSettingsService::class);

        $setting = $service->save($this->smtpSettings());

        $setting->last_test_status = 'success';
        $setting->last_tested_at = now();
        $setting->save();

        $updated = $this->smtpSettings();
        unset($updated['username'], $updated['password']);

        $result = $service->save($updated);

        $this->assertNull($result->last_test_status);
        $this->assertNull($result->last_tested_at);
        $this->assertFalse($result->enabled);
    }

    public function test_saved_credentials_are_not_in_safe_configuration_json(): void
    {
        $service = app(EmailSettingsService::class);

        $service->save($this->smtpSettings());

        $json = json_encode(
            $service->safeConfiguration(),
            JSON_THROW_ON_ERROR
        );

        $this->assertStringNotContainsString(
            'test-secret',
            $json
        );

        $this->assertStringNotContainsString(
            'test-user',
            $json
        );
    }

}
