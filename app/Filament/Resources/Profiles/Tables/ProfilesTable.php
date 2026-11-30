<?php

namespace App\Filament\Resources\Profiles\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('profile_image')
                    ->label('Foto')
                    ->disk('uploads')
                    ->visibility('public')
                    ->circular(),
                TextColumn::make('name_main')
                    ->label('Nama'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
