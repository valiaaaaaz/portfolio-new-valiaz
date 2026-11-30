<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Models\Project;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('main_image')
                    ->label('Gambar')
                    ->disk('uploads')
                    ->imageHeight(64)
                    ->visibility('public')
                    ->square(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->weight(FontWeight::Bold)
                    ->description(fn (Project $record) => $record->tag)
                    ->searchable(),
                ToggleColumn::make('is_published')
                    ->label('Tampil di website'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->striped()
            ->emptyStateHeading('Belum ada project')
            ->emptyStateDescription('Klik tombol "New project" untuk menambahkan yang pertama.')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
