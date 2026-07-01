<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Users', User::query()->count())
                ->description(User::query()->where('is_admin', true)->count().' administrators'),
            Stat::make('Categories', Category::query()->count())
                ->description(Category::query()->where('is_active', true)->count().' active'),
            Stat::make('Database', config('database.default'))
                ->description('Current connection driver'),
        ];
    }
}
