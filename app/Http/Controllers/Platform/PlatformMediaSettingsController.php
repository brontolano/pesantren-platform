<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CentralMediaQuotaService;
use App\Support\PlatformNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class PlatformMediaSettingsController extends Controller
{
    public function edit(Request $request, CentralMediaQuotaService $quota): Response
    {
        $user = $this->guard($request);
        $page=base_path('frontend/central/out/platform/media-settings/index.html'); if(is_file($page)){ $html=str_replace('</head>','<meta name="csrf-token" content="'.e(csrf_token()).'"></head>',file_get_contents($page)); return response($html)->header('Cache-Control','private, no-store'); }
        abort(404, 'Next media settings export is missing.');
        $usage = $this->measureUsage($quota);
        $quotaGb = $quota->quotaGb();
        $quotaBytes = $quotaGb * 1073741824;

        return Inertia::render('Platform/MediaSettings', [
            'operator' => PlatformNavigation::operator($user),
            'navigation' => PlatformNavigation::items('blog'),
            'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl(),
            'setting' => [
                'quota_gb' => $quotaGb,
                'quota_label' => $quotaGb.' GB',
                'used_bytes' => $usage['bytes'],
                'used_label' => $usage['label'],
                'remaining_bytes' => $usage['bytes'] === null ? null : max(0, $quotaBytes - $usage['bytes']),
                'remaining_label' => $usage['bytes'] === null ? 'Belum ada data' : $this->humanBytes(max(0, $quotaBytes - $usage['bytes'])),
                'usage_percent' => $usage['bytes'] === null || $quotaBytes <= 0 ? null : min(100, round($usage['bytes'] / $quotaBytes * 100, 1)),
                'measurement_status' => $usage['status'],
                'measurement_message' => $usage['message'],
                'max_file_mb' => (int) config('central_media.max_file_mb', 50),
                'orphan_retention_days' => (int) config('central_media.orphan_retention_days', 30),
            ],
            'actions' => [
                'update' => route('platform.media-settings.update'),
                'media' => route('filament.admin.resources.central-media-files.index'),
            ],
        ]);
    }

    public function data(Request $request, CentralMediaQuotaService $quota): JsonResponse
    {
        $this->guard($request); $usage=$this->measureUsage($quota); $gb=$quota->quotaGb(); $bytes=$gb*1073741824;
        return response()->json(['ok'=>true,'data'=>['quota_gb'=>$gb,'used_label'=>$usage['label'],'remaining_label'=>$usage['bytes']===null?'Belum ada data':$this->humanBytes(max(0,$bytes-$usage['bytes'])),'usage_percent'=>$usage['bytes']===null?null:min(100,round($usage['bytes']/$bytes*100,1)),'max_file_mb'=>(int)config('central_media.max_file_mb',50),'orphan_retention_days'=>(int)config('central_media.orphan_retention_days',30)]])->header('Cache-Control','private,no-store');
    }

    public function update(Request $request, CentralMediaQuotaService $quota): RedirectResponse
    {
        $user = $this->guard($request);
        $data = $request->validate([
            'quota_gb' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        try {
            $central = (string) config('tenancy.database.central_connection', config('database.default'));
            DB::connection($central)->transaction(function () use ($quota, $data, $user): void {
                $setting = $quota->setQuotaGb((int) $data['quota_gb'], (int) $user->getKey());
                app(AuditLogger::class)->log('platform.media.quota_updated', $user, $setting, [
                    'quota_gb' => (int) $setting->quota_gb,
                ]);
            });
        } catch (Throwable $exception) {
            Log::error('Platform media quota update failed.', [
                'user_id' => $user->getKey(),
                'exception' => $exception::class,
            ]);

            return back()->withErrors(['quota_gb' => 'Kuota belum dapat disimpan. Periksa koneksi database pusat.']);
        }

        return to_route('filament.admin.pages.platform-media-storage-settings')
            ->with('success', 'Kuota Pustaka Media Pusat diperbarui.');
    }

    /** @return array{bytes:int|null,label:string,status:string,message:?string} */
    private function measureUsage(CentralMediaQuotaService $quota): array
    {
        try {
            $bytes = $quota->usedBytes();

            return [
                'bytes' => $bytes,
                'label' => $this->humanBytes($bytes),
                'status' => 'ready',
                'message' => null,
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'bytes' => null,
                'label' => 'Belum ada data',
                'status' => 'failed',
                'message' => 'Pemakaian storage belum dapat diverifikasi. Upload baru tetap mengikuti pemeriksaan server.',
            ];
        }
    }

    private function guard(Request $request): User
    {
        $user = $request->user();
        abort_unless($user?->tenant_id === null && $user->isPlatformSuperAdmin(), 403);

        return $user;
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        return round($bytes / 1024, 1).' KB';
    }
}
