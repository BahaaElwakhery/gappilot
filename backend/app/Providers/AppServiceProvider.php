<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        ResetPassword::createUrlUsing(function ($user, string $token) {
            $base = rtrim(
                (string) config('gappilot.public_url'),
                '/'
            );

            if ($base === '') {
                throw new \RuntimeException(
                    'GAPPILOT_PUBLIC_URL must be configured.'
                );
            }

            return $base.'/reset-password?'.
                http_build_query([
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ]);
        });

        VerifyEmail::createUrlUsing(function ($user) {
            $base = rtrim(
                (string) config('gappilot.public_url'),
                '/'
            );

            if ($base === '') {
                throw new \RuntimeException(
                    'GAPPILOT_PUBLIC_URL must be configured.'
                );
            }

            $relative = URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(60),
                [
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                ],
                absolute: false
            );

            $parts = parse_url($relative);

            if (!is_array($parts)) {
                throw new \RuntimeException(
                    'Unable to generate verification URL.'
                );
            }

            $path = $parts['path'] ?? '';
            $query = $parts['query'] ?? '';

            if (!preg_match(
                '#^/api/v1/auth/verify-email/[0-9]+/[0-9a-f]{40}$#',
                $path
            )) {
                throw new \RuntimeException(
                    'Unexpected verification route.'
                );
            }

            return $base.'/verify-email?'.
                http_build_query([
                    'path' => $path,
                    'query' => $query,
                ]);
        });

        //
    }
}
