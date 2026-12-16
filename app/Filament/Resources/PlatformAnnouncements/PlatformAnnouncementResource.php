<?php

namespace App\Filament\Resources\PlatformAnnouncements;

use App\Filament\Resources\PlatformAnnouncements\Pages\CreatePlatformAnnouncement;
use App\Filament\Resources\PlatformAnnouncements\Pages\EditPlatformAnnouncement;
use App\Filament\Resources\PlatformAnnouncements\Pages\ListPlatformAnnouncements;
use App\Models\PlatformAnnouncement;
use App\Models\Tenant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PlatformAnnouncementResource extends Resource
{
    protected static ?string $model = PlatformAnnouncement::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Pengumuman Platform';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static string|UnitEnum|null $navigationGroup = 'Komunikasi & Dukungan';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Isi pengumuman')->columns(2)->schema([
                TextInput::make('title')->label('Judul')->required()->maxLength(180)->columnSpanFull(),
                Textarea::make('body')->label('Pesan untuk tenant')->rows(6)->required()->maxLength(10000)->columnSpanFull(),
                Textarea::make('impact_summary')->label('Dampak bagi tenant')->rows(3)->maxLength(2000)
                    ->required(fn (callable $get): bool => $get('category') === 'teknis')
                    ->helperText('Wajib untuk informasi teknis; jelaskan layanan atau pekerjaan yang terdampak.'),
                Textarea::make('action_required')->label('Tindakan tenant')->rows(3)->maxLength(2000)
                    ->required(fn (callable $get): bool => $get('category') === 'teknis')
                    ->helperText('Wajib untuk informasi teknis; tulis langkah yang perlu dilakukan penerima.'),
                TextInput::make('support_note')->label('Kanal bantuan')->maxLength(500)
                    ->helperText('Opsional, misalnya “Balas tiket #... melalui Pusat Bantuan”.'),
                Select::make('category')->label('Jenis informasi')->options([
                    'informasi' => 'Informasi', 'teknis' => 'Informasi teknis', 'pembaruan' => 'Pembaruan layanan',
                ])->required()->default('informasi'),
                Select::make('priority')->label('Tingkat perhatian')->options([
                    'normal' => 'Biasa', 'penting' => 'Penting', 'mendesak' => 'Mendesak',
                ])->required()->default('normal'),
            ]),
            Section::make('Penerima dan waktu')->columns(2)->schema([
                Select::make('target_scope')->label('Penerima')->options([
                    'all' => 'Semua pesantren', 'tenant' => 'Satu pesantren',
                ])->live()->required()->default('all')
                    ->afterStateUpdated(fn ($state, callable $set) => $state === 'all'
                        ? $set('tenant_id', null)
                        : $set('public_visible', false)),
                Select::make('tenant_id')->label('Pesantren')->options(fn () => Tenant::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->exists('tenants', 'id')->required(fn (callable $get): bool => $get('target_scope') === 'tenant')
                    ->visible(fn (callable $get): bool => $get('target_scope') === 'tenant'),
                Toggle::make('public_visible')->label('Setujui tampil di status publik')
                    ->default(false)
                    ->disabled(fn (callable $get): bool => $get('target_scope') !== 'all')
                    ->dehydrated()
                    ->dehydrateStateUsing(fn ($state, callable $get): bool => $get('target_scope') === 'all' && (bool) $state)
                    ->helperText('Hanya centang untuk informasi yang sudah disetujui tampil kepada pengunjung umum. Pengumuman tenant-specific tetap internal.'),
                Select::make('status')->label('Status')->options(['draft' => 'Draf', 'published' => 'Terbit'])
                    ->required()->default('draft')
                    ->disabled()->dehydrated(false)
                    ->helperText('Status diubah melalui aksi Pratinjau, Terbitkan, atau Tarik terbitan.'),
                DateTimePicker::make('published_at')->label('Mulai ditampilkan')->seconds(false)
                    ->required(fn (callable $get): bool => $get('status') === 'published')
                    ->helperText('Pengumuman berstatus Terbit akan muncul mulai waktu ini.'),
                DateTimePicker::make('ends_at')->label('Akhir penayangan')->seconds(false)
                    ->after('published_at')->nullable(),
            ]),
        ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('tenant');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label('Judul')->searchable()->limit(48),
            TextColumn::make('target_scope')->label('Penerima')->badge()
                ->formatStateUsing(fn (string $state, PlatformAnnouncement $record): string => $state === 'all' ? 'Semua pesantren' : ($record->tenant?->name ?? 'Satu pesantren')),
            TextColumn::make('category')->label('Jenis')->badge(),
            TextColumn::make('priority')->label('Perhatian')->badge(),
            TextColumn::make('status')->label('Status')->badge(),
            TextColumn::make('public_visible')->label('Status publik')->badge()
                ->formatStateUsing(fn (bool $state): string => $state ? 'Disetujui' : 'Internal')
                ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            TextColumn::make('published_at')->label('Mulai')->dateTime('d M Y H:i')->placeholder('Belum dijadwalkan'),
        ])->filters([
            SelectFilter::make('status')->options(['draft' => 'Draf', 'published' => 'Terbit']),
            SelectFilter::make('category')->options(['informasi' => 'Informasi', 'teknis' => 'Informasi teknis', 'pembaruan' => 'Pembaruan layanan']),
        ])->actions([
            Action::make('preview')
                ->label('Pratinjau')
                ->icon('heroicon-o-eye')
                ->modalHeading(fn (PlatformAnnouncement $record): string => 'Pratinjau: '.$record->title)
                ->modalContent(fn (PlatformAnnouncement $record) => view('filament.platform-announcements.preview', [
                    'announcement' => $record,
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup'),
            Action::make('publish')
                ->label('Terbitkan')
                ->icon('heroicon-o-megaphone')
                ->color('success')
                ->visible(fn (PlatformAnnouncement $record): bool => $record->status === 'draft')
                ->requiresConfirmation()
                ->modalHeading('Terbitkan pengumuman?')
                ->modalDescription(fn (PlatformAnnouncement $record): string => 'Pengumuman "'.$record->title.'" akan tersedia untuk '.static::audienceLabel($record).'.')
                ->modalSubmitActionLabel('Ya, terbitkan')
                ->action(function (PlatformAnnouncement $record): void {
                    abort_unless(static::canAccess(), 403);

                    if ($record->ends_at?->isPast()) {
                        Notification::make()
                            ->title('Pengumuman sudah melewati akhir penayangan')
                            ->body('Perbarui waktu akhir penayangan sebelum menerbitkannya.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $record->forceFill([
                        'status' => 'published',
                        'published_at' => $record->published_at ?? now(),
                        'published_by_user_id' => auth()->id(),
                        'updated_by_user_id' => auth()->id(),
                    ])->save();

                    Notification::make()
                        ->title('Pengumuman diterbitkan')
                        ->success()
                        ->send();
                }),
            Action::make('withdraw')
                ->label('Tarik terbitan')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->visible(fn (PlatformAnnouncement $record): bool => $record->status === 'published')
                ->requiresConfirmation()
                ->modalHeading('Tarik pengumuman dari penerima?')
                ->modalDescription(fn (PlatformAnnouncement $record): string => 'Pengumuman "'.$record->title.'" akan kembali menjadi draf dan tidak lagi muncul di inbox tenant.')
                ->modalSubmitActionLabel('Ya, tarik terbitan')
                ->action(function (PlatformAnnouncement $record): void {
                    abort_unless(static::canAccess(), 403);

                    $record->forceFill([
                        'status' => 'draft',
                        'published_by_user_id' => null,
                        'updated_by_user_id' => auth()->id(),
                    ])->save();

                    Notification::make()
                        ->title('Pengumuman kembali menjadi draf')
                        ->success()
                        ->send();
                }),
        ])->defaultSort('created_at', 'desc');
    }

    public static function audienceLabel(PlatformAnnouncement $record): string
    {
        return $record->target_scope === 'all'
            ? 'semua pesantren'
            : ($record->tenant?->name ?? 'pesantren yang dipilih');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformAnnouncements::route('/'),
            'create' => CreatePlatformAnnouncement::route('/create'),
            'edit' => EditPlatformAnnouncement::route('/{record}/edit'),
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isPlatformSuperAdmin() ?? false;
    }
}
