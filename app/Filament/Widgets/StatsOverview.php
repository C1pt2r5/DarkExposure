<?php

namespace App\Filament\Widgets;

use App\Models\Leak;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $leaksToday = Leak::whereDate('discovered_at', today())->count();
        $leaksTrend = Leak::whereDate('discovered_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(discovered_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count')
            ->toArray();

        $highRisk = Leak::where('status', 'new')
            ->where(function ($q) {
                $q->where('severity', 'critical')
                    ->orWhere('risk_score', '>=', 80);
            })->count();

        $activeClients = \App\Models\Client::where('status', 'active')->count();

        return [
            Stat::make('Leaks Detected Today', $leaksToday)
                ->description('New leaks in last 24h')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($leaksTrend)
                ->color('danger'),

            Stat::make('High Risk Active', $highRisk)
                ->description('Requires immediate attention')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),

            Stat::make('Active Clients', $activeClients)
                ->description('Monitored organizations')
                ->color('success'),
        ];
    }
}
