<?php

namespace App\Console\Commands;

use App\Models\PlatformAdministrator;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GrantPlatformAdministrator extends Command
{
    protected $signature = 'gappilot:admin-grant
        {user_id : Existing numeric user ID}
        {--confirm : Explicitly authorize this security-sensitive operation}';

    protected $description = 'Grant platform administrator access to an existing user';

    public function handle(): int
    {
        if (! $this->option('confirm')) {
            $this->error('Use --confirm to authorize this operation.');

            return self::FAILURE;
        }

        if (app()->environment('testing')) {
            // Allowed for isolated automated tests.
        } elseif (app()->environment('production')) {
            $this->warn('Production administrator provisioning requested.');
        }

        $id = filter_var(
            $this->argument('user_id'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            $this->error('A valid existing numeric user ID is required.');

            return self::FAILURE;
        }

        $user = User::query()->find($id);

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user) {
            $administrator = PlatformAdministrator::query()
                ->firstOrNew(['user_id' => $user->id]);

            $administrator->revoked_at = null;
            $administrator->save();

            PlatformAdminAuditLog::query()->create([
                'actor_user_id' => null,
                'action' => 'platform.admin.granted.cli',
                'resource' => 'platform_administrator',
                'metadata' => [
                    'target_user_id' => $user->id,
                    'source' => 'artisan',
                ],
            ]);
        });

        $this->info('Platform administrator access granted.');

        return self::SUCCESS;
    }
}
