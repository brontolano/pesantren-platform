<?php

namespace Modules\Kesantrian\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Models\StatusSantri;

class SantriService
{
    /**
     * Buat santri baru.
     */
    public function create(array $data, ?int $createdBy = null): Santri
    {
        return DB::transaction(function () use ($data, $createdBy): Santri {
            $status = $data['status'] ?? 'aktif';
            if (! in_array($status, ['aktif', 'cuti', 'keluar', 'dikeluarkan'], true)) {
                throw new \InvalidArgumentException('Status awal tidak valid; kelulusan harus melalui alur luluskan agar record alumni dibuat.');
            }

            $santri = Santri::create($data);

            StatusSantri::create([
                'tenant_id' => $santri->tenant_id,
                'santri_id' => $santri->id,
                'status' => $status,
                'tanggal_status' => now(),
                'alasan' => $status === 'aktif' ? 'Pendaftaran baru' : 'Status awal saat rekam santri dibuat',
                'created_by' => $createdBy,
            ]);

            return $santri;
        });
    }

    /**
     * Update data santri.
     */
    public function update(Santri $santri, array $data): Santri
    {
        if (array_key_exists('status', $data) && $data['status'] !== $santri->status) {
            throw new \InvalidArgumentException('Perubahan status harus melalui alur perubahan status santri.');
        }

        unset($data['status']);

        return DB::transaction(function () use ($santri, $data): Santri {
            $record = Santri::query()->lockForUpdate()->findOrFail($santri->getKey());
            $record->update($data);

            return $record->fresh();
        });
    }

    /**
     * Soft-delete santri.
     */
    public function delete(Santri $santri): bool
    {
        return $santri->delete();
    }

    /**
     * Ubah status non-kelulusan santri.
     *
     * Kelulusan harus memakai luluskan() supaya status, riwayat, dan record
     * alumni tersimpan bersama dalam transaksi yang sama.
     */
    public function ubahStatus(Santri $santri, string $status, string $alasan, ?int $durasiCutiHari = null, ?int $createdBy = null): Santri
    {
        if ($status === 'lulus') {
            throw new \InvalidArgumentException('Kelulusan harus melalui alur luluskan agar record alumni dibuat.');
        }

        if (! in_array($status, ['aktif', 'cuti', 'keluar', 'dikeluarkan'], true)) {
            throw new \InvalidArgumentException('Status santri tidak dikenal.');
        }

        return DB::transaction(function () use ($santri, $status, $alasan, $durasiCutiHari, $createdBy): Santri {
            $record = Santri::query()->lockForUpdate()->findOrFail($santri->getKey());
            $record->update(['status' => $status]);

            $statusRecord = [
                'tenant_id' => $record->tenant_id,
                'santri_id' => $record->id,
                'status' => $status,
                'tanggal_status' => now(),
                'alasan' => $alasan,
                'created_by' => $createdBy,
            ];

            if ($status === 'cuti' && $durasiCutiHari) {
                $statusRecord['durasi_cuti_hari'] = $durasiCutiHari;
                $statusRecord['tanggal_kembali'] = now()->addDays($durasiCutiHari);
            }

            StatusSantri::create($statusRecord);

            return $record->fresh();
        });
    }

    /**
     * Aktifkan kembali santri dari cuti.
     */
    public function reaktivasi(Santri $santri, ?int $createdBy = null): Santri
    {
        return $this->ubahStatus($santri, 'aktif', 'Reaktivasi dari cuti', null, $createdBy);
    }

    /**
     * Luluskan santri → buat record alumni.
     */
    public function luluskan(Santri $santri, string $tahunLulus, ?string $statusLanjutan = null, ?string $sekolahTujuan = null, ?int $createdBy = null): Santri
    {
        return DB::transaction(function () use ($santri, $tahunLulus, $statusLanjutan, $sekolahTujuan, $createdBy): Santri {
            $record = Santri::query()->lockForUpdate()->findOrFail($santri->getKey());

            if ($record->status !== 'lulus') {
                $record->update(['status' => 'lulus']);
                StatusSantri::create([
                    'tenant_id' => $record->tenant_id,
                    'santri_id' => $record->id,
                    'status' => 'lulus',
                    'tanggal_status' => now(),
                    'alasan' => 'Kelulusan',
                    'created_by' => $createdBy,
                ]);
            }

            Alumni::firstOrCreate(
                ['tenant_id' => $record->tenant_id, 'santri_id' => $record->id],
                [
                    'tahun_lulus' => $tahunLulus,
                    'status_lanjutan' => $statusLanjutan,
                    'sekolah_tujuan' => $sekolahTujuan,
                ],
            );

            return $record->fresh();
        });
    }

    /**
     * List santri per kelas.
     */
    public function listPerKelas(int $kelasId): Collection
    {
        return Santri::where('kelas_id', $kelasId)
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();
    }

    /**
     * Hitung santri per status.
     */
    public function hitungPerStatus(): array
    {
        return Santri::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
    }
}
