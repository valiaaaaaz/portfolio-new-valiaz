<?php

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Resources\Profiles\ProfileResource;
use App\Models\Profile;
use Filament\Resources\Pages\ListRecords;

class ListProfiles extends ListRecords
{
    protected static string $resource = ProfileResource::class;

    public function mount(): void
    {
        $profile = Profile::first();

        $this->redirect(
            $profile
                ? ProfileResource::getUrl('edit', ['record' => $profile])
                : ProfileResource::getUrl('create')
        );
    }
}
