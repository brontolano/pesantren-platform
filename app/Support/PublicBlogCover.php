<?php

namespace App\Support;

use App\Models\CentralArticle;

final class PublicBlogCover
{
    private const EDITORIAL_COVERS = [
        'mulai-digitalisasi-pesantren-petakan-alur-kerja' => [
            'legacy' => '/assets/blog/covers/01-digitalisasi-alur-kerja.png',
            'editorial' => 'assets/blog/covers/editorial/01-digitalisasi-alur-kerja.webp',
            'legacy_alt' => 'Tiga pengurus pesantren memetakan alur kerja pada papan bersama.',
            'alt' => 'Pengurus pesantren menyusun urutan proses bersama pada papan alur kerja digital.',
        ],
        'menata-data-lembaga-satu-sumber-jelas' => [
            'legacy' => '/assets/blog/covers/02-data-sumber-rujukan.png',
            'editorial' => 'assets/blog/covers/editorial/02-data-sumber-rujukan.webp',
            'legacy_alt' => 'Dua pengelola menata berkas dan menyepakati satu rujukan data.',
            'alt' => 'Dua pengelola merapikan berkas dan menyatukan catatan pada satu sumber digital.',
        ],
        'menetapkan-hak-akses-digital-sesuai-tanggung-jawab' => [
            'legacy' => '/assets/blog/covers/03-hak-akses-peran.png',
            'editorial' => 'assets/blog/covers/editorial/03-hak-akses-peran.webp',
            'legacy_alt' => 'Tiga pengelola meninjau matriks akses berbentuk kartu dan ikon.',
            'alt' => 'Pengelola memberikan kunci akses digital yang berbeda kepada tiap peran tim.',
        ],
        'menyusun-situs-pesantren-jawab-pertanyaan-pengunjung' => [
            'legacy' => '/assets/blog/covers/04-situs-pesantren-pengunjung.png',
            'editorial' => 'assets/blog/covers/editorial/04-situs-pesantren-pengunjung.webp',
            'legacy_alt' => 'Pengunjung dewasa memeriksa situs lembaga di ponsel di pintu masuk.',
            'alt' => 'Pengelola dan pengunjung meninjau rancangan halaman situs lembaga di laptop.',
        ],
        'alur-editorial-tertib-informasi-resmi' => [
            'legacy' => '/assets/blog/covers/05-alur-editorial.png',
            'editorial' => 'assets/blog/covers/editorial/05-alur-editorial.webp',
            'legacy_alt' => 'Editor dan pemeriksa meninjau halaman informasi di meja kerja.',
            'alt' => 'Dua editor mengatur kartu konten pada papan kalender editorial.',
        ],
        'konten-situs-nyaman-dibaca-di-ponsel' => [
            'legacy' => '/assets/blog/covers/06-konten-ponsel.png',
            'editorial' => 'assets/blog/covers/editorial/06-konten-ponsel.webp',
            'legacy_alt' => 'Pengelola membuka situs pada ponsel di ruang kerja.',
            'alt' => 'Dua pengelola memeriksa tampilan artikel pada ponsel dan tablet.',
        ],
        'menilai-kesiapan-sebelum-memilih-sistem-digital' => [
            'legacy' => '/assets/blog/covers/07-kesiapan-sistem.png',
            'editorial' => 'assets/blog/covers/editorial/07-kesiapan-sistem.webp',
            'legacy_alt' => 'Tim pengelola membahas peta proses dan daftar kesiapan di meja.',
            'alt' => 'Tim lembaga memilih langkah awal dari beberapa tahap kesiapan sistem.',
        ],
        'mengelompokkan-informasi-publik-internal-terbatas' => [
            'legacy' => '/assets/blog/covers/08-klasifikasi-informasi.png',
            'editorial' => 'assets/blog/covers/editorial/08-klasifikasi-informasi.webp',
            'legacy_alt' => 'Petugas membagi dokumen ke tiga baki dan menyimpan satu berkas di laci.',
            'alt' => 'Pengelola mengelompokkan dokumen ke tingkat akses publik, tim, dan terbatas.',
        ],
        'memantau-layanan-digital-dengan-sinyal-tepat' => [
            'legacy' => '/assets/blog/covers/09-pemantauan-layanan.png',
            'editorial' => 'assets/blog/covers/editorial/09-pemantauan-layanan.webp',
            'legacy_alt' => 'Petugas operasional memeriksa grafik status layanan di monitor.',
            'alt' => 'Tim operasional meninjau status layanan digital dan menindaklanjuti satu tanda perhatian.',
        ],
    ];

    public static function url(CentralArticle $article): ?string
    {
        $cover = self::editorialCover($article);

        return $cover !== null ? asset($cover['editorial']) : $article->featuredImageUrl();
    }

    public static function alt(CentralArticle $article): string
    {
        $cover = self::editorialCover($article);

        if ($cover !== null && trim((string) $article->featured_alt_text) === $cover['legacy_alt']) {
            return $cover['alt'];
        }

        return $article->featuredImageAltText();
    }

    private static function editorialCover(CentralArticle $article): ?array
    {
        $cover = self::EDITORIAL_COVERS[$article->slug] ?? null;

        return $cover !== null
            && $article->featured_media_id === null
            && trim((string) $article->featured_image_url) === $cover['legacy']
            ? $cover
            : null;
    }
}
