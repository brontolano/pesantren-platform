<?php

namespace App\Filament\Resources\CentralArticles;

use App\Filament\Resources\CentralArticles\Pages\CreateCentralArticle;
use App\Filament\Resources\CentralArticles\Pages\EditCentralArticle;
use App\Filament\Resources\CentralArticles\Pages\ListCentralArticles;
use App\Models\CentralArticle;
use App\Models\CentralArticleRevision;
use App\Models\CentralMediaFile;
use App\Support\CentralBlogAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CentralArticleResource extends Resource
{
    protected static ?string $model = CentralArticle::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $navigationLabel = 'Blog Pusat';
    protected static ?string $modelLabel = 'Artikel pusat';
    protected static ?string $pluralModelLabel = 'Artikel pusat';
    protected static string|\UnitEnum|null $navigationGroup = 'Blog Pusat';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return CentralBlogAccess::can($user, CentralBlogAccess::WRITE)
            || CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW)
            || CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH);
    }

    public static function canViewAny(): bool { return static::canAccess(); }
    public static function canCreate(): bool { return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE); }
    public static function canEdit(Model $record): bool { return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE); }
    public static function canDelete(Model $record): bool { return CentralBlogAccess::can(auth()->user(), CentralBlogAccess::WRITE); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konten artikel pusat')->schema([
                TextInput::make('title')->label('Judul')
                    ->required(fn (Get $get): bool => in_array($get('status'), ['published', 'scheduled'], true))
                    ->maxLength(255)
                    ->placeholder('Boleh dikosongkan saat menyimpan draf')
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null)
                    ->afterStateUpdated(fn (string $context, $state, callable $set): mixed => $context === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->label('Slug URL')
                    ->required(fn (Get $get): bool => in_array($get('status'), ['published', 'scheduled'], true))
                    ->maxLength(255)
                    ->unique(CentralArticle::class, 'slug', ignoreRecord: true)
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null)
                    ->prefix('/blog/'),
                Textarea::make('excerpt')->label('Ringkasan')->rows(3)->maxLength(500)
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null),
                RichEditor::make('content')
                    ->label('Isi artikel')
                    ->required(fn (Get $get): bool => in_array($get('status'), ['published', 'scheduled'], true))
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null)
                    ->toolbarButtons([
                        'attachFiles', 'bold', 'italic', 'underline', 'strike',
                        'h2', 'h3', 'bulletList', 'orderedList',
                        'blockquote', 'link', 'customBlocks',
                        'undo', 'redo',
                    ])
                    ->customBlocks([
                        \App\Filament\RichContent\CentralEmbedBlock::class,
                        \App\Filament\RichContent\CentralMediaBlock::class,
                        \App\Filament\RichContent\CentralGalleryBlock::class,
                    ])
                    ->fileAttachmentsAcceptedFileTypes(config('central_media.accepted_mimes'))
                    ->fileAttachmentsMaxSize((int) config('central_media.max_upload_mb', 1024) * 1024)
                    ->preventFileAttachmentPathTampering()
                    ->helperText('Editor visual. Gambar diunggah ke pustaka media pusat dan tetap privat sampai artikel terbit.')->columnSpanFull(),
            ])->columns(2),
            Section::make('Publikasi dan SEO')->schema([
                Select::make('status')->label('Status')->options([
                    'draft' => 'Draf',
                    'scheduled' => 'Terjadwal',
                    'published' => 'Terbit',
                ])->live()->required()->default('draft'),
                DateTimePicker::make('published_at')->label('Waktu terbit / jadwal')->seconds(false)
                    ->required(fn (Get $get): bool => $get('status') === 'scheduled')
                    ->helperText('Status Terjadwal harus memakai waktu masa depan; Terbit tanpa waktu memakai waktu saat ini.'),
                TextInput::make('meta_title')->label('Meta title')->maxLength(70)
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null),
                Textarea::make('meta_description')->label('Meta description')->rows(2)->maxLength(160)
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null),
                \Filament\Forms\Components\Hidden::make('editor_loaded_at')->dehydrated(),
                Select::make('featured_media_id')
                    ->label('Sampul dari pustaka media pusat')
                    ->options(fn (): array => CentralMediaFile::query()
                        ->whereIn('status', ['ready', 'scanning'])
                        ->where('mime_type', 'like', 'image/%')
                        ->orderBy('original_name')
                        ->pluck('original_name', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Pilih gambar dari Pustaka Media Pusat. Sampul baru tetap privat sampai versi artikel terbit.'),
                TextInput::make('featured_image_url')
                    ->label('Sampul legacy (URL atau path lama)')
                    ->maxLength(2048)
                    ->helperText('Dipertahankan untuk artikel lama. Sampul dari Pustaka Media akan diprioritaskan jika dipilih.'),
                Textarea::make('featured_alt_text')
                    ->label('Teks alternatif sampul')
                    ->rows(2)
                    ->maxLength(500)
                    ->live(debounce: 1200)
                    ->afterStateUpdatedJs(fn (string $operation): ?string => $operation === 'edit' ? static::centralArticleAutosaveScript() : null)
                    ->helperText('Jelaskan isi atau fungsi sampul untuk pembaca layar. Kosongkan untuk memakai teks alternatif dari media atau judul artikel.')
                    ->columnSpanFull(),
                FileUpload::make('featured_upload')
                    ->label('Unggah sampul baru ke pustaka')
                    ->disk(config('central_media.disk', 'platform-private'))
                    ->directory(config('central_media.directory', 'blog/media'))
                    ->visibility('private')
                    ->storeFileNamesIn('featured_upload_original_name')
                    ->image()
                    ->imageEditor()
                    ->maxSize((int) config('central_media.max_upload_mb', 1024) * 1024)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/gif', 'image/webp'])
                    ->helperText('File akan menjadi item media pusat ketika formulir disimpan. Format gambar dan batas konfigurasi media berlaku.')
                    ->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->emptyStateHeading('Belum ada artikel pusat')
            ->emptyStateDescription('Buat draf pertama untuk blog Pesantren.online.')
            ->emptyStateActions([
                Action::make('createFromEmpty')
                    ->label('Tulis artikel pertama')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => static::canCreate())
                    ->url(fn (): string => url('/platform/central-articles/create')),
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
                TextColumn::make('title')->label('Judul')->searchable()->sortable()->limit(55)->placeholder('Tanpa judul')
                    ->description(fn (CentralArticle $record): ?string => $record->hasDraftChanges() ? 'Ada perubahan draf' : null),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('published_at')->label('Terbit')->dateTime('d M Y H:i')->sortable()->placeholder('Belum terbit'),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable(),
            ])->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'draft' => 'Draf',
                    'scheduled' => 'Terjadwal',
                    'published' => 'Terbit',
                ]),
            ])->actions([
                Action::make('viewPublic')
                    ->label('Lihat artikel')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(fn (CentralArticle $record): bool => $record->isPubliclyAvailable())
                    ->url(fn (CentralArticle $record): string => route('public.blog.show', $record->slug))
                    ->openUrlInNewTab(),
                Action::make('preview')->label('Pratinjau draf')->icon('heroicon-o-eye')
                    ->visible(fn (): bool => CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PREVIEW))
                    ->url(fn (CentralArticle $record): string => route('public.blog.preview', $record->getKey()))
                    ->openUrlInNewTab(),
                Action::make('history')
                    ->label('Riwayat revisi')
                    ->icon('heroicon-o-clock')
                    ->modalHeading(fn (CentralArticle $record): string => 'Riwayat revisi · '.($record->title ?: 'Tanpa judul'))
                    ->modalContent(fn (CentralArticle $record) => view(
                        'filament.resources.central-articles.revisions',
                        [
                            'revisions' => CentralArticleRevision::query()
                                ->where('central_article_id', $record->getKey())
                                ->with('actor')
                                ->latest('revision_number')
                                ->get(),
                        ],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalWidth('5xl'),
                Action::make('publishDraft')
                    ->label('Terbitkan perubahan')
                    ->icon('heroicon-o-arrow-up-circle')
                    ->color('success')
                    ->visible(fn (CentralArticle $record): bool => CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH)
                        && $record->status === 'published' && $record->hasDraftChanges())
                    ->requiresConfirmation()
                    ->modalHeading('Terbitkan perubahan draf?')
                    ->modalDescription('Versi publik lama diganti oleh isi draf. Jika slug draf berbeda, URL lama tetap dipertahankan.')
                    ->action(function (CentralArticle $record): void {
                        abort_unless(CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH), 403);

                        $payload = $record->draftPayload();
                        app(\App\Services\CentralMediaLibrary::class)->assertPublishableContent(
                            $payload['content'] ?? null,
                            isset($payload['featured_media_id']) ? (int) $payload['featured_media_id'] : null,
                        );
                        $record->forceFill([
                            'title' => $payload['title'],
                            'excerpt' => $payload['excerpt'],
                            'content' => $payload['content'],
                            'featured_image_url' => $payload['featured_image_url'],
                            'featured_alt_text' => $payload['featured_alt_text'],
                            'featured_media_id' => $payload['featured_media_id'],
                            'meta_title' => $payload['meta_title'],
                            'meta_description' => $payload['meta_description'],
                            'category' => $payload['category'] ?? null,
                            'tags' => $payload['tags'] ?? [],
                            'published_at' => $record->published_at ?? now(),
                            'published_by_user_id' => auth()->id(),
                            'updated_by_user_id' => auth()->id(),
                            'draft_title' => null,
                            'draft_slug' => null,
                            'draft_excerpt' => null,
                            'draft_content' => null,
                            'draft_featured_image_url' => null,
                            'draft_featured_alt_text' => null,
                            'draft_featured_media_id' => null,
                            'draft_featured_media_cleared' => false,
                            'draft_meta_title' => null,
                            'draft_meta_description' => null,
                            'draft_category' => null,
                            'draft_category_cleared' => false,
                            'draft_tags' => null,
                            'draft_updated_at' => null,
                            'draft_updated_by_user_id' => null,
                        ])->save();

                        $mediaLibrary = app(\App\Services\CentralMediaLibrary::class);
                        $mediaLibrary->syncArticleReferences($record, 'published', $record->content);
                        $mediaLibrary->syncArticleReferences($record, 'draft', null);
                        $mediaLibrary->syncFeaturedReference($record, 'published', $record->featured_media_id);
                        $mediaLibrary->syncFeaturedReference($record, 'draft', null);
                        app(\App\Services\CentralArticleRevisionService::class)->record($record, 'draft_published');

                        app(\App\Services\AuditLogger::class)->log('central_article.draft_published', auth()->user(), $record, [
                            'article_id' => $record->getKey(),
                            'slug' => $record->slug,
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->title('Perubahan draf diterbitkan')
                            ->success()
                            ->send();
                    }),
                Action::make('cancelSchedule')
                    ->label('Batalkan jadwal')
                    ->icon('heroicon-o-calendar-days')
                    ->color('warning')
                    ->visible(fn (CentralArticle $record): bool => CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH)
                        && $record->status === 'scheduled')
                    ->requiresConfirmation()
                    ->action(function (CentralArticle $record): void {
                        abort_unless(CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH), 403);
                        $record->forceFill([
                            'status' => 'draft',
                            'published_at' => null,
                            'updated_by_user_id' => auth()->id(),
                        ])->save();
                        $library = app(\App\Services\CentralMediaLibrary::class);
                        $library->syncArticleReferences($record, 'published', null);
                        $library->syncFeaturedReference($record, 'published', null);
                        $library->syncArticleReferences($record, 'draft', $record->content);
                        $library->syncFeaturedReference($record, 'draft', $record->featured_media_id);
                        app(\App\Services\CentralArticleRevisionService::class)->record($record, 'schedule_cancelled');
                    }),
                Action::make('withdraw')
                    ->label('Tarik publikasi')
                    ->icon('heroicon-o-archive-box')
                    ->color('danger')
                    ->visible(fn (CentralArticle $record): bool => CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH)
                        && $record->status === 'published')
                    ->requiresConfirmation()
                    ->modalHeading('Tarik artikel dari publik?')
                    ->modalDescription('Artikel disimpan sebagai draf dan URL publik tidak lagi dapat dibuka.')
                    ->action(function (CentralArticle $record): void {
                        abort_unless(CentralBlogAccess::can(auth()->user(), CentralBlogAccess::PUBLISH), 403);
                        $record->forceFill([
                            'status' => 'draft',
                            'published_at' => null,
                            'updated_by_user_id' => auth()->id(),
                        ])->save();
                        $library = app(\App\Services\CentralMediaLibrary::class);
                        $library->syncArticleReferences($record, 'published', null);
                        $library->syncFeaturedReference($record, 'published', null);
                        $library->syncArticleReferences($record, 'draft', $record->content);
                        $library->syncFeaturedReference($record, 'draft', $record->featured_media_id);
                        app(\App\Services\CentralArticleRevisionService::class)->record($record, 'withdrawn');
                    }),
            ])->defaultSort('updated_at', 'desc');
    }

    private static function centralArticleAutosaveScript(): string
    {
        return <<<'JS'
            clearTimeout(window.centralArticleAutosaveTimer);
            window.centralArticleAutosaveTimer = setTimeout(() => {
                window.dispatchEvent(new CustomEvent('central-article-autosaving'));
                $wire.autosave();
            }, 1200);
        JS;
    }

    public static function getPages(): array
    {
        // Permukaan pengguna Blog Pusat sudah dipindahkan ke controller +
        // Inertia Theme 1. Index dipertahankan sebagai bridge untuk kontrak
        // Livewire lama, sedangkan route create/edit Filament tidak lagi
        // didaftarkan agar tidak mengambil alih editor custom.
        return [
            'index' => ListCentralArticles::route('/'),
        ];
    }
}
