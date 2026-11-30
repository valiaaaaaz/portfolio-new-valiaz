<?php

namespace App\Filament\Resources\SocialLinks\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SocialLinkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('platform')
                    ->label('Platform')
                    ->options([
                        'tiktok' => 'TikTok',
                        'instagram' => 'Instagram',
                        'discord' => 'Discord',
                        'youtube' => 'YouTube',
                        'facebook' => 'Facebook',
                        'github' => 'GitHub',
                        'linkedin' => 'LinkedIn',
                    ])
                    ->required(),
                TextInput::make('username')
                    ->label('Username (contoh: @appdod)')
                    ->required()
                    ->maxLength(60),
                TextInput::make('url')
                    ->label('Link profil')
                    ->url()
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),
            ]);
    }
}
