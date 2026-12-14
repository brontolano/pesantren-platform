<?php

namespace App\Filament\Pages;

use App\Models\PlatformIncident;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LogGangguan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'Log Gangguan';

    protected static ?string $title = 'Log Gangguan';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.log-gangguan';

    public static function canAccess(): bool
    {
        return auth()->user()?->isPlatformSuperAdmin() ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(PlatformIncident::query()->with(['tenant:id,name', 'ticket:id,ticket_number,status', 'resolver:id,name']))
            ->columns([
                TextColumn::make('tenant.name')->label('Mitra')->placeholder('Platform')->searchable(),
                TextColumn::make('component')->label('Komponen')->badge()->sortable(),
                TextColumn::make('incident_key')->label('Identitas insiden')->searchable()->limit(60),
                TextColumn::make('impact')->label('Dampak')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'critical' => 'Kritis',
                    'high' => 'Tinggi',
                    'medium' => 'Sedang',
                    'low' => 'Rendah',
                    default => $state,
                })->sortable(),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'active' => 'Aktif',
                    'recovering' => 'Pemulihan',
                    'recovered' => 'Pulih',
                    default => $state,
                })->sortable(),
                TextColumn::make('started_at')->label('Mulai')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('resolved_at')->label('Pulih')->dateTime('d M Y H:i')->placeholder('Belum pulih'),
                TextColumn::make('ticket.ticket_number')->label('Tiket')->placeholder('Belum ada tiket'),
                TextColumn::make('consecutive_normal_results')->label('Normal berturut')->sortable(),
                TextColumn::make('reopen_count')->label('Pembukaan ulang')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'active' => 'Aktif',
                    'recovering' => 'Pemulihan',
                    'recovered' => 'Pulih',
                ]),
                SelectFilter::make('component')->label('Komponen')->options([
                    'dns' => 'DNS',
                    'https' => 'HTTPS',
                    'website' => 'Situs',
                    'database' => 'Database',
                    'application' => 'Aplikasi',
                    'storage' => 'Storage',
                ]),
            ])
            ->defaultSort('started_at', 'desc');
    }
}
