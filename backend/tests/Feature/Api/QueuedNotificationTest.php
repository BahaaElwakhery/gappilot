<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QueuedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_notification_is_queued(): void
    {
        config(['queue.default' => 'database']);

        $user = User::factory()->unverified()->create();

        $user->sendEmailVerificationNotification();

        $this->assertSame(1, DB::table('jobs')->count());
    }
}
