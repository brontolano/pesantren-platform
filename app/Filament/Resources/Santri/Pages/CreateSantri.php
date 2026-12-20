<?php

namespace App\Filament\Resources\Santri\Pages;

use App\Filament\Resources\Santri\SantriResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Kesantrian\Services\SantriService;

class CreateSantri extends CreateRecord
{
    protected static string $resource = SantriResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SantriService::class)->create($data, auth()->id());
    }
}
