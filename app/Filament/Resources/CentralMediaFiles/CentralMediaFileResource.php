<?php

namespace App\Filament\Resources\CentralMediaFiles;

use App\Filament\Resources\CentralMediaFiles\Pages\CreateCentralMediaFile;
use App\Filament\Resources\CentralMediaFiles\Pages\EditCentralMediaFile;
use App\Filament\Resources\CentralMediaFiles\Pages\ListCentralMediaFiles;
use App\Models\CentralMediaFile;
use App\Support\CentralBlogAccess;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CentralMediaFileResource extends Resource
{
    protected static ?string $model = CentralMediaFile::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'Pustaka Media';
    protected static ?string $modelLabel = 'Media pusat';
    protected static ?string $pluralModelLabel = 'Media pusat';
    protected static string|\UnitEnum|null $navigationGroup = 'Blog Pusat';
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE)
            || CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PREVIEW);
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE) && ! $record->isReferenced();
    }

    public static function canEdit(Model $record): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE);
    }

    public static function canRestore(Model $record): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE);
    }

    public static function canForceDelete(Model $record): bool
    {
        return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE) && ! $record->isReferenced();
    }

    public static function deletionBlockedReason(CentralMediaFile $record): ?string
    {
        return $record->isReferenced()
            ? 'Media masih dipakai artikel. Lepaskan semua referensi sebelum menghapus.'
            : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('upload')
                ->label('Unggah media')
                ->multiple()
                ->visibleOn('create')
                ->disk(config('central_media.disk', 'platform-private'))
                ->directory(config('central_media.directory', 'blog/media'))
                ->visibility('private')
                // Disk pusat bersifat private dan tidak menyediakan URL preview
                // publik. Pratinjau media dilakukan dari Pustaka Media melalui
                // CentralBlogMediaController setelah autentikasi.
                ->previewable(false)
                ->storeFileNamesIn('original_name')
                ->acceptedFileTypes(config('central_media.accepted_mimes', []))
                ->maxSize((int) config('central_media.max_upload_mb', 1024) * 1024)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->helperText('Pilih beberapa berkas sekaligus. Setiap berkas divalidasi di server; media pusat terpisah dari pustaka tenant dan tetap privat sampai direferensikan artikel terbit.')
                ->columnSpanFull(),
            Textarea::make('alt_text')
                ->label('Teks alternatif')
                ->rows(2)
                ->maxLength(500)
                ->helperText('Wajib diisi untuk gambar yang menyampaikan informasi.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada media pusat')
            ->emptyStateDescription('Unggah gambar, dokumen, audio, atau video untuk dipakai pada konten Blog Pusat.')
            ->emptyStateActions([
                Action::make('uploadFromEmpty')
                    ->label('Unggah media')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn (): bool => static::canAccess())
                    ->url(fn (): string => static::getUrl('create')),
                Action::make('clearSearchFromEmpty')
                    ->label('Hapus filter')
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn ($livewire): bool => method_exists($livewire, 'hasTableSearch') && $livewire->hasTableSearch())
                    ->action(function ($livewire): void {
                        if (method_exists($livewire, 'resetTableSearch')) {
                            $livewire->resetTableSearch();
                        }
                    }),
            ])
            ->columns([
                ImageColumn::make('preview')
                    ->label('')
                    ->square()
                    ->size(48)
                    ->state(fn (CentralMediaFile $record): ?string => str_starts_with($record->mime_type, 'image/')
                        ? route('public.blog.media', ['key' => $record->key])
                        : null)
                    ->toggleable(),
                TextColumn::make('original_name')->label('Nama file')->searchable()->wrap(),
                TextColumn::make('mime_type')->label('Tipe')->badge()->color('info'),
                TextColumn::make('size_bytes')->label('Ukuran')
                    ->formatStateUsing(fn (int $state): string => static::humanBytes($state))
                    ->sortable(),
                TextColumn::make('dimensions')
                    ->label('Dimensi')
                    ->state(fn (CentralMediaFile $record): string => $record->width && $record->height
                        ? $record->width.' × '.$record->height.' px'
                        : '—')
                    ->toggleable(),
                TextColumn::make('duration_seconds')
                    ->label('Durasi')
                    ->state(fn (CentralMediaFile $record): string => $record->duration_seconds !== null
                        ? static::humanDuration((int) $record->duration_seconds)
                        : '—')
                    ->toggleable(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('references_count')->label('Referensi')->counts('references')->sortable(),
                TextColumn::make('created_at')->label('Diunggah')->since()->sortable(),
                TextColumn::make('deleted_at')->label('Dihapus')->since()->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')->label('Status')->options([
                    'ready' => 'Siap',
                    'scanning' => 'Sedang dipindai',
                    'rejected' => 'Ditolak scanner',
                ]),
                SelectFilter::make('mime_type')->label('Jenis')->options([
                    'image/jpeg' => 'Gambar JPEG',
                    'image/png' => 'Gambar PNG',
                    'image/gif' => 'Gambar GIF',
                    'image/webp' => 'Gambar WebP',
                    'application/pdf' => 'PDF',
                    'audio/mpeg' => 'Audio MP3',
                    'audio/ogg' => 'Audio OGG',
                    'audio/wav' => 'Audio WAV',
                    'video/mp4' => 'Video MP4',
                    'video/webm' => 'Video WebM',
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Action::make('edit')
                    ->label('Edit metadata')
                    ->icon('heroicon-o-pencil-square')
                    ->visible(fn (): bool => CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE))
                    ->url(fn (CentralMediaFile $record): string => static::getUrl('edit', ['record' => $record])),
                Action::make('open')
                    ->label('Pratinjau')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (CentralMediaFile $record): string => route('public.blog.media', ['key' => $record->key]), shouldOpenInNewTab: true),
                Action::make('usage')
                    ->label('Pemakaian')
                    ->icon('heroicon-o-link')
                    ->visible(fn (CentralMediaFile $record): bool => $record->isReferenced())
                    ->modalHeading('Artikel yang memakai media ini')
                    ->modalContent(fn (CentralMediaFile $record) => view(
                        'filament.resources.central-media-files.usage',
                        ['references' => $record->references()->with('article')->latest()->get()],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('deleteBlocked')
                    ->label('Hapus terkunci')
                    ->icon('heroicon-o-lock-closed')
                    ->color('gray')
                    ->disabled()
                    ->visible(fn (CentralMediaFile $record): bool => static::deletionBlockedReason($record) !== null)
                    ->tooltip(fn (CentralMediaFile $record): ?string => static::deletionBlockedReason($record)),
                DeleteAction::make()
                    ->visible(fn (CentralMediaFile $record): bool => static::canDelete($record)),
                RestoreAction::make(),
                ForceDeleteAction::make()
                    ->visible(fn (CentralMediaFile $record): bool => static::canForceDelete($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCentralMediaFiles::route('/'),
        ];
    }

    private static function humanBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($bytes / 1024 / 1024, 1, ',', '.').' MB';
    }

    private static function humanDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remaining = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $remaining)
            : sprintf('%d:%02d', $minutes, $remaining);
    }
}
