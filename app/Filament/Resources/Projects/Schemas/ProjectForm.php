<?php

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Project')
                    ->description('Teks yang tampil di kartu project.')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        TextInput::make('title')->label('Judul')->required()->maxLength(120),
                        TextInput::make('tag')->label('Tag')->maxLength(50),
                        Textarea::make('description')->label('Deskripsi')->required()->rows(5)->columnSpanFull(),
                        TagsInput::make('features')->label('Fitur')
                            ->helperText('Ketik lalu tekan Enter untuk menambah.')
                            ->columnSpanFull(),
                        TextInput::make('link_url')->label('Link')->url(),
                        TextInput::make('link_label')->label('Label tombol')->default('View Experience'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Gambar')
                    ->description('Seret dan lepas gambar ke kotak di bawah.')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        FileUpload::make('main_image')
                            ->label('Gambar utama')
                            ->image()
                            ->imageEditor()
                            ->disk('uploads')
                            ->directory('projects')
                            ->visibility('public')
                            ->required(),
                        FileUpload::make('gallery')
                            ->label('Thumbnail')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->panelLayout('grid')
                            ->disk('uploads')
                            ->directory('projects')
                            ->visibility('public'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Pengaturan')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        Toggle::make('is_published')->label('Tampilkan di website')->default(true),
                        TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
