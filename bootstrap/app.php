<?php

use App\Http\Middleware\AuthenticateTenantApiKey;
use App\Http\Middleware\CheckModuleActive;
use App\Http\Middleware\EnsureUserIsJemaah;
use App\Http\Middleware\EnsureUserIsWali;
use App\Http\Middleware\EnsureCentralPlatformHost;
use App\Http\Middleware\EnsureCentralPlatformOperatorSession;
use App\Http\Middleware\EnsurePlatformArticlePublicationStepUp;
use App\Http\Middleware\EnsurePlatformRecoveryAccess;
use App\Http\Middleware\EnsurePlatformStepUp;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InitializeTenancyForApiRequests;
use App\Http\Middleware\InitializeTenancyForWebRequests;
use App\Http\Middleware\NoindexDemoTenant;
use App\Http\Middleware\RedirectDomainKanonis;
use App\Http\Middleware\RecordPlatformTraffic;
use App\Http\Middleware\ProtectPlatformOldInput;
use App\Http\Middleware\RedirectDomainFallback;
use App\Http\Middleware\SecurityHeaders;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/tenant.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Caddy (reverse proxy) mengirim X-Forwarded-Proto=https dari luar,
        // tapi FrankenPHP di dalam container menerima koneksi plain HTTP dari
        // Caddy — TANPA ini, Laravel tak percaya header itu & asset()/url()
        // generate http:// (bukan https://), diblokir browser sebagai
        // mixed-content → semua halaman Inertia/@vite blank. Proxy sesungguhnya
        // hanya bisa dijangkau via jaringan Docker internal (bukan IP publik
        // sembarang), jadi trust '*' aman di sini.
        $middleware->trustProxies(
            at: '*',
            headers: SymfonyRequest::HEADER_X_FORWARDED_FOR
                | SymfonyRequest::HEADER_X_FORWARDED_HOST
                | SymfonyRequest::HEADER_X_FORWARDED_PORT
                | SymfonyRequest::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->web(
            prepend: [
                // Panel pusat harus ditolak sebelum middleware tenancy mencoba
                // mencari database tenant dari host yang salah. Guard yang sama
                // tetap dipasang di AdminPanelProvider sebagai defense-in-depth.
                EnsureCentralPlatformHost::class,
                // Fallback hanya aktif dari ledger scheduler setelah domain
                // custom gagal 24 jam dan subdomain telah terbukti sehat.
                RedirectDomainFallback::class,
                // Kanonisasi domain tenant (opt-in) SEBELUM tenancy init —
                // 301 GET/HEAD ke domain kanonis bila diset (hapus dualitas panel).
                RedirectDomainKanonis::class,
                // Tenancy init untuk request grup web (Livewire dll) di domain tenant
                InitializeTenancyForWebRequests::class,
            ],
            append: [
                // Terapkan batas waktu dan pencabutan sesi operator pusat pada
                // panel Filament, halaman Inertia, dan request Livewire terkait.
                EnsureCentralPlatformOperatorSession::class,
                HandleInertiaRequests::class,
                NoindexDemoTenant::class,
                // Header keamanan global aman (nosniff/HSTS/Referrer-Policy).
                SecurityHeaders::class,
                RecordPlatformTraffic::class,
                ProtectPlatformOldInput::class,
            ],
        );
        $middleware->api(append: [
            InitializeTenancyForApiRequests::class,
            SecurityHeaders::class,
            RecordPlatformTraffic::class,
        ]);
        // Tenant API harus memilih database dari host sebelum auth:sanctum
        // berjalan. Laravel memprioritaskan middleware autentikasi di luar
        // urutan deklarasi route; masukkan resolver ini tepat sebelumnya.
        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            InitializeTenancyForApiRequests::class,
        );
        $middleware->alias([
            'module' => CheckModuleActive::class,
            'wali' => EnsureUserIsWali::class,
            'jemaah' => EnsureUserIsJemaah::class,
            'api.key' => AuthenticateTenantApiKey::class,
            'platform.step-up' => EnsurePlatformStepUp::class,
            'platform.recovery-access' => EnsurePlatformRecoveryAccess::class,
            'platform.article-publication-step-up' => EnsurePlatformArticlePublicationStepUp::class,
        ]);

        // API publik (lintas-origin dari website tenant) — stateless, dilindungi CORS.
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // Host non-tenant & non-central (IP mentah, subdomain scanner/bot seperti
        // ww25.*, store.*) tidak perlu menghasilkan HTTP 500 yang ter-log sebagai
        // ERROR. Jangan laporkan, dan render 404 ringan & netral.
        // (www.* sudah ditangani via redirect 301 di InitializeTenancyForWebRequests.)
        $exceptions->dontReport(
            TenantCouldNotBeIdentifiedOnDomainException::class,
        );
        $exceptions->render(function (
            TenantCouldNotBeIdentifiedOnDomainException $e,
            Request $request,
        ) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Not Found.'], 404);
            }

            return response(
                '<!doctype html><meta charset="utf-8">'
                .'<meta name="viewport" content="width=device-width,initial-scale=1">'
                .'<title>404 — Tidak Ditemukan</title>'
                .'<div style="font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;'
                .'max-width:32rem;margin:18vh auto;padding:0 1.5rem;text-align:center;color:#374151">'
                .'<h1 style="font-size:3.5rem;margin:0;color:#14532d">404</h1>'
                .'<p style="font-size:1.05rem">Halaman atau alamat ini tidak ditemukan.</p>'
                .'<p><a href="https://pesantren.online" style="color:#c2410c;text-decoration:none">'
                .'Kembali ke pesantren.online &rarr;</a></p></div>',
                404
            );
        });

        // 403 ANGGUN di panel tenant: bila staf login menjangkau halaman di luar
        // kewenangannya (mis. ketik URL /admin/.../edit langsung, bookmark/riwayat
        // basi, atau tautan dalam dari peran lain), JANGAN tampilkan "403 Forbidden"
        // telanjang yang membingungkan. Alihkan kembali ke Dasbor + notifikasi ramah.
        // Backend tetap MENOLAK (keamanan utuh) — hanya UX-nya yang dibuat lembut.
        // 403 di luar panel / tamu / JSON / halaman home (cegah loop) → render
        // halaman branded resources/views/errors/403.blade.php (fallback).
        $exceptions->render(function (
            HttpExceptionInterface $e,
            Request $request,
        ) {
            if ($e->getStatusCode() !== 403) {
                return null;
            }
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }
            if (auth()->check() && $request->is('admin/*') && ! $request->is('admin')) {
                // Handler exception TAK BOLEH ikut melempar. Bila apa pun di jalur
                // redirect gagal → fallback ke halaman 403 branded (return null →
                // Laravel render resources/views/errors/403.blade.php).
                try {
                    Notification::make()
                        ->title('Akses ditolak')
                        ->body('Halaman tersebut di luar kewenangan akun Anda. Anda dialihkan kembali ke Dasbor.')
                        ->danger()
                        ->persistent()
                        ->send();

                    // PENTING: pakai RedirectResponse Laravel EKSPLISIT — JANGAN helper
                    // redirect(). Mount halaman Filament berjalan dalam konteks Livewire
                    // yang me-rebind 'redirect' ke Livewire\...\Redirector (tanpa ->headers);
                    // saat response melewati middleware CSRF (PreventRequestForgery) →
                    // "Undefined property ...Redirector::$headers" → 500. RedirectResponse
                    // murni Symfony punya ->headers, jadi aman di Livewire & non-Livewire.
                    return new RedirectResponse(url('admin'), 302);
                } catch (Throwable) {
                    return null;
                }
            }

            return null;
        });
    })->create();
