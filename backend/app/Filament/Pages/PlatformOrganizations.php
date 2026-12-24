<?php

namespace App\Filament\Pages;

use App\Models\Organization;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class PlatformOrganizations extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.platform-organizations';

    protected static ?string $title = 'Organizations';

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(Organization::query())
            ->columns([
                TextColumn::make('name')
                    ->label('Organization')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}
