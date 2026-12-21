<?php

namespace Modules\Kesantrian\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Core\Models\ApprovalRequest;
use Modules\Core\Services\ApprovalService;
use Modules\Kesantrian\Models\Alumni;
use Modules\Kesantrian\Models\PenempatanKelas;
use Modules\Kesantrian\Models\PermintaanPerubahanStatusSantri;
use Modules\Kesantrian\Models\Santri;
use Modules\Kesantrian\Models\StatusSantri;
use RuntimeException;

/** Tenant-scoped approval workflow for Santri status changes. */
class SantriStatusChangeService
{
    public function ajukan(Santri $santri, string $statusTujuan, array $data, User $actor): PermintaanPerubahanStatusSantri
    {
        $tenantId = $this->ensureTenantActor($actor);
        $this->authorizeRequester($actor, $statusTujuan);

        $alasan = trim((string) ($data['alasan'] ?? ''));
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan perubahan status wajib diisi.');
        }

        try {
            $tanggalStatus = Carbon::parse($data['tanggal_status'] ?? now())->toDateString();
        } catch (\Throwable) {
            throw new InvalidArgumentException('Tanggal perubahan status tidak valid.');
        }
        $durasiCuti = $statusTujuan === 'cuti' ? (int) ($data['durasi_cuti_hari'] ?? 0) : null;
        if ($statusTujuan === 'cuti' && $durasiCuti < 1) {
            throw new InvalidArgumentException('Durasi cuti minimal satu hari.');
        }

        $payload = [];
        if ($statusTujuan === 'lulus') {
            $tahunLulus = trim((string) ($data['tahun_lulus'] ?? ''));
            if (! preg_match('/^\d{4}$/', $tahunLulus)) {
                throw new InvalidArgumentException('Tahun lulus harus berisi empat digit.');
            }
            $payload = [
                'tahun_lulus' => $tahunLulus,
                'status_lanjutan' => filled($data['status_lanjutan'] ?? null) ? trim((string) $data['status_lanjutan']) : null,
                'sekolah_tujuan' => filled($data['sekolah_tujuan'] ?? null) ? trim((string) $data['sekolah_tujuan']) : null,
                'lembaga_id' => isset($data['lembaga_id']) ? (int) $data['lembaga_id'] : null,
            ];
        }

        return DB::transaction(function () use ($santri, $statusTujuan, $data, $alasan, $tanggalStatus, $durasiCuti, $payload, $actor, $tenantId): PermintaanPerubahanStatusSantri {
            $record = Santri::query()->lockForUpdate()->findOrFail($santri->getKey());
            if ((string) $record->tenant_id !== $tenantId) {
                throw new ModelNotFoundException;
            }
            if (! PermintaanPerubahanStatusSantri::bolehTransisi((string) $record->status, $statusTujuan)) {
                throw new InvalidArgumentException('Transisi status santri tidak diperbolehkan.');
            }

            $pending = PermintaanPerubahanStatusSantri::query()
                ->where('santri_id', $record->getKey())
                ->whereHas('approvalRequests', fn ($query) => $query->where('status', 'menunggu'))
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($pending !== null) {
                if ($pending->status_asal === $record->status && $pending->status_tujuan === $statusTujuan) {
                    return $pending;
                }

                throw new InvalidArgumentException('Santri sudah memiliki perubahan status yang menunggu keputusan. Batalkan permintaan itu terlebih dahulu.');
            }

            $proposal = PermintaanPerubahanStatusSantri::create([
                'tenant_id' => $tenantId,
                'santri_id' => $record->getKey(),
                'status_asal' => $record->status,
                'status_tujuan' => $statusTujuan,
                'tanggal_status' => $tanggalStatus,
                'alasan' => $alasan,
                'durasi_cuti_hari' => $durasiCuti,
                'file_surat_path' => filled($data['file_surat_path'] ?? null) ? (string) $data['file_surat_path'] : null,
                'data' => $payload ?: null,
                'created_by' => $actor->getKey(),
            ]);

            $rule = app(ApprovalService::class)->aturanTerpicu($proposal);
            $expectedCode = $proposal->transition_code;
            if ($rule === null
                || $rule->field !== 'transition_code'
                || $rule->operator !== '='
                || (int) round((float) $rule->nilai) !== $expectedCode) {
                throw new RuntimeException('Aturan persetujuan wajib untuk transisi ini belum dikonfigurasi. Status tidak berubah.');
            }

            $approvalRequest = $proposal->ajukanPersetujuan((int) $actor->getKey());
            if ($approvalRequest === null) {
                throw new RuntimeException('Permintaan persetujuan tidak berhasil dibuat. Status tidak berubah.');
            }

            return $proposal->fresh();
        });
    }

    /** Returns false when a stale proposal is safely rejected instead of applied. */
    public function setujui(ApprovalRequest $request, User $actor): bool
    {
        $this->ensureTenantActor($actor);

        return DB::transaction(function () use ($request, $actor): bool {
            [$lockedRequest, $proposal, $santri] = $this->lockWorkflow($request);
            $this->authorizeDecision($lockedRequest, $actor);
            if (! $lockedRequest->isMenunggu()) {
                throw new InvalidArgumentException('Permintaan persetujuan sudah diputuskan.');
            }

            if ($santri->status !== $proposal->status_asal) {
                app(ApprovalService::class)->tolak(
                    $lockedRequest,
                    (int) $actor->getKey(),
                    'Ditolak otomatis karena status santri berubah sejak permintaan diajukan.'
                );

                return false;
            }

            $this->terapkanPerubahan($proposal, $santri);
            app(ApprovalService::class)->setujui($lockedRequest, (int) $actor->getKey());

            return true;
        });
    }

    public function tolak(ApprovalRequest $request, User $actor, string $alasan): void
    {
        $this->ensureTenantActor($actor);
        if (trim($alasan) === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        DB::transaction(function () use ($request, $actor, $alasan): void {
            [$lockedRequest] = $this->lockWorkflow($request);
            $this->authorizeDecision($lockedRequest, $actor);
            if (! $lockedRequest->isMenunggu()) {
                throw new InvalidArgumentException('Permintaan persetujuan sudah diputuskan.');
            }

            app(ApprovalService::class)->tolak($lockedRequest, (int) $actor->getKey(), trim($alasan));
        });
    }

    public function batalkan(PermintaanPerubahanStatusSantri $proposal, User $actor, string $alasan): void
    {
        $this->ensureTenantActor($actor);
        if (trim($alasan) === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        DB::transaction(function () use ($proposal, $actor, $alasan): void {
            $candidate = PermintaanPerubahanStatusSantri::query()->findOrFail($proposal->getKey());
            $candidateApproval = $candidate->approvalRequests()->where('status', 'menunggu')->latest('id')->first();
            if ($candidateApproval === null) {
                throw new InvalidArgumentException('Permintaan tidak lagi menunggu keputusan.');
            }

            Santri::query()->lockForUpdate()->findOrFail($candidate->santri_id);
            $lockedProposal = PermintaanPerubahanStatusSantri::query()->lockForUpdate()->findOrFail($candidate->getKey());
            $approval = ApprovalRequest::query()->lockForUpdate()->findOrFail($candidateApproval->getKey());
            if ($approval->approvable_type !== PermintaanPerubahanStatusSantri::class
                || (int) $approval->approvable_id !== (int) $lockedProposal->getKey()
                || ! $approval->isMenunggu()) {
                throw new InvalidArgumentException('Permintaan tidak lagi menunggu keputusan.');
            }

            $isRequester = (int) $approval->diminta_oleh === (int) $actor->getKey();
            $isApproverAdmin = $actor->hasRole('super_admin') || $actor->can('kelola_approval');
            if (! $isRequester && ! $isApproverAdmin) {
                throw new AuthorizationException('Hanya pemohon atau pengelola persetujuan lembaga yang dapat membatalkan permintaan.');
            }

            app(ApprovalService::class)->batalkan($approval, (int) $actor->getKey(), trim($alasan));
        });
    }

    public function bolehMemutus(ApprovalRequest $request, User $actor): bool
    {
        if (! tenancy()->initialized || tenancy()->tenant === null
            || (string) $actor->tenant_id !== (string) tenancy()->tenant->getTenantKey()
            || (string) $request->tenant_id !== (string) tenancy()->tenant->getTenantKey()
            || (int) $request->diminta_oleh === (int) $actor->getKey()) {
            return false;
        }

        return $actor->hasRole('super_admin') || $actor->hasRole((string) $request->approver_role);
    }

    private function terapkanPerubahan(PermintaanPerubahanStatusSantri $proposal, Santri $santri): void
    {
        $statusTujuan = (string) $proposal->status_tujuan;
        $tanggal = $proposal->tanggal_status->toDateString();
        $alasan = trim((string) $proposal->alasan);

        if ($statusTujuan === 'lulus') {
            $data = $proposal->data ?? [];
            $tahunLulus = (string) ($data['tahun_lulus'] ?? '');
            if (! preg_match('/^\d{4}$/', $tahunLulus)) {
                throw new RuntimeException('Data tahun lulus tidak valid; status tidak berubah.');
            }

            Alumni::firstOrCreate(
                ['tenant_id' => $santri->tenant_id, 'santri_id' => $santri->getKey()],
                [
                    'tahun_lulus' => $tahunLulus,
                    'tanggal_lulus' => $tanggal,
                    'lembaga_id' => $data['lembaga_id'] ?? null,
                    'status_lanjutan' => $data['status_lanjutan'] ?? null,
                    'sekolah_tujuan' => $data['sekolah_tujuan'] ?? null,
                ],
            );
        }

        $statusRecord = [
            'tenant_id' => $santri->tenant_id,
            'santri_id' => $santri->getKey(),
            'status' => $statusTujuan,
            'tanggal_status' => $tanggal,
            'alasan' => $alasan,
            'created_by' => $proposal->created_by,
        ];
        if ($statusTujuan === 'cuti') {
            $statusRecord['durasi_cuti_hari'] = $proposal->durasi_cuti_hari;
            $statusRecord['tanggal_kembali'] = Carbon::parse($tanggal)->addDays((int) $proposal->durasi_cuti_hari)->toDateString();
        }
        if ($statusTujuan === 'keluar') {
            $statusRecord['file_surat_path'] = $proposal->file_surat_path;
        }
        StatusSantri::create($statusRecord);

        Santri::query()->whereKey($santri->getKey())->update([
            'status' => $statusTujuan,
            ...(in_array($statusTujuan, ['keluar', 'dikeluarkan', 'lulus'], true) ? ['kelas_id' => null] : []),
        ]);

        if (in_array($statusTujuan, ['keluar', 'dikeluarkan', 'lulus'], true)) {
            PenempatanKelas::query()
                ->where('santri_id', $santri->getKey())
                ->where('is_current', true)
                ->update(['is_current' => false]);
        }
    }

    /**
     * Acquire locks in the same order as ajukan(): Santri → proposal → approval.
     * This avoids lock-order deadlocks between an approval and a concurrent
     * status submission or cancellation for the same Santri.
     *
     * @return array{0: ApprovalRequest, 1: PermintaanPerubahanStatusSantri, 2: Santri}
     */
    private function lockWorkflow(ApprovalRequest $request): array
    {
        $candidateRequest = ApprovalRequest::query()->findOrFail($request->getKey());
        if ($candidateRequest->approvable_type !== PermintaanPerubahanStatusSantri::class) {
            throw new InvalidArgumentException('Jenis permintaan persetujuan tidak sesuai.');
        }

        $candidateProposal = PermintaanPerubahanStatusSantri::query()->findOrFail($candidateRequest->approvable_id);
        $santri = Santri::query()->lockForUpdate()->findOrFail($candidateProposal->santri_id);
        $proposal = PermintaanPerubahanStatusSantri::query()->lockForUpdate()->findOrFail($candidateProposal->getKey());
        $lockedRequest = ApprovalRequest::query()->lockForUpdate()->findOrFail($candidateRequest->getKey());

        if ($lockedRequest->approvable_type !== PermintaanPerubahanStatusSantri::class
            || (int) $lockedRequest->approvable_id !== (int) $proposal->getKey()
            || (string) $proposal->tenant_id !== (string) $santri->tenant_id
            || (string) $lockedRequest->tenant_id !== (string) $santri->tenant_id) {
            throw new ModelNotFoundException;
        }

        return [$lockedRequest, $proposal, $santri];
    }

    private function authorizeDecision(ApprovalRequest $request, User $actor): void
    {
        if (! $this->bolehMemutus($request, $actor)) {
            throw new AuthorizationException('Anda bukan penyetuju yang ditetapkan atau pemohon tidak dapat menyetujui permintaannya sendiri.');
        }
    }

    private function authorizeRequester(User $actor, string $target): void
    {
        $allowed = $actor->can('manage_santri') || ($target === 'lulus' && $actor->can('manage_alumni'));
        if (! $allowed) {
            throw new AuthorizationException('Anda tidak berwenang mengajukan perubahan status santri.');
        }
    }

    private function ensureTenantActor(User $actor): string
    {
        if (! tenancy()->initialized || tenancy()->tenant === null) {
            throw new RuntimeException('Tenant context belum aktif untuk perubahan status santri.');
        }

        $tenantId = (string) tenancy()->tenant->getTenantKey();
        if ((string) $actor->tenant_id !== $tenantId) {
            throw new AuthorizationException('Pengguna tidak berada pada tenant aktif.');
        }

        return $tenantId;
    }
}
