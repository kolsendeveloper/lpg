<?php

namespace App\Filament\Pages;

use App\Services\AuditLogService;
use App\Services\SettingsService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.manage-settings';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperadmin();
    }

    public function mount(SettingsService $settings): void
    {
        $this->form->fill([
            'ai_kill_switch' => $settings->bool('ai_kill_switch'),
            'default_daily_limit' => $settings->int('default_daily_limit'),
            'monthly_spend_cap' => $settings->int('monthly_spend_cap'),
            'registration_open' => $settings->bool('registration_open'),
            'maintenance_mode' => $settings->bool('maintenance_mode'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Toggle::make('ai_kill_switch')
                    ->label('AI kill switch')
                    ->helperText('Blocks all AI generation immediately when on.'),
                TextInput::make('default_daily_limit')
                    ->label('Default daily limit per user')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('monthly_spend_cap')
                    ->label('Monthly spend cap (USD)')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->helperText('AI calls are blocked when this cap is reached.'),
                Toggle::make('registration_open')
                    ->label('Registration open')
                    ->helperText('When off, new user sign-ups should be blocked.'),
                Toggle::make('maintenance_mode')
                    ->label('Maintenance mode')
                    ->helperText('When on, AI/generation actions are blocked with a friendly message.'),
            ]);
    }

    public function save(SettingsService $settings, AuditLogService $audit): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            $settings->set($key, $value);
        }

        $audit->record('settings.updated', null, $data);

        Notification::make()
            ->title('Settings saved.')
            ->success()
            ->send();
    }
}
