<?php

namespace App\Filament\Resources\Profiles\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('profile_image')
                    ->label('Foto profil')
                    ->image()
                    ->disk('uploads')
                    ->directory('profile')
                    ->visibility('public')
                    ->columnSpanFull(),
                TextInput::make('greeting')
                    ->label('Sapaan')
                    ->default('Halo, Saya')
                    ->required(),
                TextInput::make('name_main')
                    ->label('Nama (bagian putih)')
                    ->default('App')
                    ->required(),
                TextInput::make('name_accent')
                    ->label('Nama (bagian berwarna)')
                    ->default('dod')
                    ->required(),
                TagsInput::make('typewriter_texts')
                    ->label('Teks yang berganti-ganti')
                    ->helperText('Ketik teks lalu tekan Enter. Tiap teks akan tampil bergantian.')
                    ->columnSpanFull(),
                TextInput::make('button_primary_label')
                    ->label('Tombol 1 (menuju About)')
                    ->default('About Me'),
                TextInput::make('button_secondary_label')
                    ->label('Tombol 2 (label)')
                    ->default('Appdod Community'),
                TextInput::make('button_secondary_url')
                    ->label('Tombol 2 (link)')
                    ->url(),
                Textarea::make('about_paragraph_1')
                    ->label('About Me - paragraf 1')
                    ->rows(6)
                    ->columnSpanFull(),
                Textarea::make('about_paragraph_2')
                    ->label('About Me - paragraf 2')
                    ->rows(6)
                    ->columnSpanFull(),
                TextInput::make('order_title')
                    ->label('Order - judul bagian')
                    ->default('Order'),
                Textarea::make('order_subtitle')
                    ->label('Order - kalimat pengantar')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('order_card_title')
                    ->label('Order - judul kartu')
                    ->default('Order Now'),
                TextInput::make('order_button_label')
                    ->label('Order - label tombol')
                    ->default('Mulai Order'),
                Textarea::make('order_card_text')
                    ->label('Order - isi kartu')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('order_url')
                    ->label('Order - link tombol (Discord/WhatsApp)')
                    ->url()
                    ->columnSpanFull(),
                TextInput::make('socmed_title')
                    ->label('Sosial Media - judul bagian')
                    ->default('Sosial Media'),
                Textarea::make('socmed_subtitle')
                    ->label('Sosial Media - kalimat pengantar')
                    ->rows(3)
                    ->columnSpanFull(),
                TagsInput::make('service_texts')
                    ->label('Layanan yang ditawarkan')
                    ->helperText('Ketik teks lalu tekan Enter. Tiap teks akan tampil bergantian.')
                    ->columnSpanFull(),
                TextInput::make('footer_text')
                    ->label('Footer - teks')
                    ->default('© 2026 Valiaz. All rights reserved.'),

            ]);
    }
}
