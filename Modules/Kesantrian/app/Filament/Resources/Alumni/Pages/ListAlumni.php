<?php

namespace Modules\Kesantrian\Filament\Resources\Alumni\Pages;

use App\Filament\Concerns\HasImportAction;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Modules\Akademik\Models\PeriodeAkademik;
use Modules\Akademik\Services\KelulusanService;
use Modules\Kesantrian\Filament\Resources\Alumni\AlumniResource;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Kelas;
use Modules\Kesantrian\Services\AlumniImportService;
use Throwable;

class ListAlumni extends ListRecords
{
    use HasImportAction;

    protected static string $resource = AlumniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->importActions([
                'entitas' => 'alumni',
                'template' => ['nis', 'tahun_lulus', 'status_lanjutan', 'sekolah_tujuan', 'catatan'],
                'template_contoh' => ['2019001', '2024', 'kuliah', 'UIN Bandung', ''],
                'export' => fn (Tenant $t) => Alumni::withoutGlobalScopes()
                    ->where('tenant_id', $t->id)->with('santri')->lazy()
                    ->map(fn ($a): array => ['nis' => $a->santri?->nis, 'tahun_lulus' => $a->tahun_lulus, 'status_lanjutan' => $a->status_lanjutan, 'sekolah_tujuan' => $a->sekolah_tujuan, 'catatan' => $a->catatan]),
                'label' => 'Import Alumni',
                'service' => AlumniImportService::class,
                'directory' => 'imports/kesantrian/alumni/uploads',
                'ability' => 'manage_alumni',
                'petunjuk' => 'Unggah .xlsx/.csv/.ods kolom: nis (wajib, santri harus sudah ada), tahun_lulus (wajib), status_lanjutan, sekolah_tujuan, catatan. 1 alumni per santri (yang sudah ada dilewati). Dry-run dulu.',
            ]),
            // WP-08 — ajukan keputusan 'lulus' FINAL hasil sidang WP-07 untuk approval.
            Action::make('proses_kelulusan')
                ->label('Proses Kelulusan')
                ->icon('heroicon-o-academic-cap')
                ->authorize('manage_alumni')
                ->visible(fn (): bool => auth()->user()?->can('manage_alumni') ?? false)
                ->schema([
                    Select::make('periode_akademik_id')
                        ->label('Periode Akademik')
                        ->options(fn () => PeriodeAkademik::query()->orderByDesc('tanggal_mulai')->pluck('nama', 'id'))
                        ->required(),
                    Select::make('kelas_id')
                        ->label('Kelas Asal (opsional — kosong = semua)')
                        ->options(fn () => Kelas::query()->orderBy('nama_kelas')->pluck('nama_kelas', 'id'))
                        ->nullable(),
                ])
                ->requiresConfirmation()
                ->modalDescription('Hanya keputusan LULUS yang sudah FINAL diajukan untuk persetujuan. Status dan record alumni belum berubah sampai disetujui. Permintaan yang masih menunggu tidak dibuat ulang; permintaan yang ditolak atau dibatalkan dapat diajukan kembali.')
                ->action(function (array $data): void {
                    try {
                        $periode = PeriodeAkademik::query()->findOrFail($data['periode_akademik_id']);
                        $kelas = filled($data['kelas_id'] ?? null) ? Kelas::query()->find($data['kelas_id']) : null;

                        $jumlah = app(KelulusanService::class)->prosesLulus($periode, $kelas, auth()->user());

                        Notification::make()->success()
                            ->title($jumlah.' permintaan kelulusan diajukan untuk persetujuan.')
                            ->body('Status santri dan data alumni berubah setelah disetujui oleh role yang dikonfigurasi lembaga.')
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Gagal memproses kelulusan')->body($e->getMessage())->send();
                    }
                }),
        ];
    }
}
