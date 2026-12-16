<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;
use Modules\AI\Models\CentralChatConversation;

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
            ],
            // F5 (sunset instalasi lama): flag per-tenant, default OFF di semua
            // tenant. Dipakai banner "Pasang aplikasi baru" di scope /guru /wali
            // /keuangan saat display-mode standalone. Lihat plan F5.
            'pwaLegacySwSelfdestruct' => fn (): bool => (bool) Setting::getTenantValue('pwa.legacy_sw_selfdestruct', false),
            'platform' => fn (): array => $this->platformProps($request),
        ];
    }

    /** @return array{handoff_count: int} */
    private function platformProps(Request $request): array
    {
        if (! $request->is('platform', 'platform/*')) {
            return ['handoff_count' => 0];
        }

        // Login panel memakai root view yang sama, tetapi guest tidak mungkin
        // melihat badge handoff. Hindari query schema/database yang tidak perlu.
        if (! $request->user()) {
            return ['handoff_count' => 0];
        }

        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        $chatTableReady = Cache::remember(
            'platform.central_chat.table_ready.'.$central,
            now()->addMinute(),
            fn (): bool => Schema::connection($central)->hasTable('central_chat_conversations'),
        );
        if (! $chatTableReady) {
            return ['handoff_count' => 0];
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
        return ['handoff_count' => Cache::remember(
            'platform.central_chat.handoff_count',
            now()->addSeconds(5),
            fn (): int => $query->count(),
        )];
    }
}
