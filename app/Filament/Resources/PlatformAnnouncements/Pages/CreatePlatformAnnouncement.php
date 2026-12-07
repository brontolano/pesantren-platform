<?php

namespace App\Filament\Resources\PlatformAnnouncements\Pages;

use App\Filament\Resources\PlatformAnnouncements\PlatformAnnouncementResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlatformAnnouncement extends CreateRecord
{
    protected static string $resource = PlatformAnnouncementResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Penerbitan harus melalui aksi terkonfirmasi setelah pratinjau.
        $data['status'] = 'draft';
        $data['created_by_user_id'] = auth()->id();
        $data['updated_by_user_id'] = auth()->id();
        $data['published_by_user_id'] = null;

        return $data;
    }
}
