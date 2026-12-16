<?php

declare(strict_types=1);

namespace App\Support;

final class PublicSiteTree
{
    /** @return list<array{label: string, items: list<array{label: string, href: string, note?: string}>}> */
    public static function groups(): array
    {
        $moduleLabels = [
            'core' => 'Inti Sistem',
            'kesantrian' => 'Kesantrian',
            'keuangan' => 'Keuangan',
            'notifikasi' => 'Notifikasi WA',
            'cms' => 'Website & CMS',
            'ppdb' => 'PPDB',
            'portal_wali' => 'Portal Wali',
            'ledger' => 'Buku Besar',
            'pajak' => 'Pajak',
            'payroll' => 'Payroll',
            'pembiayaan' => 'Pembiayaan',
            'pengadaan' => 'Pengadaan',
            'akademik' => 'Akademik',
            'asrama' => 'Asrama',
            'tahfidz' => 'Tahfidz',
            'kesehatan' => 'Kesehatan & Konseling',
            'kegiatan' => 'Kegiatan & Perizinan',
            'mutu' => 'Mutu / SYAMIL',
            'crm' => 'CRM & Penawaran',
            'koperasi' => 'Koperasi / POS',
            'file_storage' => 'File Storage',
            'ai' => 'AI Khadim Digital',
        ];

        return [
            [
                'label' => 'Mulai',
                'items' => [
                    ['label' => 'Beranda', 'href' => route('home')],
                    ['label' => 'Cara kerja', 'href' => route('public.how-it-works')],
                    ['label' => 'Untuk lembaga', 'href' => route('public.audience')],
                    ['label' => 'Jelajahi platform', 'href' => route('public.platform.explore')],
                    ['label' => 'Konsultasi', 'href' => route('public.register')],
                ],
            ],
            [
                'label' => 'Platform & layanan',
                'items' => [
                    ['label' => 'Layanan', 'href' => route('public.services')],
                    ['label' => 'Status layanan', 'href' => route('public.status')],
                    ['label' => 'Bantuan', 'href' => route('public.help')],
                    ['label' => 'Kontak', 'href' => route('public.contact')],
                ],
            ],
            [
                'label' => 'Katalog modul · roadmap',
                'items' => array_map(
                    static fn (string $slug, string $label): array => [
                        'label' => $label,
                        'href' => route('public.module.catalog.'.$slug),
                        'note' => 'Roadmap · perlu validasi',
                    ],
                    array_keys($moduleLabels),
                    array_values($moduleLabels),
                ),
            ],
            [
                'label' => 'Tentang & kebijakan',
                'items' => [
                    ['label' => 'Tentang pesantren.online', 'href' => route('public.about')],
                    ['label' => 'Keamanan & privasi', 'href' => route('public.security')],
                    ['label' => 'Aksesibilitas', 'href' => route('public.accessibility')],
                    ['label' => 'Ketentuan penggunaan', 'href' => route('legal.terms')],
                    ['label' => 'Kebijakan privasi', 'href' => route('legal.privacy')],
                    ['label' => 'Kebijakan cookie', 'href' => route('legal.cookies')],
                    ['label' => 'Panduan brand', 'href' => route('brand.guidelines')],
                ],
            ],
            [
                'label' => 'Artikel',
                'items' => [
                    ['label' => 'Blog pesantren.online', 'href' => route('public.blog.index')],
                ],
            ],
        ];
    }
}
