<?php

namespace App\Services\Projects;

use Illuminate\Validation\ValidationException;

class WebsiteUrlValidator
{
    public function validate(string $input): array
    {
        $input = trim($input);

        if (
            strlen($input) > 2048 ||
            preg_match('/[\x00-\x20\x7f]/', $input)
        ) {
            $this->reject();
        }

        $parts = parse_url($input);

        if (! is_array($parts)) {
            $this->reject();
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));

        if (! in_array($scheme, ['http', 'https'], true)) {
            $this->reject();
        }

        if (
            $host === '' ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            isset($parts['fragment'])
        ) {
            $this->reject();
        }

        if (
            filter_var($host, FILTER_VALIDATE_IP) ||
            $host === 'localhost' ||
            str_ends_with($host, '.localhost') ||
            str_ends_with($host, '.local') ||
            str_ends_with($host, '.internal')
        ) {
            $this->reject();
        }

        if (
            strlen($host) > 253 ||
            ! str_contains($host, '.') ||
            ! preg_match(
                '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                $host
            )
        ) {
            $this->reject();
        }

        $port = $parts['port'] ?? null;

        if (
            $port !== null &&
            ! in_array($port, [80, 443], true)
        ) {
            $this->reject();
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return [
            'url' => $scheme.'://'.$host.$path.$query,
            'host' => $host,
        ];
    }

    private function reject(): never
    {
        throw ValidationException::withMessages([
            'website_url' => ['Enter a valid public HTTP or HTTPS website URL.'],
        ]);
    }
}
