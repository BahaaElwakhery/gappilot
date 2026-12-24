<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Bus\Queueable;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue('account-mail');
    }

    public int $tries = 3;

    public int $timeout = 30;

    public function backoff(): array
    {
        return [60, 300, 900];
    }
}
