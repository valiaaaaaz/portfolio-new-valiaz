<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestProjects extends TableWidget
{
    protected static ?string $heading = 'Project terbaru';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Project::query()->latest()->limit(5))
            ->columns([
                ImageColumn::make('main_image')->label('Gambar')->disk('uploads')->square(),
                TextColumn::make('title')->label('Judul'),
                TextColumn::make('tag')->badge(),
                TextColumn::make('created_at')->label('Dibuat')->since(),
            ])
            ->paginated(false);
    }
}
