<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class PlatformNavigation
{
    /** @return list<array{label: string, icon: string, href: string, active: bool, group: string}> */
    public static function items(string $active = 'home', ?User $user = null): array
    {
        $user ??= auth()->user();
        $user = $user instanceof User ? $user : null;
        $items = [
            ['key' => 'home', 'label' => 'Beranda', 'icon' => 'home', 'href' => url('/platform'), 'group' => 'utama'],
            ['key' => 'tenants', 'label' => 'Mitra', 'icon' => 'users', 'href' => url('/platform/tenants'), 'group' => 'lembaga'],
            ['key' => 'module-catalog', 'label' => 'Katalog Modul', 'icon' => 'layers', 'href' => url('/platform/katalog-modul'), 'group' => 'lembaga'],
            ['key' => 'leads', 'label' => 'Pendaftaran', 'icon' => 'clipboard', 'href' => url('/platform/platform-institution-leads'), 'group' => 'lembaga'],
            ['key' => 'domains', 'label' => 'Domain & Website', 'icon' => 'globe', 'href' => url('/platform/domain-website'), 'group' => 'lembaga'],
            ['key' => 'tickets', 'label' => 'Tiket Sistem', 'icon' => 'ticket', 'href' => url('/platform/support-desk'), 'group' => 'layanan'],
            ['key' => 'visits', 'label' => 'Pendampingan', 'icon' => 'calendar', 'href' => url('/platform/platform-visit-schedules'), 'group' => 'layanan'],
            ['key' => 'server', 'label' => 'Server', 'icon' => 'server', 'href' => url('/platform/server'), 'group' => 'keandalan'],
            ['key' => 'ai', 'label' => 'AI', 'icon' => 'sparkles', 'href' => url('/platform/ai-platform'), 'group' => 'ai'],
            ['key' => 'knowledge', 'label' => 'Knowledge Resmi', 'icon' => 'book', 'href' => url('/platform/knowledge-resmi'), 'group' => 'ai'],
            ['key' => 'incidents', 'label' => 'Log Gangguan', 'icon' => 'alert', 'href' => url('/platform/log-gangguan'), 'group' => 'keandalan'],
            ['key' => 'audit', 'label' => 'Log Audit', 'icon' => 'history', 'href' => url('/platform/audit'), 'group' => 'akses'],
            ['key' => 'chat', 'label' => 'Customer Service', 'icon' => 'chat', 'href' => url('/platform/central-chat-conversations'), 'group' => 'layanan'],
            ['key' => 'notifications', 'label' => 'Pusat Notifikasi', 'icon' => 'bell', 'href' => url('/platform/platform-broadcasts'), 'group' => 'konten-komunikasi'],
            ['key' => 'blog', 'label' => 'Blog Pusat', 'icon' => 'book', 'href' => url('/platform/central-articles'), 'group' => 'konten-komunikasi'],
            ['key' => 'users', 'label' => 'Pengguna Pusat', 'icon' => 'users', 'href' => url('/platform/users'), 'group' => 'akses'],
            ['key' => 'roles', 'label' => 'Peran & Izin', 'icon' => 'shield', 'href' => url('/platform/roles'), 'group' => 'akses'],
            ['key' => 'sessions', 'label' => 'Sesi Operator', 'icon' => 'lock', 'href' => url('/platform/security/sessions'), 'group' => 'akses'],
            ['key' => 'menu-settings', 'label' => 'Pengaturan menu', 'icon' => 'menu', 'href' => url('/platform/pengaturan-menu'), 'group' => 'akses'],
        ];

        $isPlatformSuperAdmin = $user instanceof User && $user->isPlatformSuperAdmin();
        $visible = [
            'home' => $isPlatformSuperAdmin,
            'tenants' => $isPlatformSuperAdmin,
            'module-catalog' => $isPlatformSuperAdmin,
            'leads' => $isPlatformSuperAdmin,
            'domains' => $isPlatformSuperAdmin,
            'tickets' => $isPlatformSuperAdmin,
            'visits' => $isPlatformSuperAdmin,
            'server' => $isPlatformSuperAdmin,
            'ai' => $isPlatformSuperAdmin,
            'knowledge' => CentralChatKnowledgeAccess::can($user),
            'incidents' => $isPlatformSuperAdmin,
            'audit' => $isPlatformSuperAdmin,
            'chat' => CentralChatAccess::can($user),
            'notifications' => PlatformBroadcastAccess::can($user),
            'blog' => CentralBlogAccess::can($user, CentralBlogAccess::WRITE)
                || CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW)
                || CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH),
            'users' => $user instanceof User && ($user->isPlatformSuperAdmin() || $user->can('manage_users')),
            'roles' => $user instanceof User && ($user->isPlatformSuperAdmin() || $user->can('manage_roles')),
            'sessions' => $user instanceof User && $user->tenant_id === null,
            'menu-settings' => $user instanceof User && $user->tenant_id === null,
        ];

        return array_map(static function (array $item) use ($active): array {
            $item['active'] = $item['key'] === $active;
            unset($item['key']);

            return $item;
        }, array_values(array_filter($items, static fn (array $item): bool => $visible[$item['key']] ?? false)));
    }

    /** @return array{id: int|string, name: string, email: string, role: string} */
    public static function operator(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->isPlatformSuperAdmin() ? 'Superadmin Platform' : 'Operator Platform',
        ];
    }

    public static function legacyPanelUrl(?User $user = null): ?string
    {
        $user ??= auth()->user();

        return $user instanceof User && $user->isPlatformSuperAdmin()
            ? url('/platform/aktivasi-modul-tenant')
            : null;
    }
}
