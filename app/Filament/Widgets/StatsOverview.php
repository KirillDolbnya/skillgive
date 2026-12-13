<?php

namespace App\Filament\Widgets;

use App\Models\Service;
use App\Models\ServiceResponse;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $startOfMonth = now()->startOfMonth();

        $newUsersThisMonth = User::query()
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        $newServicesThisMonth = Service::query()
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        $newResponsesThisMonth = ServiceResponse::query()
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        return [
            Stat::make('Новых пользователей за месяц', $newUsersThisMonth)
                ->description('Всего в базе: ' . User::query()->count())
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),

            Stat::make('Новых услуг за месяц', $newServicesThisMonth)
                ->description('Активных сейчас: ' . Service::query()->where('is_locked', false)->count())
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('primary'),

            Stat::make('Откликов за месяц', $newResponsesThisMonth)
                ->description('За текущий календарный месяц')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('warning'),
        ];
    }
}
