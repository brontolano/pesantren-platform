<?php

namespace App\Support;

final class PublicModulePaths
{
    public const SLUGS = [
        'core', 'kesantrian', 'keuangan', 'notifikasi', 'cms', 'ppdb', 'portal_wali', 'ledger', 'pajak', 'payroll',
        'pembiayaan', 'pengadaan', 'akademik', 'asrama', 'tahfidz', 'kesehatan', 'kegiatan', 'mutu', 'crm', 'koperasi',
        'file_storage', 'ai',
    ];

    private const TENANT_ROUTE_CONFLICTS = ['keuangan', 'notifikasi', 'ppdb', 'pajak'];

    public static function canonicalPath(string $slug): string
    {
        if (! in_array($slug, self::SLUGS, true)) {
            throw new \InvalidArgumentException("Unknown public module slug: {$slug}");
        }

        return in_array($slug, self::TENANT_ROUTE_CONFLICTS, true)
            ? '/modul/'.$slug
            : '/'.$slug;
    }

    /** @return list<string> */
    public static function canonicalPaths(): array
    {
        return array_map([self::class, 'canonicalPath'], self::SLUGS);
    }
}
