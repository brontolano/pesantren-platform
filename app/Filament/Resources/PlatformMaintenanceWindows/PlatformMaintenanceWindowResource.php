<?php

namespace App\Filament\Resources\PlatformMaintenanceWindows;

use App\Filament\Resources\PlatformMaintenanceWindows\Pages\ListPlatformMaintenanceWindows;
use App\Models\PlatformMaintenanceWindow;
use App\Models\Tenant;
use App\Services\PlatformMaintenanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PlatformMaintenanceWindowResource extends Resource
{
    protected static ?string $model = PlatformMaintenanceWindow::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Jadwal Pemeliharaan';

    protected static ?string $modelLabel = 'Jadwal pemeliharaan';

    protected static ?string $pluralModelLabel = 'Jadwal pemeliharaan';

    protected static string|UnitEnum|null $navigationGroup = 'Pusat Notifikasi';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->isPlatformSuperAdmin() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess() && in_array($record->status, [
            PlatformMaintenanceWindow::STATUS_DRAFT,
            PlatformMaintenanceWindow::STATUS_SCHEDULED,
        ], true);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('tenant');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Layanan dan pesan')->columns(2)->schema([
                TextInput::make('service_key')->label('Kunci layanan')->required()->maxLength(80)
                    ->helperText('Gunakan kunci stabil, misalnya platform-web atau database-pusat.'),
                TextInput::make('service_label')->label('Layanan terdampak')->required()->maxLength(180),
                TextInput::make('title')->label('Judul pemeliharaan')->required()->maxLength(180)->columnSpanFull(),
                Textarea::make('description')->label('Uraian untuk penerima')->required()->rows(5)->maxLength(10000)->columnSpanFull(),
                Textarea::make('change_note')->label('Catatan perubahan')->rows(3)->maxLength(5000)->columnSpanFull(),
            ]),
            Section::make('Penerima dan jadwal')->columns(2)->schema([
                Select::make('target_scope')->label('Penerima')->options([
                    PlatformMaintenanceWindow::TARGET_ALL => 'Semua pesantren',
                    PlatformMaintenanceWindow::TARGET_TENANT => 'Satu pesantren',
                ])->live()->required()->default(PlatformMaintenanceWindow::TARGET_ALL)
                    ->afterStateUpdated(fn ($state, callable $set) => $state === PlatformMaintenanceWindow::TARGET_ALL ? $set('tenant_id', null) : null),
                Select::make('tenant_id')->label('Pesantren')->options(fn () => Tenant::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->exists('tenants', 'id')->required(fn (callable $get): bool => $get('target_scope') === PlatformMaintenanceWindow::TARGET_TENANT)
                    ->visible(fn (callable $get): bool => $get('target_scope') === PlatformMaintenanceWindow::TARGET_TENANT),
                DateTimePicker::make('starts_at')->label('Mulai')->seconds(false)->minDate(now())->nullable(),
                DateTimePicker::make('ends_at')->label('Selesai')->seconds(false)->after('starts_at')->nullable(),
                TextInput::make('status')->label('Status')->default('Draf')->disabled()->dehydrated(false),
                CheckboxList::make('channels')->label('Kanal notifikasi')->options([
                    'inbox' => 'Kotak masuk platform',
                    'whatsapp' => 'WhatsApp Superadmin Mitra',
                    'push' => 'Push notification yang sudah diizinkan',
                ])->columns(1)->default(['inbox', 'whatsapp'])->required()->helperText('Kegagalan satu kanal tidak mengulang atau mengubah kanal lain.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->limit(44),
                TextColumn::make('service_label')->label('Layanan')->searchable(),
                TextColumn::make('target_scope')->label('Penerima')->badge()
                    ->formatStateUsing(fn (string $state, PlatformMaintenanceWindow $record): string => $state === PlatformMaintenanceWindow::TARGET_ALL ? 'Semua pesantren' : ($record->tenant?->name ?? 'Pesantren terpilih')),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PlatformMaintenanceWindow::STATUS_DRAFT => 'Draf',
                        PlatformMaintenanceWindow::STATUS_SCHEDULED => 'Terjadwal',
                        PlatformMaintenanceWindow::STATUS_ACTIVE => 'Berlangsung',
                        PlatformMaintenanceWindow::STATUS_COMPLETED => 'Pulih',
                        PlatformMaintenanceWindow::STATUS_CANCELLED => 'Dibatalkan',
                        default => $state,
                    }),
                TextColumn::make('starts_at')->label('Mulai')->dateTime('d M Y H:i')->placeholder('Belum dijadwalkan')->sortable(),
                TextColumn::make('ends_at')->label('Selesai')->dateTime('d M Y H:i')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    PlatformMaintenanceWindow::STATUS_DRAFT => 'Draf',
                    PlatformMaintenanceWindow::STATUS_SCHEDULED => 'Terjadwal',
                    PlatformMaintenanceWindow::STATUS_ACTIVE => 'Berlangsung',
                    PlatformMaintenanceWindow::STATUS_COMPLETED => 'Pulih',
                    PlatformMaintenanceWindow::STATUS_CANCELLED => 'Dibatalkan',
                ]),
            ])
            ->actions([
                Action::make('preview')
                    ->label('Pratinjau')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (PlatformMaintenanceWindow $record): string => 'Pratinjau: '.$record->title)
                    ->modalContent(function (PlatformMaintenanceWindow $record) {
                        abort_unless(static::canAccess(), 403);

                        return view('filament.platform-maintenance-windows.preview', [
                            'preview' => app(PlatformMaintenanceService::class)->preview($record),
                            'window' => $record,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('delivery_results')
                    ->label('Hasil pengiriman')
                    ->icon('heroicon-o-chart-bar')
                    ->visible(fn (PlatformMaintenanceWindow $record): bool => $record->deliveries()->exists())
                    ->modalHeading(fn (PlatformMaintenanceWindow $record): string => 'Hasil pengiriman: '.$record->title)
                    ->modalContent(function (PlatformMaintenanceWindow $record) {
                        abort_unless(static::canAccess(), 403);
                        $deliveries = $record->deliveries()->latest('id')->get();

                        return view('filament.platform-maintenance-windows.delivery-results', [
                            'deliveries' => $deliveries,
                            'summary' => $deliveries->groupBy('status')->map->count(),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('schedule')
                    ->label('Umumkan jadwal')
                    ->icon('heroicon-o-megaphone')
                    ->color('success')
                    ->visible(fn (PlatformMaintenanceWindow $record): bool => $record->status === PlatformMaintenanceWindow::STATUS_DRAFT)
                    ->requiresConfirmation()
                    ->action(function (PlatformMaintenanceWindow $record): void {
                        abort_unless(static::canAccess(), 403);
                        $scheduled = app(PlatformMaintenanceService::class)->schedule($record, auth()->user());
                        app(\App\Services\PlatformMaintenanceDeliveryService::class)->queueEvent($scheduled, \App\Services\PlatformMaintenanceDeliveryService::EVENT_ANNOUNCED);
                        Notification::make()->title('Jadwal pemeliharaan disiapkan')->success()->send();
                    }),
                Action::make('start')
                    ->label('Mulai')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->visible(fn (PlatformMaintenanceWindow $record): bool => $record->status === PlatformMaintenanceWindow::STATUS_SCHEDULED)
                    ->requiresConfirmation()
                    ->action(function (PlatformMaintenanceWindow $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(PlatformMaintenanceService::class)->start($record, auth()->user());
                        Notification::make()->title('Pemeliharaan ditandai berlangsung')->success()->send();
                    }),
                Action::make('recover')
                    ->label('Tandai pulih')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (PlatformMaintenanceWindow $record): bool => $record->status === PlatformMaintenanceWindow::STATUS_ACTIVE)
                    ->form([Textarea::make('recovery_note')->label('Catatan pemulihan')->maxLength(5000)] )
                    ->action(function (PlatformMaintenanceWindow $record, array $data): void {
                        abort_unless(static::canAccess(), 403);
                        $completed = app(PlatformMaintenanceService::class)->recover($record, auth()->user(), (string) ($data['recovery_note'] ?? ''));
                        app(\App\Services\PlatformMaintenanceDeliveryService::class)->queueEvent($completed, \App\Services\PlatformMaintenanceDeliveryService::EVENT_RECOVERED);
                        Notification::make()->title('Layanan ditandai pulih')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PlatformMaintenanceWindow $record): bool => in_array($record->status, [PlatformMaintenanceWindow::STATUS_DRAFT, PlatformMaintenanceWindow::STATUS_SCHEDULED, PlatformMaintenanceWindow::STATUS_ACTIVE], true))
                    ->requiresConfirmation()
                    ->form([Textarea::make('cancellation_reason')->label('Alasan pembatalan')->required()->maxLength(5000)] )
                    ->action(function (PlatformMaintenanceWindow $record, array $data): void {
                        abort_unless(static::canAccess(), 403);
                        $cancelled = app(PlatformMaintenanceService::class)->cancel($record, auth()->user(), (string) $data['cancellation_reason']);
                        app(\App\Services\PlatformMaintenanceDeliveryService::class)->queueEvent($cancelled, \App\Services\PlatformMaintenanceDeliveryService::EVENT_CANCELLED);
                        Notification::make()->title('Jadwal pemeliharaan dibatalkan')->warning()->send();
                    }),
            ])
            ->defaultSort('starts_at', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformMaintenanceWindows::route('/'),
        ];
    }
}
