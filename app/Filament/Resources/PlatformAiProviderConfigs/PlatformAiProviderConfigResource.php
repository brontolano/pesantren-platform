<?php

namespace App\Filament\Resources\PlatformAiProviderConfigs;

use Closure;
use App\Filament\Resources\PlatformAiProviderConfigs\Pages\ListPlatformAiProviderConfigs;
use App\Models\Tenant;
use App\Services\PlatformTenantAiProviderHealthService;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\AI\Models\AiTenantProviderConfig;
use Modules\AI\Services\Gateway\AiProviderEndpointPolicy;
use UnitEnum;

/** Konfigurasi provider AI mandiri tenant; secret tidak pernah ditampilkan. */
class PlatformAiProviderConfigResource extends Resource
{
    protected static ?string $model = AiTenantProviderConfig::class;

    protected static string|UnitEnum|null $navigationGroup = 'AI Khadim Digital';

    protected static ?string $navigationLabel = 'Provider AI Tenant';

    protected static ?string $modelLabel = 'Provider AI tenant';

    protected static ?string $pluralModelLabel = 'Provider AI tenant';

    protected static ?int $navigationSort = 0;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server-stack';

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
        return parent::getEloquentQuery()->with('tenant');
    }

    public static function canEdit(Model $record): bool
    {
        return static::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Provider tenant')->columns(2)->schema([
                Select::make('tenant_id')
                    ->label('Pesantren')
                    ->options(fn () => Tenant::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('provider')
                    ->label('Jenis endpoint')
                    ->options(['compatible' => 'OpenAI-compatible'])
                    ->default('compatible')
                    ->required(),
                TextInput::make('endpoint')
                    ->label('Endpoint dasar')
                    ->url()
                    ->required()
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                        $policy = app(AiProviderEndpointPolicy::class)->check((string) $value);
                        if (! $policy['allowed']) {
                            $fail('Endpoint belum memenuhi allowlist dan kebijakan keamanan platform.');
                        }
                    })
                    ->helperText('Host harus masuk allowlist platform dan menyediakan /chat/completions, /embeddings, serta /models. HTTPS wajib kecuali HTTP internal diaktifkan eksplisit.'),
                TextInput::make('api_key')
                    ->label('API key')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText('Disimpan terenkripsi di server. Kosongkan saat edit untuk mempertahankan key lama.'),
                KeyValue::make('models')
                    ->label('Model per tier')
                    ->keyLabel('Tier')
                    ->valueLabel('Nama model')
                    ->default([
                        'ekonomis' => '',
                        'standar' => '',
                        'premium' => '',
                        'embedding' => '',
                    ])
                    ->required()
                    ->helperText('Isi tier yang benar-benar tersedia pada endpoint. AI mandiri fail-closed bila tidak ada model.'),
                Toggle::make('is_enabled')
                    ->label('Status konfigurasi')
                    ->helperText('Aktifkan hanya setelah endpoint, model, dan pemeriksaan health siap.')
                    ->default(true)
                    ->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tenant.name')->label('Pesantren')->searchable()->sortable(),
                TextColumn::make('provider')->label('Provider')->badge(),
                TextColumn::make('endpoint')->label('Endpoint')->limit(48),
                TextColumn::make('models')->label('Tier model')->formatStateUsing(fn ($state): string => collect((array) $state)->filter()->keys()->implode(', ')),
                IconColumn::make('is_enabled')->label('Aktif')->boolean(),
                TextColumn::make('last_health.status')
                    ->label('Health')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'ok' => 'Sehat',
                        'error' => 'Gagal',
                        'skipped' => 'Dilewati',
                        'unknown' => 'Belum tersedia',
                        default => 'Belum diperiksa',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'ok' => 'success',
                        'error' => 'danger',
                        'skipped', 'unknown' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('last_health.detail')
                    ->label('Detail health')
                    ->limit(56)
                    ->wrap()
                    ->placeholder('Belum diperiksa'),
                TextColumn::make('last_health_at')->label('Pemeriksaan terakhir')->dateTime('d M Y H:i')->placeholder('Belum ada'),
            ])
            ->defaultSort('tenant_id')
            ->actions([
                Action::make('checkHealth')
                    ->label('Periksa sekarang')
                    ->icon('heroicon-o-heart')
                    ->color('gray')
                    ->action(function (AiTenantProviderConfig $record): void {
                        $reading = app(PlatformTenantAiProviderHealthService::class)->check($record->fresh(['tenant']));
                        $status = (string) $reading['status'];
                        $notification = Notification::make()
                            ->title(match ($status) {
                                'ok' => 'Provider AI tenant sehat',
                                'skipped' => 'Probe provider dilewati',
                                'unknown' => 'Health provider belum tersedia',
                                default => 'Provider AI tenant gagal',
                            })
                            ->body((string) $reading['detail'])
                            ->duration(12000);

                        ($status === 'ok' ? $notification->success() : ($status === 'error' ? $notification->danger() : $notification->warning()))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlatformAiProviderConfigs::route('/'),
        ];
    }
}
