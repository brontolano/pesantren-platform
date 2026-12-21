<?php

namespace App\Filament\Resources\Approval;

use App\Filament\Resources\Approval\ApprovalRule\Pages\CreateApprovalRule;
use App\Filament\Resources\Approval\ApprovalRule\Pages\EditApprovalRule;
use App\Filament\Resources\Approval\ApprovalRule\Pages\ListApprovalRule;
use App\Support\UiMode;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Models\ApprovalRule;
use Modules\Kesantrian\Models\PermintaanPerubahanStatusSantri;
use Spatie\Permission\Models\Role;

/**
 * Konfigurasi aturan persetujuan (F1). Gated: panel tenant + permission kelola_approval.
 */
class ApprovalRuleResource extends Resource
{
    protected static ?string $model = ApprovalRule::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Aturan Persetujuan';

    protected static ?string $modelLabel = 'Aturan Persetujuan';

    protected static ?string $pluralModelLabel = 'Aturan Persetujuan';

    protected static string|\UnitEnum|null $navigationGroup = 'Persetujuan';

    protected static ?int $navigationSort = 30;

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'tenant'
            && (Auth::user()?->can('kelola_approval') ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return UiMode::advanced() && static::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Aturan Persetujuan')
                ->description('Tetapkan kapan sebuah transaksi butuh persetujuan & siapa penyetujunya. Mode "wajib" menahan transaksi sampai disetujui.')
                ->schema([
                    Select::make('approvable_type')->label('Jenis Transaksi')
                        ->options(ApprovalRule::APPROVABLE)->required()->native(false)
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?string $state): void {
                            $set('field', null);
                            $set('nilai', null);
                            $set('operator', $state === PermintaanPerubahanStatusSantri::class ? '=' : '>=');
                            $set('mode', 'wajib');
                        }),
                    TextInput::make('nama')->label('Nama Aturan')->required()->maxLength(255),
                    Select::make('field')->label('Field Syarat')->native(false)
                        ->options(fn (Get $get): array => ApprovalRule::FIELD_OPTIONS[$get('approvable_type')] ?? [])
                        ->required(fn (Get $get): bool => $get('approvable_type') === PermintaanPerubahanStatusSantri::class)
                        ->placeholder('(selalu — semua transaksi jenis ini)')
                        ->helperText('Kosongkan = semua transaksi jenis ini butuh approval. Hanya field valid yang dapat dipilih.'),
                    Select::make('operator')->label('Operator')->default('>=')->native(false)
                        ->options(fn (Get $get): array => $get('approvable_type') === PermintaanPerubahanStatusSantri::class
                            ? ['=' => 'Transisi tepat sama']
                            : ApprovalRule::OPERATORS)
                        ->required(),
                    TextInput::make('nilai')->label('Ambang (Rp)')->numeric()->default(0)->prefix('Rp')
                        ->visible(fn (Get $get): bool => $get('approvable_type') !== PermintaanPerubahanStatusSantri::class),
                    Select::make('nilai')
                        ->label('Transisi status')
                        ->options(fn (): array => collect(PermintaanPerubahanStatusSantri::transitionOptions())
                            ->mapWithKeys(fn (string $label, int|string $code): array => [number_format((float) $code, 2, '.', '') => $label])
                            ->all())
                        ->visible(fn (Get $get): bool => $get('approvable_type') === PermintaanPerubahanStatusSantri::class)
                        ->required(fn (Get $get): bool => $get('approvable_type') === PermintaanPerubahanStatusSantri::class)
                        ->native(false),
                    Select::make('approver_role')->label('Disetujui oleh (peran)')
                        ->options(fn (): array => Role::query()->orderBy('name')->pluck('name', 'name')->all())
                        ->required()->searchable(),
                    Select::make('mode')->label('Mode')->default('wajib')
                        ->options(fn (Get $get): array => $get('approvable_type') === PermintaanPerubahanStatusSantri::class
                            ? ['wajib' => 'Wajib (status tetap sampai disetujui)']
                            : ['wajib' => 'Wajib (tahan sampai disetujui)', 'peringatan' => 'Peringatan (lolos, ditandai)']),
                    TextInput::make('urutan')->label('Urutan Step')->numeric()->default(1)->minValue(1),
                    Toggle::make('aktif')->label('Aktif')->default(true)->inline(false),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable(),
                TextColumn::make('approvable_type')->label('Jenis')
                    ->formatStateUsing(fn (?string $state): string => ApprovalRule::APPROVABLE[$state] ?? class_basename((string) $state)),
                TextColumn::make('field')->label('Syarat')
                    ->formatStateUsing(fn (?string $state, ApprovalRule $r): string => $state ? "{$state} {$r->operator} ".number_format((float) $r->nilai, 0, ',', '.') : 'selalu'),
                TextColumn::make('approver_role')->label('Penyetuju')->badge(),
                TextColumn::make('mode')->label('Mode')->badge()
                    ->color(fn (?string $state): string => $state === 'wajib' ? 'danger' : 'warning'),
                TextColumn::make('aktif')->label('Status')->badge()
                    ->formatStateUsing(fn ($state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn ($state): string => $state ? 'success' : 'gray'),
            ])
            ->defaultSort('approvable_type')
            ->actions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApprovalRule::route('/'),
            'create' => CreateApprovalRule::route('/create'),
            'edit' => EditApprovalRule::route('/{record}/edit'),
        ];
    }
}
