<?php

namespace App\Filament\Resources\PlatformVisitSchedules;

use App\Filament\Resources\PlatformVisitSchedules\Pages\ListPlatformVisitSchedules;
use App\Models\PlatformVisitSchedule;
use App\Models\User;
use App\Services\PlatformVisitService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PlatformVisitScheduleResource extends Resource
{
    protected static ?string $model = PlatformVisitSchedule::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Pendampingan';

    protected static ?string $modelLabel = 'Kunjungan';

    protected static ?string $pluralModelLabel = 'Kunjungan';

    protected static string|UnitEnum|null $navigationGroup = 'Pesantren';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isPlatformSuperAdmin() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['tenant', 'officer', 'creator', 'reports']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tenant.name')->label('Mitra')->searchable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'technical' => 'Teknis',
                    'workshop' => 'Workshop',
                    'tutoring' => 'Tutor',
                    default => $state,
                }),
                TextColumn::make('scheduled_at')->label('Tanggal lama')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('pending_scheduled_at')->label('Tanggal pengganti')->dateTime('d M Y H:i')->placeholder('Tidak ada'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'waiting_contact' => 'Menunggu dihubungi',
                    'coordinating' => 'Koordinasi',
                    'scheduled' => 'Terjadwal',
                    'cancelled' => 'Dibatalkan',
                    'completed' => 'Selesai',
                    default => $state,
                }),
                TextColumn::make('officer.name')->label('Petugas')->placeholder('Belum ditetapkan'),
                TextColumn::make('cancelled_at')->label('Pembatalan')->dateTime('d M Y H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'waiting_contact' => 'Menunggu dihubungi',
                    'coordinating' => 'Koordinasi',
                    'scheduled' => 'Terjadwal',
                    'cancelled' => 'Dibatalkan',
                    'completed' => 'Selesai',
                ]),
            ])
            ->actions([
                Action::make('detail')
                    ->label('Detail & riwayat')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (PlatformVisitSchedule $record): string => 'Detail Pendampingan · '.($record->tenant?->name ?? 'Mitra'))
                    ->modalContent(function (PlatformVisitSchedule $record) {
                        abort_unless(static::canAccess(), 403);

                        $history = collect($record->change_history ?? [])->filter('is_array')->values();
                        $centralActorIds = $history
                            ->filter(fn (array $event): bool => ($event['actor_scope'] ?? 'central') === 'central')
                            ->pluck('actor_user_id')
                            ->filter()
                            ->map(fn ($id): int => (int) $id)
                            ->unique()
                            ->values();
                        $centralActors = $centralActorIds->isEmpty()
                            ? collect()
                            : User::withoutGlobalScopes()->whereIn('id', $centralActorIds)->pluck('name', 'id');

                        return view('filament.platform-visit-schedules.detail', [
                            'record' => $record,
                            'history' => $history,
                            'centralActors' => $centralActors,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalWidth('5xl'),
                Action::make('reschedule')
                    ->label('Jadwalkan ulang')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (PlatformVisitSchedule $record): bool => ! in_array($record->status, ['cancelled', 'completed'], true))
                    ->form([
                        DateTimePicker::make('scheduled_at')->label('Tanggal pengganti')->seconds(false)->required(),
                        Textarea::make('reason')->label('Alasan')->required()->maxLength(1000),
                    ])
                    ->action(function (PlatformVisitSchedule $record, array $data): void {
                        app(PlatformVisitService::class)->reschedule($record, $data['scheduled_at'], auth()->id(), $data['reason']);
                        Notification::make()->title('Tanggal pengganti ditahan untuk konfirmasi')->success()->send();
                    }),
                Action::make('confirm')
                    ->label('Konfirmasi')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (PlatformVisitSchedule $record): bool => $record->status === 'coordinating')
                    ->requiresConfirmation()
                    ->action(function (PlatformVisitSchedule $record): void {
                        app(PlatformVisitService::class)->confirm($record, auth()->id());
                        Notification::make()->title('Kunjungan dikonfirmasi')->success()->send();
                    }),
                Action::make('report')
                    ->label('Simpan laporan')
                    ->icon('heroicon-o-document-check')
                    ->visible(fn (PlatformVisitSchedule $record): bool => $record->status === 'scheduled')
                    ->form([
                        Textarea::make('objective')->label('Tujuan')->required()->maxLength(3000),
                        Textarea::make('activities')->label('Kegiatan')->required()->helperText('Pisahkan kegiatan dengan baris baru.')->maxLength(3000),
                        Textarea::make('results')->label('Hasil')->required()->helperText('Pisahkan hasil dengan baris baru.')->maxLength(3000),
                        Textarea::make('follow_up')->label('Tindak lanjut')->helperText('Pisahkan tindak lanjut dengan baris baru.')->maxLength(3000),
                        Textarea::make('documentation')->label('Dokumentasi')->helperText('Pisahkan nama atau tautan dengan baris baru.')->maxLength(3000),
                    ])
                    ->action(function (PlatformVisitSchedule $record, array $data): void {
                        $lines = fn (?string $value): array => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value) ?: [])));
                        app(PlatformVisitService::class)->report($record, auth()->id(), [
                            'objective' => $data['objective'],
                            'activities' => $lines($data['activities'] ?? null),
                            'results' => $lines($data['results'] ?? null),
                            'follow_up' => $lines($data['follow_up'] ?? null),
                            'documentation' => $lines($data['documentation'] ?? null),
                        ]);
                        Notification::make()->title('Laporan kunjungan tersimpan')->success()->send();
                    }),
                Action::make('followUpTicket')
                    ->label('Buat Tiket Support')
                    ->icon('heroicon-o-lifebuoy')
                    ->visible(fn (PlatformVisitSchedule $record): bool => $record->status === 'completed' && $record->support_ticket_id === null)
                    ->form([
                        Textarea::make('subject')->label('Ringkasan')->required()->maxLength(180),
                        Textarea::make('description')->label('Uraian tindak lanjut')->required()->maxLength(5000),
                        Select::make('priority')->label('Prioritas')->options([
                            'low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi', 'urgent' => 'Mendesak',
                        ])->required()->default('normal'),
                    ])
                    ->action(function (PlatformVisitSchedule $record, array $data): void {
                        app(PlatformVisitService::class)->createFollowUpTicket($record, auth()->id(), $data);
                        Notification::make()->title('Tiket tindak lanjut dibuat')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PlatformVisitSchedule $record): bool => ! in_array($record->status, ['cancelled', 'completed'], true))
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('reason')->label('Alasan pembatalan')->required()->maxLength(1000),
                    ])
                    ->action(function (PlatformVisitSchedule $record, array $data): void {
                        app(PlatformVisitService::class)->cancel($record, auth()->id(), $data['reason']);
                        Notification::make()->title('Kunjungan dibatalkan')->warning()->send();
                    }),
            ])
            ->defaultSort('scheduled_at', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformVisitSchedules::route('/'),
        ];
    }
}
