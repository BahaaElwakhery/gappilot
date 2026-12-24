<?php

namespace App\Filament\Pages;

use App\Models\Organization;
use App\Models\PlatformAdminAuditLog;
use App\Models\Project;
use App\Models\User;
use Filament\Pages\Page;

class PlatformDashboard extends Page
{
    protected string $view = 'filament.pages.platform-dashboard';

    protected static ?string $title = 'Overview';

    protected static ?string $navigationLabel = 'Overview';

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 1;

    public function metrics(): array
    {
        return [
            'users' => User::query()->count(),
            'organizations' => Organization::query()->count(),
            'projects' => Project::query()->count(),
            'admin_events' => PlatformAdminAuditLog::query()->count(),
        ];
    }
}
