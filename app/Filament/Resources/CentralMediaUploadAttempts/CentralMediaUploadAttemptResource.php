<?php

namespace App\Filament\Resources\CentralMediaUploadAttempts;

use App\Filament\Resources\CentralMediaFiles\CentralMediaFileResource;
use App\Filament\Resources\CentralMediaUploadAttempts\Pages\ListCentralMediaUploadAttempts;
use App\Models\CentralMediaUploadAttempt;
use App\Services\CentralMediaLibrary;
use App\Support\CentralBlogAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CentralMediaUploadAttemptResource extends Resource
{
    protected static ?string $model = CentralMediaUploadAttempt::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';
    protected static ?string $navigationLabel = 'Upload media gagal';
    protected static ?string $modelLabel = 'Percobaan upload';
    protected static ?string $pluralModelLabel = 'Upload media gagal';
    protected static string|\UnitEnum|null $navigationGroup = 'Blog Pusat';
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE);
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Riwayat upload gagal tetap tersedia dari aksi retry di Pustaka Media,
        // tetapi bukan item sidebar tersendiri dalam PRD baru.
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('status', [
            CentralMediaUploadAttempt::STATUS_FAILED,
            CentralMediaUploadAttempt::STATUS_REJECTED,
            CentralMediaUploadAttempt::STATUS_EXHAUSTED,
            CentralMediaUploadAttempt::STATUS_EXPIRED,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Tidak ada upload media yang gagal')
            ->emptyStateDescription('Kegagalan sementara akan muncul di sini setelah proses upload selesai.')
            ->emptyStateActions([
                Action::make('library')
                    ->label('Kembali ke Pustaka Media')
                    ->icon('heroicon-o-photo')
                    ->url(fn (): string => CentralMediaFileResource::getUrl('index')),
            ])
            ->columns([
                TextColumn::make('original_name')->label('Nama file')->searchable()->wrap(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        CentralMediaUploadAttempt::STATUS_FAILED => 'Gagal, dapat dicoba lagi',
                        CentralMediaUploadAttempt::STATUS_REJECTED => 'Gagal permanen, unggah ulang',
                        CentralMediaUploadAttempt::STATUS_EXHAUSTED => 'Batas retry tercapai, unggah ulang',
                        CentralMediaUploadAttempt::STATUS_EXPIRED => 'Kedaluwarsa, unggah ulang',
                        default => $state,
                    }),
                TextColumn::make('failure_reason')->label('Alasan')->wrap()->placeholder('—'),
                TextColumn::make('attempts')->label('Percobaan')->sortable(),
                TextColumn::make('expires_at')->label('Berlaku sampai')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    CentralMediaUploadAttempt::STATUS_FAILED => 'Dapat dicoba lagi',
                    CentralMediaUploadAttempt::STATUS_REJECTED => 'Gagal permanen',
                    CentralMediaUploadAttempt::STATUS_EXHAUSTED => 'Batas retry tercapai',
                    CentralMediaUploadAttempt::STATUS_EXPIRED => 'Kedaluwarsa',
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Action::make('retry')
                    ->label('Coba lagi')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (CentralMediaUploadAttempt $record): bool => $record->status === CentralMediaUploadAttempt::STATUS_FAILED
                        && $record->expires_at?->isFuture()
                        && $record->attempts < max(1, (int) config('central_media.registration_retry_max_attempts', 3)))
                    ->requiresConfirmation()
                    ->action(function (CentralMediaUploadAttempt $record): void {
                        abort_unless(static::canAccess(), 403);
                        $result = app(CentralMediaLibrary::class)->retryRegistration($record->token);

                        $notification = Notification::make()->title($result['message']);
                        if ($result['status'] === CentralMediaUploadAttempt::STATUS_REGISTERED) {
                            $notification->success();
                        } elseif (in_array($result['status'], [
                            CentralMediaUploadAttempt::STATUS_EXPIRED,
                            CentralMediaUploadAttempt::STATUS_REJECTED,
                            CentralMediaUploadAttempt::STATUS_EXHAUSTED,
                        ], true)) {
                            $notification->danger();
                        } else {
                            $notification->warning();
                        }
                        $notification->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCentralMediaUploadAttempts::route('/'),
        ];
    }
}
