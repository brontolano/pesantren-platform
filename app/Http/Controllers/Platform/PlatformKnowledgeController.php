<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\CentralChatKnowledgeAccess;
use App\Support\PlatformNavigation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AI\Models\PlatformKnowledgeSource;
use Modules\AI\Services\PlatformKnowledgeApprovalService;
use RuntimeException;
use Throwable;

final class PlatformKnowledgeController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless(CentralChatKnowledgeAccess::can($user), 403);
        $page = base_path('frontend/central/out/platform/knowledge/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }

        return Inertia::render('Platform/Knowledge', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('knowledge'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'sources' => $this->sources(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user=$request->user(); abort_unless(CentralChatKnowledgeAccess::can($user),403);
        return response()->json(['ok'=>true,'data'=>['sources'=>$this->sources()]])->header('Cache-Control','private,no-store');
    }

    public function storeDraft(Request $request, PlatformKnowledgeApprovalService $service): RedirectResponse
    {
        $user = $this->guard($request);

        try {
            $service->createDraft(
                $user,
                (string) $request->input('title', ''),
                (string) $request->input('content', ''),
            );

            return back()->with('success', 'Draf knowledge tersimpan.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['action' => 'Draf knowledge belum tersimpan.']);
        }
    }

    public function submit(Request $request, PlatformKnowledgeSource $source, PlatformKnowledgeApprovalService $service): RedirectResponse
    {
        return $this->run($request, 'Knowledge diajukan untuk persetujuan.', fn ($user) => $service->submit($source, $user));
    }

    public function approve(Request $request, PlatformKnowledgeSource $source, PlatformKnowledgeApprovalService $service): RedirectResponse
    {
        return $this->run($request, 'Knowledge disetujui dan aktif untuk Chat publik.', fn ($user) => $service->approve($source, $user));
    }

    public function reject(Request $request, PlatformKnowledgeSource $source, PlatformKnowledgeApprovalService $service): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return $this->run($request, 'Knowledge ditolak dan alasannya dicatat.', fn ($user) => $service->reject($source, $user, (string) $request->input('reason')));
    }

    public function revoke(Request $request, PlatformKnowledgeSource $source, PlatformKnowledgeApprovalService $service): RedirectResponse
    {
        return $this->run($request, 'Knowledge dicabut dari Chat publik.', fn ($user) => $service->revoke($source, $user, 'Dicabut dari halaman Knowledge Resmi.'));
    }

    public function saveRevision(Request $request, PlatformKnowledgeSource $source, PlatformKnowledgeApprovalService $service): RedirectResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'content' => ['required', 'string'],
        ]);

        return $this->run($request, 'Revisi knowledge dibuat sebagai draf baru.', fn ($user) => $service->createRevision(
            $source,
            $user,
            (string) $request->input('title'),
            (string) $request->input('content'),
        ));
    }

    /** @return list<array<string, mixed>> */
    private function sources(): array
    {
        return PlatformKnowledgeSource::query()
            ->withCount('audits')
            ->with(['createdBy', 'audits' => fn ($query) => $query
                ->with('actor')
                ->orderByDesc('created_at')
                ->orderByDesc('id')])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PlatformKnowledgeSource $source): array => [
                'id' => $source->getKey(),
                'source_key' => $source->source_key,
                'version' => $source->version,
                'title' => $source->title,
                'content' => $source->content,
                'content_preview' => Str::limit($source->content, 260),
                'status' => $source->status,
                'status_label' => self::statusLabel($source->status),
                'created_by' => $source->createdBy?->name ?: 'Sistem',
                'source_type' => data_get($source->meta, 'source_type', 'Belum Ada Data'),
                'audience' => data_get($source->meta, 'audience', 'Belum Ada Data'),
                'rejection_reason' => $source->rejection_reason,
                'audit_count' => $source->audits_count,
                'audits' => $source->audits->map(fn ($audit): array => [
                    'action' => $audit->action,
                    'from_status' => $audit->from_status,
                    'to_status' => $audit->to_status,
                    'created_at' => optional($audit->created_at)?->toIso8601String(),
                    'actor' => $audit->actor?->name ?: 'Sistem',
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    private function guard(Request $request): \App\Models\User
    {
        $user = $request->user();
        abort_unless(CentralChatKnowledgeAccess::can($user), 403);

        return $user;
    }

    private function run(Request $request, string $success, callable $action): RedirectResponse
    {
        $user = $this->guard($request);

        try {
            $action($user);

            return back()->with('success', $success);
        } catch (AuthorizationException|ValidationException $exception) {
            throw $exception;
        } catch (RuntimeException $exception) {
            return back()->withErrors(['action' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['action' => 'Perubahan knowledge belum tersimpan.']);
        }
    }

    private static function statusLabel(?string $status): string
    {
        return match ($status) {
            PlatformKnowledgeSource::STATUS_DRAFT => 'Draf',
            PlatformKnowledgeSource::STATUS_PENDING_APPROVAL => 'Menunggu persetujuan',
            PlatformKnowledgeSource::STATUS_APPROVED => 'Disetujui',
            PlatformKnowledgeSource::STATUS_REJECTED => 'Ditolak',
            PlatformKnowledgeSource::STATUS_REVOKED => 'Dicabut',
            default => 'Belum ada data',
        };
    }
}
