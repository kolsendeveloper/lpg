<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ControlStatsWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Overview';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperadmin();
    }

    public function getWidgets(): array
    {
        return [
            ControlStatsWidget::class,
        ];
    }
}
