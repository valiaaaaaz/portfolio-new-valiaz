<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SocialLink;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Project', Project::count())
                ->description(Project::where('is_published', true)->count().' tampil di website')
                ->descriptionIcon('heroicon-m-eye')
                ->color('primary'),
            Stat::make('Skills', Skill::count())
                ->description('Keahlian di bagian About')
                ->descriptionIcon('heroicon-m-bolt')
                ->color('success'),
            Stat::make('Sosial Media', SocialLink::count())
                ->description('Link aktif')
                ->descriptionIcon('heroicon-m-link')
                ->color('warning'),
        ];
    }
}
