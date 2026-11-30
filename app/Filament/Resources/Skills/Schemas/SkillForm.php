<?php

namespace App\Filament\Resources\Skills\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SkillForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('icon')
                    ->label('Ikon')
                    ->options([
                        'fas fa-cube' => 'Kubus (3D Modeling)',
                        'fas fa-lightbulb' => 'Lampu (Lighting)',
                        'fas fa-gamepad' => 'Gamepad (Game Design)',
                        'fas fa-diagram-project' => 'Diagram (Project Management)',
                        'fas fa-code' => 'Kode (Scripting)',
                        'fas fa-paintbrush' => 'Kuas (Desain)',
                        'fas fa-mountain-sun' => 'Gunung (Environment)',
                        'fas fa-wand-magic-sparkles' => 'Efek (FX)',
                        'fas fa-camera' => 'Kamera',
                        'fas fa-users' => 'Tim / Kolaborasi',
                        'fas fa-bolt' => 'Petir (Optimasi)',
                        'fas fa-star' => 'Bintang',
                    ])
                    ->searchable()
                    ->required(),
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(60),
                TextInput::make('description')
                    ->label('Deskripsi singkat')
                    ->required()
                    ->maxLength(160)
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),
            ]);
    }
}
