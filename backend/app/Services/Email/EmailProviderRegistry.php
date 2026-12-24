<?php

namespace App\Services\Email;

final class EmailProviderRegistry
{
    public const PROVIDERS = [
        'zoho',
        'gmail',
        'outlook',
        'smtp2go',
        'smtp',
    ];

    public const SMTP_PROVIDERS = [
        'zoho',
        'smtp2go',
        'smtp',
    ];

    public static function supports(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true);
    }

    public static function requiresOAuth(string $provider): bool
    {
        return in_array($provider, ['gmail', 'outlook'], true);
    }

    public static function supportsCurrentTransport(string $provider): bool
    {
        return in_array($provider, self::SMTP_PROVIDERS, true);
    }
}
