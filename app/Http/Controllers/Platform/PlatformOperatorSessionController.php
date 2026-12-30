<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformOperatorSession;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PlatformOperatorSessionService;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformOperatorSessionController extends Controller
{
    public function index(Request $request, PlatformOperatorSessionService $sessions, AuditLogger $auditLogger): Response|\Symfony\Component\HttpFoundation\Response
    {
        $operator = $this->guard($request);
        $page = base_path('frontend/central/out/platform/sessions/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $available = $sessions->tableReady();
        $currentHash = $sessions->currentHash($request);
        $items = [];

        if ($available) {
            $items = PlatformOperatorSession::query()
                ->where('operator_id', $operator->getKey())
                ->whereNull('revoked_at')
                ->where('started_at', '>=', now()->subHours(8))
                ->where('last_activity_at', '>=', now()->subMinutes(30))
                ->orderByDesc('last_activity_at')
                ->limit(20)
                ->get()
                ->map(fn (PlatformOperatorSession $session): array => [
                    'id' => $session->getKey(),
                    'user_agent' => $auditLogger->redactSensitiveString((string) $session->user_agent) ?: 'Peramban tidak diketahui',
                    'started_at' => $session->started_at?->toIso8601String(),
                    'last_activity_at' => $session->last_activity_at?->toIso8601String(),
                    'is_current' => hash_equals((string) $session->session_hash, $currentHash),
                    'revoke_url' => url('/platform/security/sessions/'.$session->getKey().'/revoke'),
                ])->values()->all();
        }

        return Inertia::render('Platform/OperatorSessions', [
            'operator' => PlatformNavigation::operator($operator),
            'navigation' => PlatformNavigation::items('sessions', $operator),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($operator),
            'available' => $available,
            'sessions' => $items,
            'actions' => ['revoke_others' => url('/platform/security/sessions/revoke-others')],
        ]);
    }

    public function data(Request $request, PlatformOperatorSessionService $sessions, AuditLogger $auditLogger): JsonResponse
    {
        $operator=$this->guard($request); $items=[]; $available=$sessions->tableReady();
        if($available){$items=PlatformOperatorSession::query()->where('operator_id',$operator->getKey())->whereNull('revoked_at')->where('started_at','>=',now()->subHours(8))->where('last_activity_at','>=',now()->subMinutes(30))->latest('last_activity_at')->limit(20)->get()->map(fn(PlatformOperatorSession $s):array=>['id'=>$s->getKey(),'user_agent'=>$auditLogger->redactSensitiveString((string)$s->user_agent)?:'Peramban tidak diketahui','started_at'=>$s->started_at?->toIso8601String(),'last_activity_at'=>$s->last_activity_at?->toIso8601String(),'is_current'=>false])->values();}
        return response()->json(['ok'=>true,'data'=>['available'=>$available,'sessions'=>$items]])->header('Cache-Control','private,no-store');
    }

    public function revoke(
        Request $request,
        PlatformOperatorSession $session,
        PlatformOperatorSessionService $sessions,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $operator = $this->guard($request);
        abort_unless($sessions->tableReady(), 503);

        $centralConnection = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($centralConnection)->transaction(function () use ($request, $operator, $session, $sessions, $auditLogger): void {
            if (! $sessions->revokeSession($operator, $session, $sessions->currentHash($request))) {
                return;
            }

            $auditLogger->log('platform.session.revoked', $operator, $session, [
                'session_record_id' => $session->getKey(),
            ]);
        });

        return redirect()->to(url('/platform/security/sessions'))->with('success', 'Sesi operator diproses untuk dicabut.');
    }

    public function revokeOthers(Request $request, PlatformOperatorSessionService $sessions, AuditLogger $auditLogger): RedirectResponse
    {
        $operator = $this->guard($request);
        abort_unless($sessions->tableReady(), 503);

        $centralConnection = (string) config('tenancy.database.central_connection', config('database.default'));
        $revokedCount = DB::connection($centralConnection)->transaction(function () use ($request, $operator, $sessions, $auditLogger): int {
            $revokedCount = $sessions->revokeOtherSessions($operator, $sessions->currentHash($request));
            $auditLogger->log('platform.session.others_revoked', $operator, null, [
                'revoked_count' => $revokedCount,
            ]);

            return $revokedCount;
        });

        return redirect()->to(url('/platform/security/sessions'))
            ->with('success', $revokedCount > 0 ? "{$revokedCount} sesi operator lain dicabut." : 'Tidak ada sesi lain yang aktif.');
    }

    private function guard(Request $request): User
    {
        $operator = $request->user();
        abort_unless($operator instanceof User && $operator->tenant_id === null, 403);

        return $operator;
    }
}
