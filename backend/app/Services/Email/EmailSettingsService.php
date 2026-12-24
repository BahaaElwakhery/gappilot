<?php

namespace App\Services\Email;

use App\Models\PlatformEmailSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class EmailSettingsService
{
    public function save(array $input): PlatformEmailSetting
    {
        $data = Validator::make($input, [
            'provider' => [
                'required',
                'string',
                Rule::in(EmailProviderRegistry::PROVIDERS),
            ],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'encryption' => [
                'nullable',
                Rule::in(['tls', 'ssl', 'none']),
            ],
            'username' => ['nullable', 'string', 'max:1024'],
            'password' => ['nullable', 'string', 'max:4096'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ])->validate();

        if (EmailProviderRegistry::requiresOAuth($data['provider'])) {
            throw ValidationException::withMessages([
                'provider' => 'OAuth integration is not yet available.',
            ]);
        }

        foreach (['host', 'port', 'encryption'] as $field) {
            if (! array_key_exists($field, $data) || $data[$field] === null) {
                throw ValidationException::withMessages([
                    $field => 'This field is required for SMTP delivery.',
                ]);
            }
        }

        if ($data['encryption'] === 'none') {
            throw ValidationException::withMessages([
                'encryption' => 'Unencrypted SMTP is not permitted.',
            ]);
        }

        return DB::transaction(function () use ($data) {
            $setting = PlatformEmailSetting::query()
                ->lockForUpdate()
                ->firstOrNew(['id' => 1]);

            $providerChanged = $setting->exists
                && $setting->provider !== $data['provider'];

            $setting->fill(collect($data)->except([
                'username',
                'password',
            ])->all());

            if ($providerChanged) {
                $setting->username = null;
                $setting->password = null;
            }

            foreach (['username', 'password'] as $field) {
                if (array_key_exists($field, $data)) {
                    $value = $data[$field];

                    if ($value === '') {
                        // Empty input means preserve on same provider.
                        // A changed provider never inherits credentials.
                        continue;
                    }

                    $setting->{$field} = $value;
                }
            }

            if (! $setting->username || ! $setting->password) {
                throw ValidationException::withMessages([
                    'password' => 'SMTP credentials are required.',
                ]);
            }

            $setting->transport = 'smtp';

            // Saving or switching providers never enables delivery.
            $setting->enabled = false;
            $setting->last_tested_at = null;
            $setting->last_test_status = null;

            $setting->save();

            return $setting;
        });
    }

    public function saveAudited(
        array $input,
        \App\Models\User $actor
    ): PlatformEmailSetting {
        return DB::transaction(function () use ($input, $actor) {
            $setting = $this->save($input);

            \App\Models\PlatformAdminAuditLog::query()->create([
                'actor_user_id' => $actor->id,
                'action' => 'platform.email_settings.updated',
                'resource' => 'platform_email_settings',
                'metadata' => [
                    'provider' => $setting->provider,
                    'enabled' => false,
                ],
            ]);

            return $setting;
        });
    }

    public function safeConfiguration(): ?array
    {
        $setting = PlatformEmailSetting::query()->find(1);

        if (! $setting) {
            return null;
        }

        return [
            'provider' => $setting->provider,
            'transport' => $setting->transport,
            'host' => $setting->host,
            'port' => $setting->port,
            'encryption' => $setting->encryption,
            'from_address' => $setting->from_address,
            'from_name' => $setting->from_name,
            'enabled' => $setting->enabled,
            'has_username' => filled($setting->username),
            'has_password' => filled($setting->password),
            'last_tested_at' => $setting->last_tested_at,
            'last_test_status' => $setting->last_test_status,
        ];
    }
}
