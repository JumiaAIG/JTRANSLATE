<?php

namespace App\Filament\Widgets;

use App\Models\Keys;
use App\Models\KeyTranslations;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProjectStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalProjects = Project::withoutTrashed()->count();
        $totalKeys = Keys::withoutTrashed()->count();
        $totalTranslations = KeyTranslations::withoutTrashed()->count();
        $publishedTranslations = KeyTranslations::withoutTrashed()->where('status', 'published')->count();

        $publishedPercentage = $totalTranslations > 0
            ? round(($publishedTranslations / $totalTranslations) * 100, 1)
            : 0;

        return [
            Stat::make('Total Projects', $totalProjects)
                ->description('Active translation projects')
                ->descriptionIcon('heroicon-m-rectangle-stack')
                ->color('primary'),
            Stat::make('Total Keys', number_format($totalKeys))
                ->description('Across all projects')
                ->descriptionIcon('heroicon-m-key')
                ->color('info'),
            Stat::make('Total Translations', number_format($totalTranslations))
                ->description('All language variants')
                ->descriptionIcon('heroicon-m-language')
                ->color('success'),
            Stat::make('Published', "{$publishedPercentage}%")
                ->description("{$publishedTranslations} translations published")
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('warning'),
        ];
    }
}
