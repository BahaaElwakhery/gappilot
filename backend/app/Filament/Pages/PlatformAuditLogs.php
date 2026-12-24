<?php

namespace App\Filament\Pages;

use App\Models\PlatformAdminAuditLog;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class PlatformAuditLogs extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.platform-audit-logs';

    protected static ?string $title = 'Audit trail';

    protected static ?string $navigationLabel = 'Audit trail';

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-shield-check';

    protected static ?int $navigationSort = 5;

    public function table(Table $table): Table
    {
        return $table
            ->query(PlatformAdminAuditLog::query())
            ->columns([
                TextColumn::make('action')
                    ->label('Action')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('resource')
                    ->label('Resource')
                    ->searchable(),

                TextColumn::make('actor_user_id')
                    ->label('Actor ID')
                    ->placeholder('System'),

                TextColumn::make('created_at')
                    ->label('Timestamp')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50]);
    }
}
