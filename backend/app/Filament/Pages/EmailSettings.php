<?php

namespace App\Filament\Pages;

use App\Services\Email\EmailSettingsService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class EmailSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.email-settings';

    protected static ?string $title = 'Email delivery';

    protected static ?string $navigationLabel = 'Email delivery';

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-envelope';

    protected static ?int $navigationSort = 4;

    public ?array $data = [];

    public bool $hasSavedCredentials = false;

    public function mount(): void
    {
        $this->authorizePlatformAdministrator();
        $settings = app(EmailSettingsService::class)
            ->safeConfiguration();

        $this->hasSavedCredentials =
            (bool) ($settings['has_password'] ?? false);

        $this->form->fill([
            'provider' => $settings['provider'] ?? 'smtp',
            'host' => $settings['host'] ?? '',
            'port' => $settings['port'] ?? 587,
            'encryption' => $settings['encryption'] ?? 'tls',
            'username' => '',
            'password' => '',
            'from_address' => $settings['from_address'] ?? '',
            'from_name' => $settings['from_name'] ?? 'GapPilot',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Provider')
                    ->description(
                        'Configure the SMTP transport used for ' .
                        'transactional account notifications.'
                    )
                    ->schema([
                        Select::make('provider')
                            ->label('Email provider')
                            ->options([
                                'smtp' => 'Custom SMTP',
                                'zoho' => 'Zoho Mail',
                                'smtp2go' => 'SMTP2GO',
                            ])
                            ->required()
                            ->native(false),

                        Select::make('encryption')
                            ->label('Connection security')
                            ->options([
                                'tls' => 'STARTTLS',
                                'ssl' => 'Implicit TLS',
                            ])
                            ->required()
                            ->native(false),

                        TextInput::make('host')
                            ->label('SMTP hostname')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('port')
                            ->label('SMTP port')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Authentication')
                    ->description(
                        'Stored credentials are never displayed. ' .
                        'Leave fields empty to retain credentials ' .
                        'when updating the same provider.'
                    )
                    ->schema([
                        TextInput::make('username')
                            ->label('SMTP username')
                            ->autocomplete(false)
                            ->maxLength(1024),

                        TextInput::make('password')
                            ->label('Password or SMTP API key')
                            ->password()
                            ->autocomplete('new-password')
                            ->maxLength(4096),
                    ])
                    ->columns(2),

                Section::make('Sender identity')
                    ->schema([
                        TextInput::make('from_name')
                            ->label('Sender name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('from_address')
                            ->label('Sender email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    private function authorizePlatformAdministrator(): void
    {
        $user = auth('web')->user();

        abort_unless(
            $user !== null
                && \App\Models\PlatformAdministrator::query()
                    ->where('user_id', $user->id)
                    ->whereNull('revoked_at')
                    ->exists(),
            403
        );
    }

    public function save(): void
    {
        $this->authorizePlatformAdministrator();
        $this->resetValidation();

        try {
            $input = $this->form->getState();

            app(EmailSettingsService::class)->saveAudited(
                $input,
                auth('web')->user()
            );

            $this->data['username'] = '';
            $this->data['password'] = '';

            $this->hasSavedCredentials = true;

            Notification::make()
                ->title('Email configuration saved')
                ->body(
                    'The configuration is stored securely. ' .
                    'Email delivery remains disabled.'
                )
                ->success()
                ->send();

        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError(
                    'data.' . $field,
                    $messages[0]
                );
            }
        }
    }
}
