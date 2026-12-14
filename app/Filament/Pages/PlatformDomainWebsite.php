<?php

namespace App\Filament\Pages;

use App\Models\PlatformDomainHealth;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * DASH-01 — ringkasan Domain & Website pusat.
 *
 * Halaman ini hanya membaca ledger health yang ditulis scheduler. Pemeriksaan
 * jaringan tetap berada di command/service agar membuka halaman tidak memicu
 * request ke domain tenant secara diam-diam.
 */
class PlatformDomainWebsite extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationLabel = 'Domain & Website';

    protected static ?string $title = 'Domain & Website';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'domain-website';

    protected string $view = 'filament.pages.platform-domain-website';

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            && (auth()->user()?->isPlatformSuperAdmin() ?? false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(PlatformDomainHealth::query()->with('tenant'))
            ->columns([
                TextColumn::make('tenant.name')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Platform'),
                TextColumn::make('domain')
                    ->label('Domain')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('domain_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'website' => 'Website',
                        'subdomain' => 'Subdomain',
                        default => ucfirst($state),
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'normal' => 'success',
                        'monitoring' => 'warning',
                        'slow' => 'warning',
                        'dns_mismatch', 'https_expired', 'unavailable' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'normal' => 'Normal',
                        'monitoring' => 'Dalam Pemantauan',
                        'slow' => 'Lambat',
                        'dns_mismatch' => 'DNS Salah Arah',
                        'https_expired' => 'HTTPS Bermasalah',
                        'unavailable' => 'Tidak Dapat Diakses',
                        default => ucfirst($state),
                    })
                    ->sortable(),
                TextColumn::make('https_expires_at')
                    ->label('HTTPS berlaku sampai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum Ada Data')
                    ->sortable(),
                TextColumn::make('response_ms')
                    ->label('Respons')
                    ->suffix(' ms')
                    ->placeholder('Belum Ada Data')
                    ->sortable(),
                TextColumn::make('http_status')
                    ->label('HTTP')
                    ->placeholder('Belum Ada Data')
                    ->sortable(),
                TextColumn::make('last_checked_at')
                    ->label('Pemeriksaan Terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum Ada Data')
                    ->sortable(),
                TextColumn::make('active_issue_key')
                    ->label('Kendala Aktif')
                    ->placeholder('Tidak Ada')
                    ->limit(40),
                TextColumn::make('fallback_domain')
                    ->label('Tautan Sementara')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'https://'.$state : 'Tidak Aktif')
                    ->url(fn (?string $state): ?string => filled($state) ? 'https://'.$state : null)
                    ->openUrlInNewTab()
                    ->placeholder('Tidak Aktif'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'normal' => 'Normal',
                    'monitoring' => 'Dalam Pemantauan',
                    'slow' => 'Lambat',
                    'dns_mismatch' => 'DNS Salah Arah',
                    'https_expired' => 'HTTPS Bermasalah',
                    'unavailable' => 'Tidak Dapat Diakses',
                ]),
                SelectFilter::make('domain_type')->label('Jenis')->options([
                    'website' => 'Website',
                    'subdomain' => 'Subdomain',
                ]),
            ])
            ->defaultSort('status')
            ->emptyStateHeading('Belum Ada Data Pemeriksaan Domain')
            ->emptyStateDescription('Scheduler akan mengisi hasil pemeriksaan setiap lima menit.');
    }
}
