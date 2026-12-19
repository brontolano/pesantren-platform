<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;
use Modules\AI\Models\CentralChatConversation;
use App\Services\PlatformSupportAccessService;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'info' => fn () => $request->session()->get('info'),
                'warning' => fn () => $request->session()->get('warning'),
                'error' => fn () => $request->session()->get('error'),
                'platform_step_up_challenge' => fn () => $request->is('platform', 'platform/*')
                    ? $request->session()->get('platform_step_up_challenge')
                    : null,
            ],
            // F5 (sunset instalasi lama): flag per-tenant, default OFF di semua
            // tenant. Dipakai banner "Pasang aplikasi baru" di scope /guru /wali
            // /keuangan saat display-mode standalone. Lihat plan F5.
            'pwaLegacySwSelfdestruct' => fn (): bool => (bool) Setting::getTenantValue('pwa.legacy_sw_selfdestruct', false),
            'platform' => fn (): array => $this->platformProps($request),
            'supportAccess' => fn (): ?array => $this->supportAccessProps($request),
        ];
    }

    /** @return array<string, mixed>|null */
    private function supportAccessProps(Request $request): ?array
    {
        $user = $request->user();
        $centralHosts = array_map('strtolower', (array) config('tenancy.central_domains', []));

        if (! $request->is('platform', 'platform/*')
            || ! in_array(strtolower($request->getHost()), $centralHosts, true)
            || ! ($user instanceof User)
            || ! $user->isPlatformSuperAdmin()) {
            return null;
        }

        $grant = app(PlatformSupportAccessService::class)->activeFor($user, $request->session()->getId());
        if ($grant === null) {
            return null;
        }

        return [
            'id' => $grant->getKey(),
            'tenant_id' => (string) $grant->tenant_id,
            'tenant_name' => (string) ($grant->tenant?->public_name ?: $grant->tenant?->name ?: $grant->tenant_id),
            'ticket_number' => (string) $grant->ticket_number,
            'scope' => $grant->scope ?: PlatformSupportAccessService::SCOPE_DIAGNOSTICS_READ_ONLY,
            'expires_at' => $grant->expires_at?->toIso8601String(),
            'scope_label' => $grant->scope === PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY ? 'Isi tiket' : 'Diagnostik tenant',
            'show_url' => $grant->scope === PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY
                ? url('/platform/support-desk?ticket='.$grant->ticket_id)
                : route('platform.support-access.show', $grant),
            'end_url' => route('platform.support-access.end', $grant),
        ];
    }

    /** @return array{handoff_count: int} */
    private function platformProps(Request $request): array
    {
        if (! $request->is('platform', 'platform/*')) {
            return ['handoff_count' => 0, 'environment' => null];
        }

        // Login panel memakai root view yang sama, tetapi guest tidak mungkin
        // melihat badge handoff. Hindari query schema/database yang tidak perlu.
        if (! $request->user()) {
            return ['handoff_count' => 0, 'environment' => null];
        }

        $environment = match (config('app.env')) {
            'local' => 'Local',
            'staging' => 'Staging',
            'production' => 'Production',
            default => 'Tidak diketahui',
        };

        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $chatTableReady = Cache::remember(
            'platform.central_chat.table_ready.'.$central,
            now()->addMinute(),
            fn (): bool => Schema::connection($central)->hasTable('central_chat_conversations'),
        );
        if (! $chatTableReady) {
            return ['handoff_count' => 0, 'environment' => $environment];
        }

        $query = CentralChatConversation::query()
            ->where(function ($builder): void {
                $builder->where('status', CentralChatConversation::STATUS_HANDOFF)
                    ->orWhereJsonContains('meta->follow_up_pending', true);
            })
            ->where('status', '!=', CentralChatConversation::STATUS_CLOSED);

        // Sidebar hadir di setiap halaman pusat. Cache singkat mencegah setiap
        // perpindahan menu mengulang hitungan percakapan yang sama, tanpa
        // membuat badge tertinggal lebih dari beberapa detik.
        return [
            'handoff_count' => Cache::remember(
                'platform.central_chat.handoff_count',
                now()->addSeconds(5),
                fn (): int => $query->count(),
            ),
            'environment' => $environment,
        ];
    }
}
