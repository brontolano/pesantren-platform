<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Mail\PlatformInstitutionRejectionMail;
use App\Models\PlatformInstitutionLead;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PlatformInstitutionActivationService;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class PlatformLeadController extends Controller
{
    public function index(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        $this->guard($user);
        $page = base_path('frontend/central/out/platform/leads/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next leads export is missing.');

        $status = $request->string('status')->toString();
        $status = in_array($status, ['new', 'processing', 'accepted', 'rejected'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);

        $base = PlatformInstitutionLead::query();
        $query = (clone $base)
            ->select([
                'id', 'reference', 'organization', 'institution_type', 'contact_name',
                'email', 'whatsapp', 'location', 'status', 'processed_by_user_id',
                'previous_lead_id', 'created_at',
            ])
            ->with('processor:id,name')
            ->when($status !== 'all', fn ($builder) => $builder->where('status', $status))
            ->when($search !== '', fn ($builder) => $builder->search($search))
            ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'processing' THEN 1 WHEN 'accepted' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at');

        $leads = $query->paginate(12)->withQueryString();
        $leads->setCollection($leads->getCollection()->map(fn (PlatformInstitutionLead $lead): array => $this->mapLead($lead)));
        $summary = (clone $base)->selectRaw(
            "COUNT(*) AS all_count,
             SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_count,
             SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) AS processing_count,
             SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) AS accepted_count,
             SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count"
        )->first();

        return Inertia::render('Platform/Leads', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('leads'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'filters' => ['status' => $status, 'q' => $search],
            'summary' => [
                'all' => (int) ($summary?->all_count ?? 0),
                'new' => (int) ($summary?->new_count ?? 0),
                'processing' => (int) ($summary?->processing_count ?? 0),
                'accepted' => (int) ($summary?->accepted_count ?? 0),
                'rejected' => (int) ($summary?->rejected_count ?? 0),
            ],
            'leads' => $leads,
            'permissions' => ['manage' => true],
            'actions' => ['detail_base' => url('/platform/platform-institution-leads')],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user(); $this->guard($user);
        $status = $request->string('status')->toString();
        $status = in_array($status, ['new', 'processing', 'accepted', 'rejected'], true) ? $status : 'all';
        $search = mb_substr(trim($request->string('q')->toString()), 0, 120);
        $base = PlatformInstitutionLead::query();
        $leads = (clone $base)->select(['id','reference','organization','institution_type','contact_name','email','whatsapp','location','status','processed_by_user_id','previous_lead_id','created_at'])->with('processor:id,name')->when($status !== 'all', fn ($q) => $q->where('status', $status))->when($search !== '', fn ($q) => $q->search($search))->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'processing' THEN 1 WHEN 'accepted' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")->orderByDesc('created_at')->paginate(12);
        $leads->setCollection($leads->getCollection()->map(fn (PlatformInstitutionLead $lead): array => $this->mapLead($lead)));
        $summary = (clone $base)->selectRaw("COUNT(*) AS all_count, SUM(status = 'new') AS new_count, SUM(status = 'processing') AS processing_count, SUM(status = 'accepted') AS accepted_count, SUM(status = 'rejected') AS rejected_count")->first();
        return response()->json(['ok' => true, 'data' => ['filters' => ['status' => $status, 'q' => $search], 'summary' => ['all' => (int) ($summary?->all_count ?? 0), 'new' => (int) ($summary?->new_count ?? 0), 'processing' => (int) ($summary?->processing_count ?? 0), 'accepted' => (int) ($summary?->accepted_count ?? 0), 'rejected' => (int) ($summary?->rejected_count ?? 0)], 'leads' => $leads]])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, PlatformInstitutionLead $lead): Response
    {
        $user = $request->user();
        $this->guard($user);
        $page = base_path('frontend/central/out/platform/leads/[id]/index.html');
        if (is_file($page)) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        abort(404, 'Next lead detail export is missing.');
        $lead->load(['processor', 'previousLead', 'activationTokens']);

        return Inertia::render('Platform/LeadDetail', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('leads'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'lead' => $this->mapLead($lead, true),
            'permissions' => ['manage' => true],
            'actions' => [
                'list' => url('/platform/platform-institution-leads'),
                'process' => url('/platform/platform-institution-leads/'.$lead->getKey().'/process'),
                'accept' => url('/platform/platform-institution-leads/'.$lead->getKey().'/accept'),
                'reject' => url('/platform/platform-institution-leads/'.$lead->getKey().'/reject'),
                'resend' => url('/platform/platform-institution-leads/'.$lead->getKey().'/resend'),
            ],
        ]);
    }

    public function detailData(Request $request, PlatformInstitutionLead $lead): JsonResponse
    {
        $this->guard($request->user());
        $lead->load(['processor', 'previousLead', 'activationTokens']);
        return response()->json(['ok' => true, 'data' => ['lead' => $this->mapLead($lead, true)]])->header('Cache-Control', 'private, no-store');
    }

    public function process(Request $request, PlatformInstitutionLead $lead): RedirectResponse
    {
        $user = $this->guard($request->user());
        $central = (string) config('tenancy.database.central_connection', config('database.default'));
        DB::connection($central)->transaction(function () use ($user, $lead): void {
            $lead = PlatformInstitutionLead::query()->whereKey($lead->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lead->status === 'new', 422, 'Pengajuan ini sudah mulai diperiksa.');
            $lead->forceFill(['status' => 'processing', 'processed_by_user_id' => $user->getKey(), 'processed_at' => now()])->save();
            app(AuditLogger::class)->log('institution_lead.processing_started', $user, $lead, ['lead_reference' => $lead->reference, 'status' => 'processing']);
        });

        return $this->backToLead($lead, 'Pemeriksaan pengajuan dimulai.');
    }

    public function accept(Request $request, PlatformInstitutionLead $lead): RedirectResponse
    {
        $user = $this->guard($request->user());
        $lead = DB::connection($this->centralConnection())->transaction(function () use ($lead, $user): PlatformInstitutionLead {
            $lead = PlatformInstitutionLead::query()->whereKey($lead->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(in_array($lead->status, ['new', 'processing'], true), 422, 'Pengajuan tidak dapat diterima pada status ini.');
            $lead->forceFill([
                'status' => 'accepted',
                'accepted_at' => now(),
                'processed_by_user_id' => $user->getKey(),
                'processed_at' => $lead->processed_at ?? now(),
            ])->save();
            app(AuditLogger::class)->log('institution_lead.accepted', $user, $lead, [
                'lead_reference' => $lead->reference,
                'status' => 'accepted',
            ]);

            return $lead->fresh();
        });
        $delivery = app(PlatformInstitutionActivationService::class)->issue($lead, 'accepted', $user);

        return $this->backToLead($lead, $delivery['delivery_status'] === 'sent' ? 'Pengajuan diterima dan tautan aktivasi dikirim.' : 'Pengajuan diterima, tetapi email aktivasi belum terkirim.');
    }

    public function reject(Request $request, PlatformInstitutionLead $lead): RedirectResponse
    {
        $user = $this->guard($request->user());
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:2000']]);
        $lead = DB::connection($this->centralConnection())->transaction(function () use ($lead, $user, $data): PlatformInstitutionLead {
            $lead = PlatformInstitutionLead::query()->whereKey($lead->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(in_array($lead->status, ['new', 'processing'], true), 422, 'Pengajuan tidak dapat ditolak pada status ini.');
            $lead->forceFill([
                'status' => 'rejected',
                'rejection_reason' => trim($data['rejection_reason']),
                'rejected_at' => now(),
                'processed_by_user_id' => $user->getKey(),
                'processed_at' => $lead->processed_at ?? now(),
            ])->save();
            app(AuditLogger::class)->log('institution_lead.rejected', $user, $lead, [
                'lead_reference' => $lead->reference,
                'status' => 'rejected',
            ]);

            return $lead->fresh();
        });
        $deliveryStatus = 'sent';
        try {
            Mail::to($lead->email)->send(new PlatformInstitutionRejectionMail($lead->fresh() ?? $lead, (string) $lead->rejection_reason));
        } catch (Throwable $exception) {
            $deliveryStatus = 'failed';
            Log::warning('Pengiriman alasan penolakan lembaga gagal.', ['lead_reference' => $lead->reference, 'exception' => class_basename($exception)]);
        }
        app(AuditLogger::class)->log('institution_lead.rejection_email_delivery', $user, $lead, [
            'lead_reference' => $lead->reference,
            'delivery_status' => $deliveryStatus,
        ]);

        return $this->backToLead($lead, $deliveryStatus === 'sent' ? 'Pengajuan ditolak dan alasannya dikirim.' : 'Pengajuan ditolak, tetapi email gagal dikirim.');
    }

    public function resend(Request $request, PlatformInstitutionLead $lead): RedirectResponse
    {
        $user = $this->guard($request->user());
        $lead = DB::connection($this->centralConnection())->transaction(function () use ($lead, $user): PlatformInstitutionLead {
            $lead = PlatformInstitutionLead::query()->whereKey($lead->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lead->status === 'accepted' && $lead->tenant_id === null, 422, 'Tautan aktivasi tidak dapat dikirim ulang pada status ini.');
            app(AuditLogger::class)->log('institution_lead.activation_resend_requested', $user, $lead, [
                'lead_reference' => $lead->reference,
                'status' => $lead->status,
            ]);

            return $lead;
        });
        $delivery = app(PlatformInstitutionActivationService::class)->issue($lead, 'manual_resend', $user);
        app(AuditLogger::class)->log('institution_lead.activation_resent', $user, $lead, [
            'lead_reference' => $lead->reference,
            'activation_delivery_status' => $delivery['delivery_status'],
            'activation_expires_at' => $delivery['expires_at']->toIso8601String(),
        ]);

        return $this->backToLead($lead, $delivery['delivery_status'] === 'sent' ? 'Tautan aktivasi dikirim ulang.' : 'Email aktivasi gagal dikirim ulang.');
    }

    private function guard(?object $user): User
    {
        abort_unless($user instanceof User && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    /** @return array<string, mixed> */
    private function mapLead(PlatformInstitutionLead $lead, bool $detail = false): array
    {
        $data = [
            'id' => $lead->getKey(),
            'reference' => $lead->reference,
            'organization' => $lead->organization,
            'institution_type' => $lead->institution_type,
            'contact_name' => $lead->contact_name,
            'email' => $lead->email,
            'whatsapp' => $lead->whatsapp,
            'location' => $lead->location,
            'need' => $lead->need,
            'status' => $lead->status,
            'status_label' => self::statusLabel($lead->status),
            'is_resubmission' => $lead->status === 'new' && $lead->previous_lead_id !== null,
            'processed_by' => $lead->processor?->name,
            'created_at' => $lead->created_at?->toIso8601String(),
            'processed_at' => $lead->processed_at?->toIso8601String(),
            'accepted_at' => $lead->accepted_at?->toIso8601String(),
            'rejected_at' => $lead->rejected_at?->toIso8601String(),
            'rejection_reason' => $lead->rejection_reason,
            'detail_url' => url('/platform/lead-detail?id='.$lead->getKey()),
        ];

        if ($detail) {
            $data['consent'] = (bool) $lead->consent;
            $data['source'] = $lead->source;
            $data['tenant_id'] = $lead->tenant_id;
            $data['previous_lead'] = $lead->previousLead ? ['reference' => $lead->previousLead->reference, 'status' => self::statusLabel($lead->previousLead->status)] : null;
            $data['activation'] = $lead->activationTokens->sortByDesc('created_at')->first() ? [
                'sent_at' => $lead->activation_sent_at?->toIso8601String(),
                'activated_at' => $lead->activation_activated_at?->toIso8601String(),
                'latest_expires_at' => $lead->activationTokens->sortByDesc('created_at')->first()->expires_at?->toIso8601String(),
            ] : null;
        }

        return $data;
    }

    private function backToLead(PlatformInstitutionLead $lead, string $message): RedirectResponse
    {
        return redirect()->to(url('/platform/platform-institution-leads/'.$lead->getKey()))->with('success', $message);
    }

    private function centralConnection(): string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }

    private static function statusLabel(?string $status): string
    {
        return match ($status) {
            'new' => 'Baru', 'processing' => 'Diproses', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', default => 'Belum ada data',
        };
    }
}
