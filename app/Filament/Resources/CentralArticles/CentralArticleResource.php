<?php

namespace App\Filament\Resources\CentralArticles;

use App\Filament\Resources\CentralArticles\Pages\CreateCentralArticle;
use App\Filament\Resources\CentralArticles\Pages\EditCentralArticle;
use App\Filament\Resources\CentralArticles\Pages\ListCentralArticles;
use App\Models\CentralArticle;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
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
    protected static ?string $navigationLabel = 'Blog pusat';
    protected static ?string $modelLabel = 'Artikel pusat';
    protected static ?string $pluralModelLabel = 'Artikel pusat';
    protected static string|\UnitEnum|null $navigationGroup = 'Komunikasi & Dukungan';
    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool { return static::canAccess(); }
    public static function canAccess(): bool { return auth()->user()?->isPlatformSuperAdmin() ?? false; }
    public static function canCreate(): bool { return static::canAccess(); }
    public static function canEdit(Model $record): bool { return static::canAccess(); }
    public static function canDelete(Model $record): bool { return static::canAccess(); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konten artikel pusat')->schema([
                TextInput::make('title')->label('Judul')->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn (string $context, $state, callable $set): mixed => $context === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->label('Slug URL')->required()->maxLength(255)->unique(CentralArticle::class, 'slug', ignoreRecord: true)->prefix('/blog/'),
                Textarea::make('excerpt')->label('Ringkasan')->rows(3)->maxLength(500),
                Textarea::make('content')->label('Isi artikel')->rows(16)->required()
                    ->helperText('Gunakan teks biasa agar artikel pusat aman dan mudah direview sebelum terbit.')->columnSpanFull(),
            ])->columns(2),
            Section::make('Publikasi dan SEO')->schema([
                Select::make('status')->label('Status')->options(['draft' => 'Draf', 'published' => 'Terbit'])->required()->default('draft'),
                DateTimePicker::make('published_at')->label('Waktu terbit')->seconds(false),
                TextInput::make('meta_title')->label('Meta title')->maxLength(70),
                Textarea::make('meta_description')->label('Meta description')->rows(2)->maxLength(160),
                TextInput::make('featured_image_url')->label('URL gambar sampul')->url()->maxLength(2048)->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->emptyStateHeading('Belum ada artikel pusat')
            ->emptyStateDescription('Buat draf pertama untuk blog Pesantren.online.')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->sortable()->limit(55),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('published_at')->label('Terbit')->dateTime('d M Y H:i')->sortable()->placeholder('Belum terbit'),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable(),
            ])->filters([
                SelectFilter::make('status')->label('Status')->options(['draft' => 'Draf', 'published' => 'Terbit']),
            ])->actions([
                Action::make('preview')->label('Pratinjau')->icon('heroicon-o-eye')
                    ->url(fn (CentralArticle $record): string => route('public.blog.preview', $record->getKey()))
                    ->openUrlInNewTab(),
            ])->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCentralArticles::route('/'),
            'create' => CreateCentralArticle::route('/create'),
            'edit' => EditCentralArticle::route('/{record}/edit'),
        ];
    }
}
