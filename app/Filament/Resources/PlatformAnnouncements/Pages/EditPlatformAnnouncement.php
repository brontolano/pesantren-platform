<?php

namespace App\Filament\Resources\PlatformAnnouncements\Pages;

use App\Filament\Resources\PlatformAnnouncements\PlatformAnnouncementResource;
use Filament\Resources\Pages\EditRecord;

class EditPlatformAnnouncement extends EditRecord
{
    protected static string $resource = PlatformAnnouncementResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by_user_id'] = auth()->id();

        // Form biasa hanya mengubah isi/jadwal. Status terbit dan tarik terbitan
        // harus melewati aksi tabel yang meminta konfirmasi.
        if ($this->record->status === 'published') {
            $data['status'] = 'published';
            $data['published_by_user_id'] = $this->record->published_by_user_id;
        } else {
            $data['status'] = 'draft';
            $data['published_by_user_id'] = null;
        }

        return $data;
    }
}
