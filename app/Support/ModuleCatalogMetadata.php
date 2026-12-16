<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Bahasa katalog modul yang dapat dibaca operator pesantren.
 *
 * Metadata ini sengaja memisahkan apa yang sudah dapat dijelaskan dari keputusan
 * yang belum disetujui. Nilai `undecided` bukan tanda modul siap dipakai; ia
 * membuat kekosongan keputusan terlihat di katalog pusat tanpa mengarang owner,
 * profil support, atau strategi build/buy/integrate.
 */
final class ModuleCatalogMetadata
{
    /** @var array<string, string> */
    private const DESCRIPTIONS = [
        'core' => 'Layanan inti platform, autentikasi, dan fondasi ruang kerja pesantren.',
        'kesantrian' => 'Data santri, pembinaan, presensi, dan operasional dasar pesantren.',
        'keuangan' => 'Tagihan, pembayaran, dan pencatatan keuangan operasional pesantren.',
        'notifikasi' => 'Pemberitahuan platform dan kanal komunikasi yang dikonfigurasi pesantren.',
        'cms' => 'Situs publik pesantren, profil, konten, dan publikasi informasi resmi.',
        'ppdb' => 'Penerimaan santri baru: formulir pendaftaran online, seleksi, dan pengumuman.',
        'portal_wali' => 'Wali memantau tagihan, tabungan, dan perkembangan anak melalui ponsel.',
        'akademik' => 'Lembaga, kelas, mata pelajaran, jadwal, nilai, dan rapor.',
        'asrama' => 'Blok/kamar, penempatan santri, dan presensi asrama.',
        'tahfidz' => 'Halaqah, setoran hafalan, dan munaqasyah.',
        'kesehatan' => 'UKS: stok obat, rekam pemeriksaan, dan konseling.',
        'kegiatan' => 'Agenda kegiatan dan perizinan santri.',
        'mutu' => 'Sasaran dan rapor mutu pesantren (SYAMIL).',
        'ledger' => 'Buku besar akuntansi double-entry untuk laporan keuangan.',
        'pajak' => 'Perhitungan dan laporan pajak.',
        'payroll' => 'Gaji/bisyaroh pegawai dan guru.',
        'pembiayaan' => 'Aset dan inventaris pesantren.',
        'pengadaan' => 'Pembelian, stok, dan supplier.',
        'crm' => 'Funnel/pipeline calon santri serta penawaran untuk proses penerimaan.',
        'koperasi' => 'Koperasi/POS: stok barang, gudang, batch, dan kedaluwarsa.',
        'file_storage' => 'Penyimpanan dokumen dan media pesantren sesuai kapasitas layanan.',
        'ai' => 'Asisten AI berbasis konten pengetahuan pesantren yang disetujui pengurus.',
    ];

    /** @var array<string, string> */
    private const PRIMARY_USERS = [
        'core' => 'Operator platform dan admin pesantren',
        'kesantrian' => 'Pengasuh dan admin pesantren',
        'keuangan' => 'Bendahara dan admin keuangan',
        'notifikasi' => 'Admin pesantren dan operator platform',
        'cms' => 'Admin konten dan pengurus pesantren',
        'ppdb' => 'Panitia PPDB dan admin pesantren',
        'portal_wali' => 'Admin pesantren dan wali santri',
        'akademik' => 'Kepala madrasah, guru, dan admin akademik',
        'asrama' => 'Pengasuh, musyrif, dan admin pesantren',
        'tahfidz' => 'Ustaz tahfidz dan pengasuh',
        'kesehatan' => 'Petugas UKS dan admin pesantren',
        'kegiatan' => 'Panitia kegiatan dan pengasuh',
        'mutu' => 'Tim penjaminan mutu dan pimpinan',
        'ledger' => 'Bendahara dan akuntan pesantren',
        'pajak' => 'Bendahara dan petugas pajak',
        'payroll' => 'Bendahara dan admin kepegawaian',
        'pembiayaan' => 'Pengurus sarana dan bendahara',
        'pengadaan' => 'Petugas pengadaan dan gudang',
        'crm' => 'Panitia PPDB dan tim penerimaan',
        'koperasi' => 'Pengelola koperasi dan gudang',
        'file_storage' => 'Admin pesantren dan pengelola dokumen',
        'ai' => 'Admin konten pengetahuan dan pimpinan',
    ];

    /** @return array{description:string,primary_users:string,specification_status:string,specification_status_label:string,support_profile:string,delivery_decision:string,known_gaps:list<string>} */
    public static function for(string $moduleKey): array
    {
        $hasDescription = array_key_exists($moduleKey, self::DESCRIPTIONS);
        $hasUsers = array_key_exists($moduleKey, self::PRIMARY_USERS);

        return [
            'description' => self::DESCRIPTIONS[$moduleKey] ?? 'Fungsi modul belum didokumentasikan.',
            'primary_users' => self::PRIMARY_USERS[$moduleKey] ?? 'Pengguna utama belum ditetapkan.',
            'specification_status' => $hasDescription && $hasUsers ? 'partial' : 'needs_validation',
            'specification_status_label' => $hasDescription && $hasUsers ? 'Sebagian' : 'Perlu validasi',
            'support_profile' => 'Belum ditetapkan per profil pesantren.',
            'delivery_decision' => 'Belum ditetapkan (build/buy/integrate).',
            'known_gaps' => [
                'Pemilik proses dan profil dukungan belum disetujui untuk pilot.',
                'Prasyarat peran, ekspor, retensi, dan pemulihan perlu dirinci per modul.',
                'Alasan keputusan build/buy/integrate belum dicatat pada registry.',
            ],
        ];
    }
}
