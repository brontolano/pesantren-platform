<?php

namespace App\Filament\Resources\PlatformBroadcasts;

use App\Filament\Resources\PlatformBroadcasts\Pages\ListPlatformBroadcasts;
use App\Models\PlatformBroadcast;
use App\Models\Tenant;
use App\Services\PlatformBroadcastService;
use App\Support\PlatformBroadcastAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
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

class PlatformBroadcastResource extends Resource
{
    protected static ?string $model = PlatformBroadcast::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationLabel = 'Pesan Broadcast';

    protected static ?string $modelLabel = 'Pesan broadcast';

    protected static ?string $pluralModelLabel = 'Pesan broadcast';

    protected static string|UnitEnum|null $navigationGroup = 'Pusat Notifikasi';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return PlatformBroadcastAccess::can(auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('tenant');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess() && $record->status === PlatformBroadcast::STATUS_DRAFT;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Isi pesan')->columns(2)->schema([
                TextInput::make('title')->label('Judul')->required()->maxLength(180)->columnSpanFull(),
                Textarea::make('body')->label('Pesan')->required()->rows(7)->maxLength(10000)->columnSpanFull(),
                Select::make('category')->label('Jenis informasi')->options([
                    'informasi' => 'Informasi',
                    'teknis' => 'Informasi teknis',
                    'pembaruan' => 'Pembaruan layanan',
                ])->required()->default('informasi'),
                Select::make('priority')->label('Tingkat perhatian')->options([
                    'normal' => 'Biasa',
                    'penting' => 'Penting',
                    'mendesak' => 'Mendesak',
                ])->required()->default('normal'),
            ]),
            Section::make('Penerima dan kanal')->columns(2)->schema([
                Select::make('target_scope')->label('Penerima')->options([
                    PlatformBroadcast::TARGET_ALL => 'Semua pesantren aktif',
                    PlatformBroadcast::TARGET_TENANT => 'Satu pesantren',
                ])->live()->required()->default(PlatformBroadcast::TARGET_ALL)
                    ->afterStateUpdated(fn ($state, callable $set) => $state === PlatformBroadcast::TARGET_ALL ? $set('tenant_id', null) : null),
                Select::make('tenant_id')->label('Pesantren')->options(fn () => Tenant::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->exists('tenants', 'id')->required(fn (callable $get): bool => $get('target_scope') === PlatformBroadcast::TARGET_TENANT)
                    ->visible(fn (callable $get): bool => $get('target_scope') === PlatformBroadcast::TARGET_TENANT),
                CheckboxList::make('channels')->label('Kanal pengiriman')->options([
                    PlatformBroadcast::CHANNEL_INBOX => 'Kotak masuk platform',
                    PlatformBroadcast::CHANNEL_WHATSAPP => 'WhatsApp Superadmin Mitra',
                    PlatformBroadcast::CHANNEL_PUSH => 'Push notification yang sudah diizinkan',
                ])->columns(1)->default([
                    PlatformBroadcast::CHANNEL_INBOX,
                    PlatformBroadcast::CHANNEL_WHATSAPP,
                ])->required()->helperText('Kegagalan satu kanal dicatat sendiri dan tidak mengubah kanal lainnya.')->columnSpanFull(),
                TextInput::make('status_label')->label('Status')->default('Draf')->disabled()->dehydrated(false)
                    ->helperText('Penerbitan hanya tersedia setelah pratinjau dan konfirmasi.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->limit(44),
                TextColumn::make('target_scope')->label('Penerima')->badge()
                    ->formatStateUsing(fn (string $state, PlatformBroadcast $record): string => $state === PlatformBroadcast::TARGET_ALL ? 'Semua pesantren aktif' : ($record->tenant?->name ?? 'Pesantren terpilih')),
                TextColumn::make('channels')->label('Kanal')->formatStateUsing(fn ($state): string => collect($state)->map(fn (string $channel): string => match ($channel) {
                    PlatformBroadcast::CHANNEL_INBOX => 'Kotak masuk',
                    PlatformBroadcast::CHANNEL_WHATSAPP => 'WhatsApp',
                    PlatformBroadcast::CHANNEL_PUSH => 'Push',
                    default => $channel,
                })->implode(', ')),
                TextColumn::make('priority')->label('Perhatian')->badge(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PlatformBroadcast::STATUS_DRAFT => 'Draf',
                        PlatformBroadcast::STATUS_PUBLISHED => 'Terbit',
                        PlatformBroadcast::STATUS_WITHDRAWN => 'Ditarik',
                        default => $state,
                    }),
                TextColumn::make('published_at')->label('Terbit')->dateTime('d M Y H:i')->placeholder('Belum terbit')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    PlatformBroadcast::STATUS_DRAFT => 'Draf',
                    PlatformBroadcast::STATUS_PUBLISHED => 'Terbit',
                    PlatformBroadcast::STATUS_WITHDRAWN => 'Ditarik',
                ]),
                SelectFilter::make('priority')->options(['normal' => 'Biasa', 'penting' => 'Penting', 'mendesak' => 'Mendesak']),
            ])
            ->actions([
                Action::make('preview')
                    ->label('Pratinjau')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (PlatformBroadcast $record): string => 'Pratinjau: '.$record->title)
                    ->modalContent(fn (PlatformBroadcast $record) => view('filament.platform-broadcasts.preview', [
                        'broadcast' => $record,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('delivery_results')
                    ->label('Hasil pengiriman')
                    ->icon('heroicon-o-chart-bar')
                    ->visible(fn (PlatformBroadcast $record): bool => $record->deliveries()->exists())
                    ->modalHeading(fn (PlatformBroadcast $record): string => 'Hasil pengiriman: '.$record->title)
                    ->modalContent(function (PlatformBroadcast $record) {
                        abort_unless(static::canAccess(), 403);
                        $deliveries = $record->deliveries()->latest('id')->get();

                        return view('filament.platform-broadcasts.delivery-results', [
                            'deliveries' => $deliveries,
                            'summary' => $deliveries->groupBy('status')->map->count(),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('publish')
                    ->label('Terbitkan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (PlatformBroadcast $record): bool => $record->status === PlatformBroadcast::STATUS_DRAFT)
                    ->requiresConfirmation()
                    ->modalHeading('Terbitkan pesan broadcast?')
                    ->modalDescription(fn (PlatformBroadcast $record): string => 'Pesan "'.$record->title.'" akan dikirim ke '.static::audienceLabel($record).' melalui kanal yang dipilih.')
                    ->modalSubmitActionLabel('Ya, terbitkan dan kirim')
                    ->form([
                        TextInput::make('manual_whatsapp')->label('Nomor WhatsApp tambahan (opsional)')
                            ->tel()->maxLength(24)->helperText('Dipakai sekali untuk pesan ini dan tidak disimpan.'),
                        Checkbox::make('confirm_recipient')
                            ->label('Saya memastikan penerima adalah pengguna mitra yang dituju, bersedia menerima pesan, dan isi pesan sudah diperiksa.')
                            ->accepted()
                            ->required(),
                    ])
                    ->action(function (PlatformBroadcast $record, array $data): void {
                        abort_unless(static::canAccess(), 403);
                        app(PlatformBroadcastService::class)->publish(
                            $record,
                            auth()->user(),
                            $data['manual_whatsapp'] ?? null,
                            true,
                            (bool) ($data['confirm_recipient'] ?? false),
                        );
                        Notification::make()
                            ->title('Broadcast diterbitkan dan masuk antrean')
                            ->body('Delivery akan diproses oleh worker broadcast. Hasil per kanal dapat dilihat pada Hasil pengiriman.')
                            ->success()
                            ->send();
                    }),
                Action::make('withdraw')
                    ->label('Tarik terbitan')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->visible(fn (PlatformBroadcast $record): bool => $record->status === PlatformBroadcast::STATUS_PUBLISHED)
                    ->requiresConfirmation()
                    ->modalHeading('Tarik pesan broadcast?')
                    ->modalDescription('Pesan ditarik dari kotak masuk. Log pengiriman tetap dipertahankan untuk audit.')
                    ->modalSubmitActionLabel('Ya, tarik terbitan')
                    ->action(function (PlatformBroadcast $record): void {
                        abort_unless(static::canAccess(), 403);
                        app(PlatformBroadcastService::class)->withdraw($record, auth()->user());
                        Notification::make()->title('Broadcast ditarik')->warning()->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function audienceLabel(PlatformBroadcast $record): string
    {
        return $record->target_scope === PlatformBroadcast::TARGET_ALL
            ? 'semua pesantren aktif'
            : ($record->tenant?->name ?? 'pesantren yang dipilih');
    }

    /** @param array{created:int,sent:int,failed:int,skipped:int,not_configured:int} $summary */
    public static function summaryLabel(array $summary): string
    {
        return sprintf(
            'Dibuat %d · terkirim %d · gagal %d · dilewati %d · belum dikonfigurasi %d.',
            $summary['created'],
            $summary['sent'],
            $summary['failed'],
            $summary['skipped'],
            $summary['not_configured'],
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformBroadcasts::route('/'),
        ];
    }
}
