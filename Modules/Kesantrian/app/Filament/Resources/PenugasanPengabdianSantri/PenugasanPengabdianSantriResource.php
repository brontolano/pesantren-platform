<?php

namespace Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri;

use App\Filament\Forms\SantriSelect;
use App\Support\UiMode;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\Pages\CreatePenugasanPengabdianSantri;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\Pages\EditPenugasanPengabdianSantri;
use Modules\Kesantrian\Filament\Resources\PenugasanPengabdianSantri\Pages\ListPenugasanPengabdianSantri;
use Modules\Kesantrian\Models\PenugasanPengabdianSantri;

class PenugasanPengabdianSantriResource extends Resource
{
    protected static ?string $model = PenugasanPengabdianSantri::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'Pengabdian Santri';

    protected static ?string $modelLabel = 'Penugasan Pengabdian';

    protected static ?string $pluralModelLabel = 'Penugasan Pengabdian';

    protected static string|\UnitEnum|null $navigationGroup = 'Santri';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return UiMode::advanced() && (auth()->user()?->canAny(['view_santri', 'manage_santri']) ?? false);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->canAny(['view_santri', 'manage_santri']) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('manage_santri') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('manage_santri') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            SantriSelect::make('santri_id')->required(),
            TextInput::make('jenis_tugas')
                ->label('Jenis tugas/peran')
                ->placeholder('Pengajar, pengurus, pengasuh, atau tugas lain')
                ->required()
                ->maxLength(120),
            TextInput::make('unit')
                ->label('Unit/tugas penempatan')
                ->placeholder('Contoh: madrasah diniyah, asrama, dapur')
                ->maxLength(120),
            DatePicker::make('periode_mulai')
                ->label('Mulai bertugas')
                ->required(),
            DatePicker::make('periode_selesai')
                ->label('Selesai bertugas (opsional)')
                ->afterOrEqual('periode_mulai'),
            Toggle::make('aktif')
                ->label('Penugasan aktif')
                ->default(true)
                ->helperText('Status ini hanya berlaku untuk penugasan; tidak mengubah status utama Santri.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada penugasan pengabdian')
            ->emptyStateDescription('Tambahkan rekam tugas layanan untuk Santri; penugasan berulang dapat dicatat sebagai periode terpisah.')
            ->emptyStateIcon('heroicon-o-briefcase')
            ->columns([
                TextColumn::make('santri.nis')->label('NIS')->searchable(),
                TextColumn::make('santri.nama')->label('Santri')->searchable()->sortable(),
                TextColumn::make('jenis_tugas')->label('Tugas/peran')->searchable()->sortable(),
                TextColumn::make('unit')->label('Unit')->placeholder('—'),
                TextColumn::make('periode_mulai')->label('Mulai')->date()->sortable(),
                TextColumn::make('periode_selesai')->label('Selesai')->date()->placeholder('Belum ditentukan')->sortable(),
                TextColumn::make('status_periode')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Belum mulai' => 'info',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('periode_mulai', 'desc')
            ->actions([
                EditAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('santri');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPenugasanPengabdianSantri::route('/'),
            'create' => CreatePenugasanPengabdianSantri::route('/create'),
            'edit' => EditPenugasanPengabdianSantri::route('/{record}/edit'),
        ];
    }
}
