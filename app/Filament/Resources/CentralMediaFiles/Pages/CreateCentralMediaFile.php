<?php

namespace App\Filament\Resources\CentralMediaFiles\Pages;

use App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource;
use App\Models\CentralMediaFile;
use App\Services\CentralMediaLibrary;
use App\Support\CentralBlogAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateCentralMediaFile extends CreateRecord
{
    protected static string $resource = CentralMediaFileResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE), 403);

        $paths = is_array($data['upload'] ?? null)
            ? array_values(array_filter($data['upload'], is_string(...)))
            : [(string) ($data['upload'] ?? '')];
        $paths = array_values(array_filter($paths, static fn (string $path): bool => $path !== ''));
        abort_unless($paths !== [], 422);

        $originalNames = is_array($data['original_name'] ?? null) ? $data['original_name'] : [];

        try {
            $result = app(CentralMediaLibrary::class)->registerStoredPaths(
                $paths,
                $originalNames,
                auth()->id(),
                is_string($data['alt_text'] ?? null) ? $data['alt_text'] : null,
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->implode(' ');
            if (str_contains($message, 'Kuota Pustaka Media Pusat')) {
                Notification::make()
                    ->title('Kuota Pustaka Media Pusat penuh')
                    ->body('Media orphan lama sudah dicoba dibersihkan. Ajukan upgrade tier server melalui SOP kantor sebelum menambah kuota.')
                    ->danger()
                    ->persistent()
                    ->send();
            }

            throw $exception;
        }
        $created = $result['created'];

        if ($result['failures'] !== []) {
            Notification::make()
                ->title('Sebagian media tidak tersimpan')
                ->body(implode(' ', array_values($result['failures'])))
                ->actions([
                    Action::make('viewFailedUploads')
                        ->label('Buka upload gagal')
                        ->url(route('platform.media-upload-attempts.index')),
                ])
                ->warning()
                ->persistent()
                ->send();
        }

        $first = $created[0] ?? null;
        abort_unless($first instanceof CentralMediaFile, 422);

        return $first;
    }
}
