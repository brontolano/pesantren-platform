<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Filament\Resources\Tenants\TenantResource;
use App\Http\Controllers\Controller;
use App\Models\CentralArticle;
use App\Models\PlatformDomainHealth;
use App\Models\PlatformInstitutionLead;
use App\Models\PlatformSupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CentralBlogAccess;
use App\Support\CentralChatAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AI\Models\CentralChatConversation;

/**
 * Global Search/Cmd+K endpoint from the platform brief; category access follows
 * the source pages for TEN-01, TEN-03, SUP-02, and CHAT-01.
 */
final class PlatformSearchController extends Controller
{
    private const RESULTS_PER_CATEGORY = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->tenant_id === null, 403);

        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim((string) $validated['q']);

        if (mb_strlen($term) < 2) {
            return $this->response([]);
        }

        $like = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $results = [];

        if (TenantResource::canRecovery($user)) {
            Tenant::query()
                ->select(['id', 'name', 'status'])
                ->where(function ($query) use ($like): void {
                    $query->whereRaw("id LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('domains', fn ($domains) => $domains->whereRaw("domain LIKE ? ESCAPE '!'", [$like]));
                })
                ->orderBy('name')
                ->limit(self::RESULTS_PER_CATEGORY)
                ->get()
                ->each(function (Tenant $tenant) use (&$results): void {
                    $results[] = $this->result(
                        'mitra',
                        'Mitra',
                        (string) $tenant->name,
                        self::tenantStatusLabel((string) $tenant->status),
                        url('/platform/tenants/'.rawurlencode((string) $tenant->getKey())),
                    );
                });
        }

        if ($user->isPlatformSuperAdmin()) {
            PlatformInstitutionLead::query()
                ->select(['id', 'reference', 'organization', 'status'])
                ->where(fn ($query) => $query->whereRaw("organization LIKE ? ESCAPE '!'", [$like])->orWhereRaw("reference LIKE ? ESCAPE '!'", [$like]))
                ->orderByDesc('created_at')
                ->limit(self::RESULTS_PER_CATEGORY)
                ->get()
                ->each(function (PlatformInstitutionLead $lead) use (&$results): void {
                    $results[] = $this->result(
                        'pendaftaran',
                        'Pendaftaran',
                        (string) $lead->organization,
                        trim((string) $lead->reference.' · '.self::leadStatusLabel((string) $lead->status), ' ·'),
                        url('/platform/platform-institution-leads/'.$lead->getKey()),
                    );
                });

            PlatformSupportTicket::query()
                ->select(['id', 'ticket_number', 'tenant_id', 'status'])
                ->with('tenant:id,name')
                ->where(function ($query) use ($like): void {
                    $query->whereRaw("ticket_number LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('tenant', fn ($tenant) => $tenant->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
                })
                ->orderByDesc('last_reply_at')
                ->orderByDesc('created_at')
                ->limit(self::RESULTS_PER_CATEGORY)
                ->get()
                ->each(function (PlatformSupportTicket $ticket) use (&$results): void {
                    $results[] = $this->result(
                        'tiket',
                        'Tiket sistem',
                        (string) $ticket->ticket_number,
                        trim(($ticket->tenant?->name ?: 'Mitra tidak tersedia').' · '.self::ticketStatusLabel((string) $ticket->status)),
                        url('/platform/support-desk?ticket='.$ticket->getKey()),
                    );
                });

            PlatformDomainHealth::query()
                ->select(['id', 'tenant_id', 'domain', 'status'])
                ->with('tenant:id,name')
                ->where(function ($query) use ($like): void {
                    $query->whereRaw("domain LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('tenant', fn ($tenant) => $tenant->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
                })
                ->orderBy('domain')
                ->limit(self::RESULTS_PER_CATEGORY)
                ->get()
                ->each(function (PlatformDomainHealth $domain) use (&$results, $term): void {
                    $results[] = $this->result(
                        'domain',
                        'Domain',
                        (string) $domain->domain,
                        trim(($domain->tenant?->name ?: 'Platform').' · '.self::domainStatusLabel((string) $domain->status)),
                        url('/platform/domain-website?search='.rawurlencode($term)),
                    );
                });
        }

        if (CentralChatAccess::can($user) && ctype_digit($term)) {
            CentralChatConversation::query()
                ->select(['id', 'status'])
                ->whereKey((int) $term)
                ->limit(self::RESULTS_PER_CATEGORY)
                ->get()
                ->each(function (CentralChatConversation $conversation) use (&$results): void {
                    $results[] = $this->result(
                        'percakapan',
                        'Percakapan CS',
                        'Percakapan #'.$conversation->getKey(),
                        self::conversationStatusLabel((string) $conversation->status),
                        url('/platform/central-chat-conversations?conversation='.$conversation->getKey()),
                    );
                });
        }

        if ($this->canListArticles($user)) {
            CentralArticle::query()
                ->select(['id', 'title', 'status'])
                ->where(fn ($query) => $query->whereRaw("title LIKE ? ESCAPE '!'", [$like])->orWhereRaw("slug LIKE ? ESCAPE '!'", [$like]))
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(self::RESULTS_PER_CATEGORY)
                ->get()
                ->each(function (CentralArticle $article) use (&$results, $term): void {
                    $results[] = $this->result(
                        'artikel',
                        'Artikel pusat',
                        (string) $article->title,
                        self::articleStatusLabel((string) $article->status),
                        url('/platform/central-articles?q='.rawurlencode($term)),
                    );
                });
        }

        return $this->response($results);
    }

    /** @param array<int, array{type: string, type_label: string, title: string, description: string, url: string}> $results */
    private function response(array $results): JsonResponse
    {
        return response()->json(['results' => array_values($results)])
            ->header('Cache-Control', 'private, no-store');
    }

    /** @return array{type: string, type_label: string, title: string, description: string, url: string} */
    private function result(string $type, string $typeLabel, string $title, string $description, string $url): array
    {
        return [
            'type' => $type,
            'type_label' => $typeLabel,
            'title' => $title,
            'description' => $description,
            'url' => $url,
        ];
    }

    private function canListArticles(User $user): bool
    {
        return CentralBlogAccess::can($user, CentralBlogAccess::WRITE)
            || CentralBlogAccess::can($user, CentralBlogAccess::PREVIEW)
            || CentralBlogAccess::can($user, CentralBlogAccess::PUBLISH);
    }

    private static function tenantStatusLabel(string $status): string
    {
        return match ($status) {
            'registered' => 'Terdaftar', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan', 'inactive' => 'Nonaktif',
            default => 'Status belum diketahui',
        };
    }

    private static function leadStatusLabel(string $status): string
    {
        return match ($status) {
            'new' => 'Baru', 'processing' => 'Diproses', 'accepted' => 'Diterima', 'rejected' => 'Ditolak',
            default => 'Status belum diketahui',
        };
    }

    private static function ticketStatusLabel(string $status): string
    {
        return match ($status) {
            'open' => 'Terbuka', 'waiting' => 'Menunggu', 'closed' => 'Selesai',
            default => 'Status belum diketahui',
        };
    }

    private static function domainStatusLabel(string $status): string
    {
        return match ($status) {
            'normal' => 'Normal', 'monitoring' => 'Dalam pemantauan', 'slow' => 'Lambat',
            'dns_mismatch' => 'DNS salah arah', 'https_expired' => 'HTTPS bermasalah', 'unavailable' => 'Tidak dapat diakses',
            default => 'Belum ada data',
        };
    }

    private static function conversationStatusLabel(string $status): string
    {
        return match ($status) {
            CentralChatConversation::STATUS_AI => 'AI aktif',
            CentralChatConversation::STATUS_HANDOFF => 'Menunggu petugas',
            CentralChatConversation::STATUS_CLOSED => 'Ditutup',
            default => 'Status belum diketahui',
        };
    }

    private static function articleStatusLabel(string $status): string
    {
        return match ($status) {
            'draft' => 'Draf', 'scheduled' => 'Terjadwal', 'published' => 'Terbit',
            default => 'Status belum diketahui',
        };
    }
}
