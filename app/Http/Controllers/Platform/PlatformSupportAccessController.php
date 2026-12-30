<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformSupportAccessGrant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlatformSupportAccessService;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformSupportAccessController extends Controller
{
    public function view(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request); $page=base_path('frontend/central/out/platform/support-access-view/index.html'); abort_unless(is_file($page),404); $html=str_replace('</head>','<meta name="csrf-token" content="'.e(csrf_token()).'"></head>',file_get_contents($page)); return response($html)->header('Cache-Control','private,no-store');
    }
    public function start(Request $request, Tenant $tenant, PlatformSupportAccessService $access): RedirectResponse
    {
        $operator = $this->guard($request);
        $data = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:20', 'max:500'],
        ]);
        $reason = trim((string) $data['reason']);
        if (mb_strlen($reason) < 20) {
            throw ValidationException::withMessages(['reason' => 'Tuliskan alasan teknis yang menjelaskan pekerjaan dukungan.']);
        }

        $grant = $access->start($operator, $tenant, (int) $data['ticket_id'], $reason, $request->session()->getId());

        return redirect()->to(url('/platform/support-access-view?grant='.$grant->getKey()))
            ->with('success', 'Akses diagnostik JIT aktif selama maksimal 30 menit.');
    }

    public function show(Request $request, PlatformSupportAccessGrant $grant, PlatformSupportAccessService $access): Response
    {
        $operator = $this->guard($request);
        $grant = $access->authorize($operator, $grant, $request->session()->getId());
        $diagnostics = $access->diagnostics($grant);
        // Fail closed if the timebox or ticket eligibility changed while the
        // read-only diagnostics were being collected.
        $grant = $access->authorize($operator, $grant, $request->session()->getId());
        $access->recordDiagnosticView($operator, $grant);

        return Inertia::render('Platform/SupportAccess', [
            'operator' => PlatformNavigation::operator($operator),
            'navigation' => PlatformNavigation::items('tenants'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'grant' => [
                'id' => $grant->getKey(),
                'scope' => PlatformSupportAccessService::SCOPE_DIAGNOSTICS_READ_ONLY,
                'ticket_number' => $grant->ticket_number,
                'justification' => $grant->justification,
                'started_at' => $grant->started_at?->toIso8601String(),
                'expires_at' => $grant->expires_at?->toIso8601String(),
            ],
            'diagnostics' => $diagnostics,
            'actions' => [
                'end' => route('platform.support-access.end', $grant),
            ],
        ]);
    }

    public function data(Request $request, PlatformSupportAccessService $access): JsonResponse
    {
        $operator=$this->guard($request); $grantId=$request->integer('grant'); $grant=PlatformSupportAccessGrant::query()->findOrFail($grantId); $grant=$access->authorize($operator,$grant,$request->session()->getId()); $diagnostics=$access->diagnostics($grant);
        return response()->json(['ok'=>true,'data'=>['grant'=>['id'=>$grant->getKey(),'ticket_number'=>$grant->ticket_number,'justification'=>$grant->justification,'expires_at'=>$grant->expires_at?->toIso8601String()],'diagnostics'=>$diagnostics]])->header('Cache-Control','private,no-store');
    }

    public function end(Request $request, PlatformSupportAccessGrant $grant, PlatformSupportAccessService $access): RedirectResponse
    {
        $operator = $this->guard($request);
        $requestedGrantId = (int) $grant->getKey();
        $currentGrant = $access->activeFor($operator, $request->session()->getId());
        abort_unless($currentGrant !== null && (int) $currentGrant->getKey() === $requestedGrantId, 403);
        $grant = $currentGrant;
        $access->end($operator, $grant, $request->session()->getId());

        $destination = $grant->scope === PlatformSupportAccessService::SCOPE_TICKET_CONTENT_READ_ONLY
            ? url('/platform/support-desk?ticket='.$grant->ticket_id)
            : url('/platform/tenants/'.$grant->tenant_id);

        return redirect()->to($destination)
            ->with('success', 'Akses dukungan JIT diakhiri.');
    }

    private function guard(Request $request): User
    {
        $operator = $request->user();
        abort_unless($operator instanceof User && $operator->isPlatformSuperAdmin(), 403);

        return $operator;
    }
}
