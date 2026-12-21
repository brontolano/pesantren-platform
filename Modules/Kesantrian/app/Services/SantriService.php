<?php

namespace Modules\Kesantrian\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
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
        return DB::transaction(function () use ($santri, $data): Santri {
            $record = Santri::query()->lockForUpdate()->findOrFail($santri->getKey());
            if (array_key_exists('status', $data) && $data['status'] !== $record->status) {
                throw new \InvalidArgumentException('Perubahan status harus melalui alur persetujuan perubahan status santri.');
            }

            unset($data['status']);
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

    /** @deprecated Status changes must be submitted through SantriStatusChangeService. */
    public function ubahStatus(Santri $santri, string $status, string $alasan, ?int $durasiCutiHari = null, ?int $createdBy = null): Santri
    {
        throw new \LogicException('Gunakan SantriStatusChangeService untuk mengajukan perubahan status santri.');
    }

    /** @deprecated Status changes must be submitted through SantriStatusChangeService. */
    public function reaktivasi(Santri $santri, ?int $createdBy = null): Santri
    {
        throw new \LogicException('Gunakan SantriStatusChangeService untuk mengajukan reaktivasi santri.');
    }

    /** @deprecated Graduation must be submitted through SantriStatusChangeService. */
    public function luluskan(Santri $santri, string $tahunLulus, ?string $statusLanjutan = null, ?string $sekolahTujuan = null, ?int $createdBy = null): Santri
    {
        throw new \LogicException('Gunakan SantriStatusChangeService untuk mengajukan kelulusan santri.');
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
