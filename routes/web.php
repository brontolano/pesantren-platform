<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CmsPublicApiController;
use App\Http\Controllers\Api\IbadahApiController;
use App\Http\Controllers\Api\KomentarApiController;
use App\Http\Controllers\Api\PpdbPublicApiController;
use App\Http\Controllers\Api\PublicDirectoryApiController;
use App\Http\Controllers\Api\TenantApiController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\Auth\PlatformLoginController;
use App\Http\Controllers\CentralBlogController;
use App\Http\Controllers\CentralBlogMediaController;
use App\Http\Controllers\DonasiPublikController;
use App\Http\Controllers\HapusAkunController;
use App\Http\Controllers\LauncherController;
use App\Http\Controllers\PanelMasukController;
use App\Http\Controllers\Platform\PlatformAccessController;
use App\Http\Controllers\Platform\PlatformAiController;
use App\Http\Controllers\Platform\PlatformAiProviderConfigController;
use App\Http\Controllers\Platform\PlatformAuditController;
use App\Http\Controllers\Platform\PlatformBlogController;
use App\Http\Controllers\Platform\PlatformChatController;
use App\Http\Controllers\Platform\PlatformChatResponseStatisticsController;
use App\Http\Controllers\Platform\PlatformDashboardController;
use App\Http\Controllers\Platform\PlatformDomainWebsiteController;
use App\Http\Controllers\Platform\PlatformIncidentController;
use App\Http\Controllers\Platform\PlatformKnowledgeController;
use App\Http\Controllers\Platform\PlatformLeadController;
use App\Http\Controllers\Platform\PlatformMediaController;
use App\Http\Controllers\Platform\PlatformMediaSettingsController;
use App\Http\Controllers\Platform\PlatformMediaUploadAttemptController;
use App\Http\Controllers\Platform\PlatformMenuSettingsController;
use App\Http\Controllers\Platform\PlatformModuleCatalogController;
use App\Http\Controllers\Platform\PlatformNotificationController;
use App\Http\Controllers\Platform\PlatformOperatorSessionController;
use App\Http\Controllers\Platform\PlatformSearchController;
use App\Http\Controllers\Platform\PlatformServerController;
use App\Http\Controllers\Platform\PlatformStepUpController;
use App\Http\Controllers\Platform\PlatformSupportAccessController;
use App\Http\Controllers\Platform\PlatformSupportController;
use App\Http\Controllers\Platform\PlatformTenantController;
use App\Http\Controllers\Platform\PlatformTenantInstallationController;
use App\Http\Controllers\Platform\PlatformTenantModuleActivationController;
use App\Http\Controllers\Platform\PlatformVisitController;
use App\Http\Controllers\PlatformSupportAttachmentController;
use App\Http\Controllers\PublicPlatformController;
use App\Http\Controllers\TenantWebsiteController;
use App\Models\CentralArticle;
use App\Support\CentralChatPublicAccess;
use App\Support\DemoHost;
use App\Support\KebijakanPrivasiSistem;
use App\Support\PublicModulePaths;
use App\Support\TenantBranding;
use App\Support\TenantLoginDomain;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\CMS\Http\Controllers\AppShellController;
use Modules\CMS\Http\Controllers\EmbedWidgetController;
use Modules\CMS\Http\Controllers\SitemapController;
use Modules\CMS\Http\Controllers\TenantLandingPageController;
use Modules\PPDB\Http\Controllers\PpdbFileController;
use Modules\PPDB\Http\Middleware\FrameAncestorsPpdb;
use Stancl\Tenancy\Database\Models\Domain;

// Endpoint kompatibilitas lama untuk pemeriksaan domain TLS. Edge proxy produksi
// sekarang Traefik; endpoint ini dipertahankan agar integrasi lama tidak patah,
// tetapi bukan jalur penerbitan sertifikat baru.
Route::get('/caddy/ssl-check', function () {
    $domain = request()->query('domain');
    if (! $domain) {
        abort(400);
    }
    if (in_array($domain, config('tenancy.central_domains', []), true)) {
        return response('ok');
    }
    abort_unless(Domain::where('domain', $domain)->exists(), 403);

    return response('ok');
})->name('caddy.ssl-check');

if (app()->environment('local')) {
    Route::get('/dev/design-system-nur', fn () => view('design-system-nur-demo'));
}

// Root: central landing (pesantren.online) atau PINTU SISTEM tenant (domain sistem).
// Domain sistem tenant (mis. pesantren.asy-syifaa.com) = satu pintu terkunci login:
// guest → login bermerek dirender langsung di '/'; setelah login → diarahkan per
// peran (LauncherController + App\Support\AppLauncher). Website publik = domain
// terpisah (type='website').
Route::get('/preview-website/{tenantKey}', [TenantLandingPageController::class, 'preview'])
    ->middleware(['signed:relative', 'cache.headers:no_store;private', 'auth'])
    ->name('tenant.website.preview');

Route::get('/', function () {
    if (in_array(request()->getHost(), config('tenancy.central_domains', []), true)) {
        try {
            $landingArticles = CentralArticle::query()->published()->latest('published_at')->limit(3)->get();
        } catch (QueryException) {
            $landingArticles = collect();
        }

        $page = base_path('frontend/central/out/index.html');
        if (is_file($page)) {
            // Compose the public export with published articles and the existing, access-checked chat.
            $html = strtr(file_get_contents($page), [
                '</head>' => view('partials.central-head')->render().'</head>',
                '<div id="central-news"></div>' => '<div id="central-news">'.view('partials.central-news', compact('landingArticles'))->render().'</div>',
                '<div id="central-assistant"></div>' => '<div id="central-assistant">'.view('partials.central-chat')->render().'</div>',
            ]);

            return response($html)->header('Cache-Control', 'private, no-store');
        }

        return view('landing-template', compact('landingArticles'));
    }

    $domainType = Domain::query()
        ->where('domain', request()->getHost())
        ->value('type');

    if ($domainType === 'sistem') {
        TenantLoginDomain::resolve(request());

        return app()->call([app(LauncherController::class), '__invoke']);
    }

    return app()->call([app(TenantLandingPageController::class), '__invoke']);
})->name('home');

// Panel pusat memakai UI internal Pesantren Platform. Route resource lama tetap
// dilayani Filament selama migrasi per modul; root dashboard sudah dipisahkan
// agar shell pusat tidak lagi bergantung pada layout Filament.
// Shell pusat menyamakan invalidasi sesi setelah perubahan kata sandi dengan Filament.
Route::get('/platform/login', [PlatformLoginController::class, 'show'])->name('platform.login');
Route::post('/platform/login', [PlatformLoginController::class, 'authenticate'])
    ->middleware('throttle:10,1')
    ->name('platform.login.attempt');
Route::middleware('auth.session')->group(function (): void {
    Route::get('/platform', PlatformDashboardController::class)
        ->middleware('auth')
        // Nama ini dipertahankan sebagai jembatan untuk resource Filament yang
        // masih memanggil PlatformDashboard::getUrl() saat navigasi dibangun.
        ->name('filament.admin.pages.platform-dashboard');
    Route::get('/platform/api/dashboard', [PlatformDashboardController::class, 'data'])
        ->middleware(['auth', 'throttle:30,1'])
        ->name('platform.api.dashboard');
    Route::post('/platform/search', PlatformSearchController::class)
        ->middleware(['auth', 'throttle:30,1'])
        ->name('platform.search');
    Route::post('/platform/security/step-up/verify', [PlatformStepUpController::class, 'verify'])
        ->middleware('auth')
        ->name('platform.security.step-up.verify');
    // Registry Mitra dan form create/edit memakai shell Tema 1. Data, status, dan
    // audit tetap melalui model pusat serta gerbang superadmin; helper/resource
    // Filament lama hanya dipertahankan sebagai bridge kompatibilitas domain.
    Route::get('/platform/tenants', [PlatformTenantController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.resources.tenants.index');
    Route::get('/platform/tenant-editor', [PlatformTenantController::class, 'editorPage'])->middleware('auth')->name('platform.tenant.editor');
    Route::get('/platform/api/tenant-editor/{tenant?}', [PlatformTenantController::class, 'editorData'])->middleware('auth')->where('tenant', '[A-Za-z0-9_-]+')->name('platform.tenant.editor.data');
    Route::get('/platform/tenants/create', [PlatformTenantController::class, 'create'])
        ->middleware('auth')
        ->name('filament.admin.resources.tenants.create');
    Route::post('/platform/tenants', [PlatformTenantController::class, 'store'])
        ->middleware(['auth', 'platform.recovery-access'])
        ->name('platform.tenants.store');
    Route::get('/platform/tenants/{tenant}/edit', [PlatformTenantController::class, 'edit'])
        ->middleware('auth')
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('filament.admin.resources.tenants.edit');
    Route::patch('/platform/tenants/{tenant}', [PlatformTenantController::class, 'update'])
        ->middleware(['auth', 'platform.recovery-access'])
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('platform.tenants.update');

    // Wizard instalasi tenant Theme 1. Provisioning tetap memakai mesin tenant
    // yang sama, tetapi surface user-facing tidak lagi berasal dari Filament.
    Route::get('/platform/instalasi-tenant', [PlatformTenantInstallationController::class, 'create'])
        ->middleware('auth')
        ->name('platform.tenant-installation.create');
    Route::get('/platform/api/tenant-installation', [PlatformTenantInstallationController::class, 'data'])->middleware('auth')->name('platform.tenant-installation.data');
    Route::post('/platform/instalasi-tenant', [PlatformTenantInstallationController::class, 'store'])
        ->middleware(['auth', 'platform.recovery-access'])
        ->name('platform.tenant-installation.store');
    Route::post('/platform/instalasi-tenant/draft', [PlatformTenantInstallationController::class, 'saveDraft'])
        ->middleware('auth')
        ->name('platform.tenant-installation.draft');
    Route::delete('/platform/instalasi-tenant/draft', [PlatformTenantInstallationController::class, 'destroyDraft'])
        ->middleware('auth')
        ->name('platform.tenant-installation.draft.destroy');

    // Pengguna dan peran pusat memakai surface Theme 1. Izin tetap diperiksa
    // controller-side agar role Blog dapat diatur Admin platform tanpa membuka
    // data pengguna tenant atau mengandalkan penyembunyian menu.
    Route::get('/platform/users', [PlatformAccessController::class, 'users'])
        ->middleware('auth')->name('platform.users.index');
    Route::get('/platform/access-editor', [PlatformAccessController::class, 'editorPage'])->middleware('auth')->name('platform.access.editor');
    Route::get('/platform/api/access-editor', [PlatformAccessController::class, 'editorData'])->middleware('auth')->name('platform.access.editor.data');
    Route::get('/platform/api/users', [PlatformAccessController::class, 'usersData'])->middleware('auth')->name('platform.users.data');
    Route::get('/platform/pengaturan-menu', [PlatformMenuSettingsController::class, 'index'])
        ->middleware('auth')->name('platform.menu-settings');
    Route::get('/platform/api/menu-settings', [PlatformMenuSettingsController::class, 'data'])->middleware('auth')->name('platform.menu-settings.data');
    Route::get('/platform/users/create', [PlatformAccessController::class, 'createUser'])
        ->middleware('auth')->name('platform.users.create');
    Route::post('/platform/users', [PlatformAccessController::class, 'storeUser'])
        ->middleware(['auth', 'platform.step-up'])->name('platform.users.store');
    Route::get('/platform/users/{user}/edit', [PlatformAccessController::class, 'editUser'])
        ->middleware('auth')->whereNumber('user')->name('platform.users.edit');
    Route::patch('/platform/users/{user}', [PlatformAccessController::class, 'updateUser'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('user')->name('platform.users.update');
    Route::delete('/platform/users/{user}', [PlatformAccessController::class, 'destroyUser'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('user')->name('platform.users.destroy');

    Route::get('/platform/roles', [PlatformAccessController::class, 'roles'])
        ->middleware('auth')->name('platform.roles.index');
    Route::get('/platform/api/roles', [PlatformAccessController::class, 'rolesData'])->middleware('auth')->name('platform.roles.data');
    Route::get('/platform/roles/create', [PlatformAccessController::class, 'createRole'])
        ->middleware('auth')->name('platform.roles.create');
    Route::post('/platform/roles', [PlatformAccessController::class, 'storeRole'])
        ->middleware(['auth', 'platform.step-up'])->name('platform.roles.store');
    Route::get('/platform/roles/{role}/edit', [PlatformAccessController::class, 'editRole'])
        ->middleware('auth')->whereNumber('role')->name('platform.roles.edit');
    Route::patch('/platform/roles/{role}', [PlatformAccessController::class, 'updateRole'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('role')->name('platform.roles.update');
    Route::delete('/platform/roles/{role}', [PlatformAccessController::class, 'destroyRole'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('role')->name('platform.roles.destroy');

    Route::get('/platform/tenants/{tenant}', [PlatformTenantController::class, 'show'])
        ->middleware('auth')
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('filament.admin.resources.tenants.view');
    Route::get('/platform/api/tenants/{tenant}', [PlatformTenantController::class, 'detailData'])->middleware('auth')->where('tenant', '[A-Za-z0-9_-]+')->name('platform.tenants.detail.data');
    Route::post('/platform/tenants/{tenant}/domains/{domain}/verify', [PlatformTenantController::class, 'verifyDomain'])
        ->middleware(['auth', 'platform.step-up'])
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->whereNumber('domain')
        ->name('platform.tenants.domains.verify');
    Route::post('/platform/tenants/{tenant}/status', [PlatformTenantController::class, 'updateStatus'])
        ->middleware(['auth', 'platform.step-up'])
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('platform.tenants.status');
    Route::post('/platform/tenants/{tenant}/support-access', [PlatformSupportAccessController::class, 'start'])
        ->middleware(['auth', 'platform.step-up', 'throttle:10,1'])
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('platform.support-access.start');
    Route::get('/platform/support-access/{grant}', [PlatformSupportAccessController::class, 'show'])
        ->middleware('auth')
        ->whereNumber('grant')
        ->name('platform.support-access.show');
    Route::get('/platform/api/support-access', [PlatformSupportAccessController::class, 'data'])->middleware('auth')->name('platform.support-access.data');
    Route::get('/platform/support-access-view', [PlatformSupportAccessController::class, 'view'])->middleware('auth')->name('platform.support-access.view');
    Route::post('/platform/support-access/{grant}/end', [PlatformSupportAccessController::class, 'end'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('grant')
        ->name('platform.support-access.end');
    Route::get('/platform/security/sessions', [PlatformOperatorSessionController::class, 'index'])
        ->middleware('auth')
        ->name('platform.security.sessions');
    Route::get('/platform/api/security/sessions', [PlatformOperatorSessionController::class, 'data'])->middleware('auth')->name('platform.security.sessions.data');
    Route::post('/platform/security/sessions/revoke-others', [PlatformOperatorSessionController::class, 'revokeOthers'])
        ->middleware(['auth', 'platform.step-up'])
        ->name('platform.security.sessions.revoke-others');
    Route::post('/platform/security/sessions/{session}/revoke', [PlatformOperatorSessionController::class, 'revoke'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('session')
        ->name('platform.security.sessions.revoke');

    // Aktivasi modul tenant memakai workspace Theme 1. Class Filament lama tetap
    // tersedia sebagai bridge test/katalog, tetapi route operator pusat dirender
    // oleh controller + Vue custom.
    Route::get('/platform/katalog-modul', [PlatformModuleCatalogController::class, 'index'])
        ->middleware('auth')
        ->name('platform.module-catalog');
    Route::get('/platform/api/module-catalog', [PlatformModuleCatalogController::class, 'data'])
        ->middleware('auth')
        ->name('platform.module-catalog.data');
    Route::patch('/platform/katalog-modul/{module}', [PlatformModuleCatalogController::class, 'update'])
        ->middleware(['auth', 'platform.recovery-access'])
        ->whereNumber('module')
        ->name('platform.module-catalog.update');
    Route::get('/platform/aktivasi-modul-tenant', [PlatformTenantModuleActivationController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.pages.aktivasi-modul-tenant');
    Route::get('/platform/api/module-activation', [PlatformTenantModuleActivationController::class, 'data'])->middleware('auth')->name('platform.module-activation.data');
    Route::get('/platform/tenants/{tenant}/modules', [PlatformTenantModuleActivationController::class, 'show'])
        ->middleware('auth')
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('platform.tenants.modules');
    Route::patch('/platform/tenants/{tenant}/modules', [PlatformTenantModuleActivationController::class, 'update'])
        ->middleware(['auth', 'platform.recovery-access'])
        ->where('tenant', '[A-Za-z0-9_-]+')
        ->name('platform.tenants.modules.update');

    Route::get('/platform/platform-institution-leads', [PlatformLeadController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.resources.platform-institution-leads.index');
    Route::get('/platform/api/leads', [PlatformLeadController::class, 'data'])
        ->middleware('auth')
        ->name('platform.leads.data');
    Route::get('/platform/platform-institution-leads/{lead}', [PlatformLeadController::class, 'show'])
        ->middleware('auth')
        ->whereNumber('lead')
        ->name('platform.leads.show');
    Route::get('/platform/api/leads/{lead}', [PlatformLeadController::class, 'detailData'])
        ->middleware('auth')->whereNumber('lead')->name('platform.leads.data.detail');
    Route::post('/platform/platform-institution-leads/{lead}/process', [PlatformLeadController::class, 'process'])
        ->middleware('auth')
        ->whereNumber('lead')
        ->name('platform.leads.process');
    Route::post('/platform/platform-institution-leads/{lead}/accept', [PlatformLeadController::class, 'accept'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('lead')
        ->name('platform.leads.accept');
    Route::post('/platform/platform-institution-leads/{lead}/reject', [PlatformLeadController::class, 'reject'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('lead')
        ->name('platform.leads.reject');
    Route::post('/platform/platform-institution-leads/{lead}/resend', [PlatformLeadController::class, 'resend'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('lead')
        ->name('platform.leads.resend');

    // Pusat Notifikasi memakai shell Tema 1 untuk daftar, editor, dan aksi lifecycle.
    Route::get('/platform/platform-broadcasts', [PlatformNotificationController::class, 'broadcasts'])
        ->middleware('auth')
        ->name('filament.admin.resources.platform-broadcasts.index');
    Route::get('/platform/notification-editor', [PlatformNotificationController::class, 'editorPage'])->middleware('auth')->name('platform.notifications.editor');
    Route::get('/platform/api/notification-editor', [PlatformNotificationController::class, 'editorData'])->middleware('auth')->name('platform.notifications.editor.data');
    Route::get('/platform/api/notifications', [PlatformNotificationController::class, 'data'])->middleware('auth')->name('platform.notifications.data');
    Route::get('/platform/platform-broadcasts/create', [PlatformNotificationController::class, 'createBroadcast'])
        ->middleware('auth')->name('filament.admin.resources.platform-broadcasts.create');
    Route::post('/platform/platform-broadcasts', [PlatformNotificationController::class, 'storeBroadcast'])
        ->middleware(['auth', 'platform.step-up'])->name('platform.notifications.broadcasts.store');
    Route::get('/platform/platform-broadcasts/{broadcast}/edit', [PlatformNotificationController::class, 'editBroadcast'])
        ->middleware('auth')->whereNumber('broadcast')->name('filament.admin.resources.platform-broadcasts.edit');
    Route::patch('/platform/platform-broadcasts/{broadcast}', [PlatformNotificationController::class, 'updateBroadcast'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('broadcast')->name('platform.notifications.broadcasts.update');
    Route::post('/platform/platform-broadcasts/{broadcast}/publish', [PlatformNotificationController::class, 'publish'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('broadcast')
        ->name('platform.notifications.broadcasts.publish');
    Route::post('/platform/platform-broadcasts/{broadcast}/retry', [PlatformNotificationController::class, 'retry'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('broadcast')
        ->name('platform.notifications.broadcasts.retry');
    Route::post('/platform/platform-broadcasts/{broadcast}/withdraw', [PlatformNotificationController::class, 'withdraw'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('broadcast')
        ->name('platform.notifications.broadcasts.withdraw');
    Route::get('/platform/platform-maintenance-windows', [PlatformNotificationController::class, 'maintenance'])
        ->middleware('auth')
        ->name('filament.admin.resources.platform-maintenance-windows.index');
    Route::get('/platform/platform-maintenance-windows/create', [PlatformNotificationController::class, 'createMaintenance'])
        ->middleware('auth')->name('filament.admin.resources.platform-maintenance-windows.create');
    Route::post('/platform/platform-maintenance-windows', [PlatformNotificationController::class, 'storeMaintenance'])
        ->middleware(['auth', 'platform.step-up'])->name('platform.notifications.maintenance.store');
    Route::get('/platform/platform-maintenance-windows/{window}/edit', [PlatformNotificationController::class, 'editMaintenance'])
        ->middleware('auth')->whereNumber('window')->name('filament.admin.resources.platform-maintenance-windows.edit');
    Route::patch('/platform/platform-maintenance-windows/{window}', [PlatformNotificationController::class, 'updateMaintenance'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('window')->name('platform.notifications.maintenance.update');
    Route::post('/platform/platform-maintenance-windows/{window}/schedule', [PlatformNotificationController::class, 'schedule'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('window')
        ->name('platform.notifications.maintenance.schedule');
    Route::post('/platform/platform-maintenance-windows/{window}/start', [PlatformNotificationController::class, 'start'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('window')
        ->name('platform.notifications.maintenance.start');
    Route::post('/platform/platform-maintenance-windows/{window}/recover', [PlatformNotificationController::class, 'recover'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('window')
        ->name('platform.notifications.maintenance.recover');
    Route::post('/platform/platform-maintenance-windows/{window}/cancel', [PlatformNotificationController::class, 'cancel'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('window')
        ->name('platform.notifications.maintenance.cancel');

    // Tiket Sistem memakai workspace dua panel Theme 1. Reply, status, kategori,
    // prioritas, dan assignment tetap divalidasi di server; halaman Filament lama
    // dipertahankan sebagai bridge sampai seluruh alur attachment dipindahkan.
    Route::get('/platform/support-desk', [PlatformSupportController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.pages.support-desk');
    Route::get('/platform/api/support-desk', [PlatformSupportController::class, 'data'])->middleware('auth')->name('platform.support-desk.data');
    Route::post('/platform/support-desk/{ticket}/update', [PlatformSupportController::class, 'update'])
        ->middleware('auth')
        ->whereNumber('ticket')
        ->name('platform.support.update');
    Route::post('/platform/support-desk/{ticket}/reply', [PlatformSupportController::class, 'reply'])
        ->middleware('auth')
        ->whereNumber('ticket')
        ->name('platform.support.reply');
    Route::post('/platform/support-desk/{ticket}/content-access', [PlatformSupportController::class, 'startContentAccess'])
        ->middleware(['auth', 'platform.step-up', 'throttle:10,1'])
        ->whereNumber('ticket')
        ->name('platform.support.content-access');

    // Pendampingan memakai kalender dan antrean Theme 1. Semua transisi tetap
    // melewati PlatformVisitService agar aturan satu kunjungan per hari, riwayat,
    // laporan, dan tiket tindak lanjut konsisten dengan surface tenant.
    Route::get('/platform/platform-visit-schedules', [PlatformVisitController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.resources.platform-visit-schedules.index');
    Route::get('/platform/api/visits', [PlatformVisitController::class, 'data'])->middleware('auth')->name('platform.visits.data');
    Route::post('/platform/platform-visit-schedules/{visit}/reschedule', [PlatformVisitController::class, 'reschedule'])
        ->middleware('auth')->whereNumber('visit')->name('platform.visits.reschedule');
    Route::post('/platform/platform-visit-schedules/{visit}/confirm', [PlatformVisitController::class, 'confirm'])
        ->middleware('auth')->whereNumber('visit')->name('platform.visits.confirm');
    Route::post('/platform/platform-visit-schedules/{visit}/report', [PlatformVisitController::class, 'report'])
        ->middleware('auth')->whereNumber('visit')->name('platform.visits.report');
    Route::post('/platform/platform-visit-schedules/{visit}/follow-up', [PlatformVisitController::class, 'followUp'])
        ->middleware('auth')->whereNumber('visit')->name('platform.visits.follow-up');
    Route::post('/platform/platform-visit-schedules/{visit}/cancel', [PlatformVisitController::class, 'cancel'])
        ->middleware('auth')->whereNumber('visit')->name('platform.visits.cancel');

    // Log Gangguan bersifat observasional. Status dan bukti hanya dibaca dari
    // ledger monitoring; perubahan lifecycle dilakukan oleh scheduler/service.
    Route::get('/platform/log-gangguan', [PlatformIncidentController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.pages.log-gangguan');
    Route::get('/platform/api/incidents', [PlatformIncidentController::class, 'data'])->middleware('auth')->name('platform.incidents.data');
    Route::get('/platform/audit', [PlatformAuditController::class, 'index'])
        ->middleware('auth')
        ->name('platform.audit.index');
    Route::get('/platform/api/audit', [PlatformAuditController::class, 'data'])->middleware('auth')->name('platform.audit.data');
    Route::get('/platform/audit/export', [PlatformAuditController::class, 'export'])
        ->middleware(['auth', 'platform.step-up', 'throttle:10,1'])
        ->name('platform.audit.export');
    Route::patch('/platform/log-gangguan/{incident}/announcement', [PlatformIncidentController::class, 'updateAnnouncement'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('incident')
        ->name('platform.incidents.announcement');
    Route::patch('/platform/log-gangguan/{incident}/maintenance-window', [PlatformIncidentController::class, 'updateMaintenanceWindow'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('incident')
        ->name('platform.incidents.maintenance-window');

    // Customer Service memakai workspace antrean dua panel Theme 1. Izin tetap
    // melewati CentralChatAccess dan seluruh perubahan percakapan melewati
    // CentralChatService agar aturan handoff, PII, dan ownership tidak berubah.
    Route::get('/platform/central-chat-conversations', [PlatformChatController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.resources.central-chat-conversations.index');
    Route::get('/platform/api/chat', [PlatformChatController::class, 'data'])->middleware('auth')->name('platform.chat.data');
    Route::post('/platform/central-chat-conversations/{conversation}/claim', [PlatformChatController::class, 'claim'])
        ->middleware('auth')->whereNumber('conversation')->name('platform.chat.claim');
    Route::post('/platform/central-chat-conversations/{conversation}/reply', [PlatformChatController::class, 'reply'])
        ->middleware('auth')->whereNumber('conversation')->name('platform.chat.reply');
    Route::post('/platform/central-chat-conversations/{conversation}/return-to-ai', [PlatformChatController::class, 'returnToAi'])
        ->middleware('auth')->whereNumber('conversation')->name('platform.chat.return-to-ai');
    Route::post('/platform/central-chat-conversations/{conversation}/mark-read', [PlatformChatController::class, 'markRead'])
        ->middleware('auth')->whereNumber('conversation')->name('platform.chat.mark-read');
    Route::post('/platform/central-chat-conversations/{conversation}/close', [PlatformChatController::class, 'close'])
        ->middleware('auth')->whereNumber('conversation')->name('platform.chat.close');
    Route::post('/platform/central-chat-conversations/{conversation}/reopen', [PlatformChatController::class, 'reopen'])
        ->middleware('auth')->whereNumber('conversation')->name('platform.chat.reopen');

    // Statistik respons Customer Service memakai workspace Theme 1; service laporan
    // dan format ekspor tetap dipakai agar definisi metrik tidak berubah.
    Route::get('/platform/statistik-respons-cs', [PlatformChatResponseStatisticsController::class, 'index'])
        ->middleware('auth')->name('filament.admin.pages.statistik-respons-cs');
    Route::get('/platform/api/chat-statistics', [PlatformChatResponseStatisticsController::class, 'data'])->middleware('auth')->name('platform.chat.statistics.data');
    Route::get('/platform/statistik-respons-cs/export.csv', [PlatformChatResponseStatisticsController::class, 'exportCsv'])
        ->middleware('auth')->name('platform.chat-statistics.csv');
    Route::get('/platform/statistik-respons-cs/export.pdf', [PlatformChatResponseStatisticsController::class, 'exportPdf'])
        ->middleware('auth')->name('platform.chat-statistics.pdf');

    // Provider AI Tenant memakai registry yang sama, tetapi list dan editor sudah
    // dipindahkan ke shell Theme 1. API key tidak pernah dikirim balik ke browser.
    Route::get('/platform/platform-ai-provider-configs', [PlatformAiProviderConfigController::class, 'index'])
        ->middleware('auth')->name('filament.admin.resources.platform-ai-provider-configs.index');
    Route::get('/platform/api/platform-ai-provider-configs', [PlatformAiProviderConfigController::class, 'data'])
        ->middleware('auth')->name('platform.ai-providers.data');
    Route::get('/platform/platform-ai-provider-configs-view', [PlatformAiProviderConfigController::class, 'view'])
        ->middleware('auth')->name('platform.ai-providers.view');
    Route::get('/platform/platform-ai-provider-config-editor', [PlatformAiProviderConfigController::class, 'editorPage'])
        ->middleware('auth')->name('platform.ai-providers.editor');
    Route::get('/platform/platform-ai-provider-configs/create', [PlatformAiProviderConfigController::class, 'create'])
        ->middleware('auth')->name('filament.admin.resources.platform-ai-provider-configs.create');
    Route::post('/platform/platform-ai-provider-configs', [PlatformAiProviderConfigController::class, 'store'])
        ->middleware(['auth', 'platform.step-up'])->name('platform.ai-providers.store');
    Route::get('/platform/platform-ai-provider-configs/{config}/edit', [PlatformAiProviderConfigController::class, 'edit'])
        ->middleware('auth')->whereNumber('config')->name('filament.admin.resources.platform-ai-provider-configs.edit');
    Route::patch('/platform/platform-ai-provider-configs/{config}', [PlatformAiProviderConfigController::class, 'update'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('config')->name('platform.ai-providers.update');
    Route::post('/platform/platform-ai-provider-configs/{config}/health', [PlatformAiProviderConfigController::class, 'health'])
        ->middleware(['auth', 'platform.step-up'])->whereNumber('config')->name('platform.ai-providers.health');

    // Kondisi server memakai shell Tema 1; service snapshot dan gerbang superadmin
    // tetap sama dengan adapter operasional lama.
    Route::get('/platform/server', PlatformServerController::class)
        ->middleware('auth')
        // Nama dipertahankan agar shortcut dan resource Filament yang belum
        // dimigrasikan tetap menghasilkan URL yang sama.
        ->name('filament.admin.pages.server');

    // Domain & Website memakai shell Tema 1; ledger scheduler dan otorisasi pusat
    // tetap dilayani oleh adapter yang sama selama migrasi dari Filament.
    Route::get('/platform/domain-website', PlatformDomainWebsiteController::class)
        ->middleware('auth')
        ->name('filament.admin.pages.domain-website');
    Route::get('/platform/api/domain-website', [PlatformDomainWebsiteController::class, 'data'])->middleware('auth')->name('platform.domain-website.data');

    // Kesehatan AI memakai shell Tema 1; gateway, resolver, dan snapshot lama tetap
    // menjadi sumber data agar halaman tidak menjalankan inferensi saat dibuka.
    Route::get('/platform/ai-platform', PlatformAiController::class)
        ->middleware('auth')
        ->name('filament.admin.pages.ai-platform');
    Route::get('/platform/api/ai-platform', [PlatformAiController::class, 'data'])->middleware('auth')->name('platform.ai.data');

    // Knowledge resmi memakai shell Tema 1, tetapi seluruh lifecycle approval tetap
    // melewati PlatformKnowledgeApprovalService dan gerbang akses central chat.
    Route::get('/platform/knowledge-resmi', [PlatformKnowledgeController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.pages.knowledge-resmi');
    Route::get('/platform/api/knowledge', [PlatformKnowledgeController::class, 'data'])->middleware('auth')->name('platform.knowledge.data');
    Route::post('/platform/knowledge-resmi', [PlatformKnowledgeController::class, 'storeDraft'])
        ->middleware('auth')
        ->name('platform.knowledge.store');
    Route::post('/platform/knowledge-resmi/{source}/submit', [PlatformKnowledgeController::class, 'submit'])
        ->middleware('auth')
        ->whereNumber('source')
        ->name('platform.knowledge.submit');
    Route::post('/platform/knowledge-resmi/{source}/approve', [PlatformKnowledgeController::class, 'approve'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('source')
        ->name('platform.knowledge.approve');
    Route::post('/platform/knowledge-resmi/{source}/reject', [PlatformKnowledgeController::class, 'reject'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('source')
        ->name('platform.knowledge.reject');
    Route::post('/platform/knowledge-resmi/{source}/revoke', [PlatformKnowledgeController::class, 'revoke'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('source')
        ->name('platform.knowledge.revoke');
    Route::post('/platform/knowledge-resmi/{source}/revision', [PlatformKnowledgeController::class, 'saveRevision'])
        ->middleware('auth')
        ->whereNumber('source')
        ->name('platform.knowledge.revision');

    // Daftar Blog Pusat memakai shell Theme 1. Editor dan Pustaka Media masih
    // menjadi jembatan kompatibilitas sampai irisan visualnya dimigrasikan.
    Route::get('/platform/central-articles', [PlatformBlogController::class, 'index'])
        ->middleware('auth')
        // Nama resource lama dipertahankan agar komponen Filament bridge tidak
        // gagal membangun breadcrumb saat masih diuji secara langsung.
        ->name('filament.admin.resources.central-articles.index');
    Route::get('/platform/blog-editor', [PlatformBlogController::class, 'editorPage'])->middleware('auth')->name('platform.blog.editor');
    Route::get('/platform/api/blog-editor', [PlatformBlogController::class, 'editorData'])->middleware('auth')->name('platform.blog.editor.data');
    Route::get('/platform/api/blog', [PlatformBlogController::class, 'data'])->middleware('auth')->name('platform.blog.data');
    Route::get('/platform/central-articles/create', [PlatformBlogController::class, 'createEditor'])
        ->middleware('auth')
        ->name('platform.blog.create');
    Route::post('/platform/central-articles', [PlatformBlogController::class, 'store'])
        ->middleware('auth')
        ->name('platform.blog.store');
    Route::post('/platform/central-articles/media', [PlatformBlogController::class, 'uploadMedia'])
        ->middleware('auth')
        ->name('platform.blog.media.upload');
    Route::get('/platform/central-articles/{article}/edit', [PlatformBlogController::class, 'editEditor'])
        ->middleware('auth')
        ->whereNumber('article')
        ->name('platform.blog.edit');
    Route::patch('/platform/central-articles/{article}', [PlatformBlogController::class, 'update'])
        ->middleware(['auth', 'platform.article-publication-step-up'])
        ->whereNumber('article')
        ->name('platform.blog.update');
    Route::post('/platform/central-articles/{article}/publish', [PlatformBlogController::class, 'publish'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('article')
        ->name('platform.blog.publish');
    Route::post('/platform/central-articles/{article}/cancel-schedule', [PlatformBlogController::class, 'cancelSchedule'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('article')
        ->name('platform.blog.cancel-schedule');
    Route::post('/platform/central-articles/{article}/withdraw', [PlatformBlogController::class, 'withdraw'])
        ->middleware(['auth', 'platform.step-up'])
        ->whereNumber('article')
        ->name('platform.blog.withdraw');

    Route::get('/platform/central-media-files', [PlatformMediaController::class, 'index'])
        ->middleware('auth')
        ->name('filament.admin.resources.central-media-files.index');
    Route::get('/platform/api/media', [PlatformMediaController::class, 'data'])->middleware('auth')->name('platform.media.data');
    Route::post('/platform/central-media-files', [PlatformMediaController::class, 'upload'])
        ->middleware('auth')
        ->name('platform.media.upload');
    Route::patch('/platform/central-media-files/{media}', [PlatformMediaController::class, 'update'])
        ->middleware('auth')
        ->whereNumber('media')
        ->name('platform.media.update');
    Route::get('/platform/central-media-upload-attempts', [PlatformMediaUploadAttemptController::class, 'index'])
        ->middleware('auth')
        ->name('platform.media-upload-attempts.index');
    Route::get('/platform/api/media-attempts', [PlatformMediaUploadAttemptController::class, 'data'])->middleware('auth')->name('platform.media-attempts.data');
    Route::post('/platform/central-media-upload-attempts/{attempt}/retry', [PlatformMediaUploadAttemptController::class, 'retry'])
        ->middleware('auth')
        ->whereNumber('attempt')
        ->name('platform.media-upload-attempts.retry');
    Route::get('/platform/central-media-settings', [PlatformMediaSettingsController::class, 'edit'])
        ->middleware('auth')
        ->name('filament.admin.pages.platform-media-storage-settings');
    Route::get('/platform/api/media-settings', [PlatformMediaSettingsController::class, 'data'])->middleware('auth')->name('platform.media-settings.data');
    Route::patch('/platform/central-media-settings', [PlatformMediaSettingsController::class, 'update'])
        ->middleware(['auth', 'platform.recovery-access'])
        ->name('platform.media-settings.update');
});

Route::get('/jelajahi-platform', function () {
    abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

    $page = base_path('frontend/central/out/jelajahi-platform/index.html');
    if (is_file($page)) {
        return response(file_get_contents($page))->header('Cache-Control', 'private, no-store');
    }

    return view('platform-explore');
})->name('public.platform.explore');

if (! function_exists('centralNextPage')) {
    function centralNextPage(string $slug, Closure $fallback): mixed
    {
        $page = base_path('frontend/central/out/'.$slug.'/index.html');

        return is_file($page)
            ? response(file_get_contents($page))->header('Cache-Control', 'private, no-store')
            : $fallback();
    }
}
Route::get('/chat', function () {
    abort_unless(CentralChatPublicAccess::allows(request()), 404);

    return view('public.chat');
})->name('public.chat.central.full');
Route::get('/blog', [CentralBlogController::class, 'index'])->name('public.blog.index');
Route::get('/blog/preview/{id}', [CentralBlogController::class, 'preview'])
    ->whereNumber('id')
    ->middleware('auth')
    ->name('public.blog.preview');
Route::get('/blog/media/{key}', [CentralBlogMediaController::class, 'show'])
    ->where('key', '[0-9a-fA-F-]{36}')
    ->name('public.blog.media');
Route::get('/blog/{slug}', [CentralBlogController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.blog.show');
foreach (PublicModulePaths::SLUGS as $modulePath) {
    $canonicalPath = PublicModulePaths::canonicalPath($modulePath);

    Route::get($canonicalPath, function () use ($modulePath) {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

        return view('module', ['slug' => $modulePath]);
    })->name('public.module.'.$modulePath);
}
foreach (PublicModulePaths::SLUGS as $modulePath) {
    $canonicalPath = PublicModulePaths::canonicalPath($modulePath);
    if ($canonicalPath === '/modul/'.$modulePath) {
        continue;
    }

    Route::get('/modul/'.$modulePath, function () use ($canonicalPath) {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

        return redirect()->to($canonicalPath, 301);
    })->name('public.module.catalog.'.$modulePath);
}
Route::get('/tentang', fn () => centralNextPage('tentang', fn () => app(PublicPlatformController::class)->page('tentang')))->name('public.about');
Route::get('/kontak', fn () => centralNextPage('kontak', fn () => app(PublicPlatformController::class)->page('kontak')))->name('public.contact');
Route::get('/keamanan-privasi', fn () => centralNextPage('keamanan-privasi', fn () => app(PublicPlatformController::class)->page('keamanan')))->name('public.security');
Route::get('/privasi', fn () => redirect()->route('legal.privacy', [], 301))->name('public.privacy');
Route::get('/ketentuan', fn () => redirect()->route('legal.terms', [], 301))->name('public.terms');
Route::get('/daftar', [PublicPlatformController::class, 'register'])->name('public.register');
Route::post('/daftar', [PublicPlatformController::class, 'store'])
    ->middleware(['throttle:10,1', 'throttle:ppdb-submit'])
    ->name('public.register.store');
Route::get('/aktivasi', [PublicPlatformController::class, 'activation'])
    ->name('public.activation');
Route::post('/aktivasi', [PublicPlatformController::class, 'activate'])
    ->middleware('throttle:10,15')
    ->name('public.activation.activate');
Route::post('/aktivasi/kirim-ulang', [PublicPlatformController::class, 'resendActivation'])
    ->middleware('throttle:3,15')
    ->name('public.activation.resend');
Route::get('/support/attachments/{attachment}', PlatformSupportAttachmentController::class)
    ->middleware('auth')
    ->whereNumber('attachment')
    ->name('support.attachment');

Route::get('/gedung', function () {
    abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

    return redirect('/#tur-gedung');
})->name('gedung.tur');

// Pertahankan tautan lama ke halaman pratinjau /v2.
Route::get('/v2', fn () => redirect('/', 301))->name('home.v2-legacy');
Route::redirect('/v3', '/', 301)->name('home.v3-retired');

// robots.txt & sitemap.xml — tenant-aware (host dinamis) untuk indeksasi mesin pencari.
Route::get('/robots.txt', function () {
    $host = request()->getSchemeAndHttpHost();
    $sitemap = DemoHost::matches(request()->getHost()) ? '' : "\nSitemap: {$host}/sitemap.xml";

    return response("User-agent: *\nAllow: /{$sitemap}\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('seo.robots');

Route::get('/sitemap.xml', function () {
    if (! in_array(request()->getHost(), config('tenancy.central_domains', []), true)) {
        return app(SitemapController::class)();
    }

    $host = request()->getSchemeAndHttpHost();
    $now = now()->toAtomString();
    $urls = [
        '/',
        '/jelajahi-platform', '/tentang', '/kontak', '/keamanan-privasi',
        '/daftar', '/brand',
        '/blog',
    ];
    $urls = array_merge($urls, PublicModulePaths::canonicalPaths());
    $centralConnection = config('tenancy.database.central_connection', config('database.default'));
    if (Schema::connection($centralConnection)->hasTable('central_articles')) {
        $urls = array_merge($urls, CentralArticle::query()->published()->pluck('slug')->map(fn (string $slug): string => '/blog/'.rawurlencode($slug))->all());
    }
    $entries = collect($urls)->unique()->map(fn (string $path) => "<url><loc>{$host}{$path}</loc><lastmod>{$now}</lastmod><changefreq>weekly</changefreq><priority>".($path === '/' ? '1.0' : '0.7').'</priority></url>')->implode('');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
        .$entries
        .'</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('seo.sitemap');

// Unduh dokumen pendaftaran (bukti/kk/akta) via signed URL — dipakai di notifikasi
// WhatsApp ke admin agar bisa membuka file langsung tanpa login.
Route::get('/ppdb/dok/{candidate}/{type}', [PpdbFileController::class, 'signedDoc'])
    ->middleware('signed')
    ->whereIn('type', ['bukti', 'kk', 'akta'])
    ->name('tenant.ppdb.signed-doc');

// PPDB publik — hanya aktif di domain tenant (controller 404 di central)
// Iframe-friendly per tenant: CSP frame-ancestors (domain tenant + Setting embed_allowed_origins).
Route::get('/ppdb', [TenantWebsiteController::class, 'ppdbForm'])
    ->middleware(FrameAncestorsPpdb::class)
    ->name('tenant.ppdb.form');
Route::post('/ppdb', [TenantWebsiteController::class, 'ppdbStore'])->name('tenant.ppdb.store');

// 2c Baitul Maal — halaman donasi publik website tenant (konfirmasi transfer
// MANUAL; payment gateway menunggu owner). Form & upload bukti dithrottle
// (anti-spam, per tenant+IP); bukti hanya pdf/jpg/png (anti stored-XSS).
Route::get('/donasi', [DonasiPublikController::class, 'index'])
    ->name('tenant.donasi.index');
Route::post('/donasi', [DonasiPublikController::class, 'store'])
    ->middleware('throttle:ppdb-submit')
    ->name('tenant.donasi.store');
Route::get('/donasi/terima-kasih/{ref}', [DonasiPublikController::class, 'terimaKasih'])
    ->name('tenant.donasi.terima-kasih');
Route::post('/donasi/{ref}/bukti', [DonasiPublikController::class, 'uploadBukti'])
    ->middleware('throttle:ppdb-submit')
    ->name('tenant.donasi.bukti');

// Widget <script> embed utk situs eksternal — data publik saja, CORS terbuka.
Route::get('/embed/widget.js', [EmbedWidgetController::class, 'script'])->name('tenant.embed.script');
Route::get('/embed/data.json', [EmbedWidgetController::class, 'data'])->name('tenant.embed.data');

// ── Satu pintu login: GET /masuk (UNIVERSAL, semua domain tenant) ──
// GET /masuk merender form login bermerek LANGSUNG (StaffLoginController::show),
// jadi berlaku di SEMUA domain tenant — termasuk tenant yang '/' nya dipakai
// WEBSITE publik (mis. subdomain {slug}.pesantren.online) di mana '/' bukan
// halaman login. (Domain 'sistem' tetap juga menampilkan login di '/'.) Form
// mem-POST ke /masuk (store); sukses → tujuan per peran (staf → /admin) via
// AppLauncher, jadi tak nyangkut di website publik.
// ── Home publik "mode aplikasi" (1-app per pesantren) ──
// Dipakai app Android (WebView memuat /app): tampilan ber-bottom-nav (Beranda ·
// Ibadah · Kabar · Akun · Info) dari konten CMS/branding yang sama dgn landing,
// agar pengunjung app tak "lari" ke halaman marketing. Aditif — tak mengubah '/'.
Route::get('/beranda', AppShellController::class)->name('tenant.app-shell');
Route::get('/beranda/manifest.webmanifest', [AppShellController::class, 'manifest'])->name('tenant.app-shell.manifest');

// ── Beranda Staf (PWA) — "panel admin dirapikan jadi PWA" ──
// App-shell mobile untuk staf yang BELUM punya PWA khusus (keamanan, UKS, TU,
// konselor, asrama, PPDB, akuntan, payroll). Menampilkan ikon menu TERFILTER
// IZIN; tiap ikon membuka halaman panel /admin yang sudah responsif. AppLauncher
// mengarahkan staf panel-only ke sini (bukan langsung /admin).
Route::get('/staf', [AppShellController::class, 'stafHome'])
    ->middleware('auth')
    ->name('tenant.staf-shell');

Route::get('/masuk', [StaffLoginController::class, 'show'])->name('tenant.masuk.show');
Route::post('/masuk', [StaffLoginController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('tenant.masuk.store');
Route::post('/keluar', [StaffLoginController::class, 'logout'])->name('tenant.masuk.logout');

// Fallback login route untuk middleware 'auth' (termasuk redirect-guest panel
// Filament tenant) → /masuk (form login universal). Login panel /admin/login
// DISATUKAN ke /masuk lewat App\Filament\Pages\Auth\Login (redirect), BUKAN
// shadow route web — menimpa GET /admin/login via route web pernah 500.
// Di domain central, /login harus menuju panel platform. Di domain tenant,
// /login tetap menjadi alias login staf tenant. Dengan aturan ini, satu URL
// tidak lagi ambigu lintas konteks.
Route::get('/login', function () {
    if (in_array(request()->getHost(), config('tenancy.central_domains', []), true)) {
        return redirect('/platform/login');
    }

    return redirect('/masuk');
})->name('login');

// Portal peserta LAMA (/portal, panel Filament) sudah disatukan ke PWA /spmb.
// Redirect semua /portal/* ke /spmb/login agar tautan/bookmark lama tetap berfungsi
// dan pengalaman "portal" = "PWA" identik.
Route::get('/portal/{any?}', fn () => redirect('/spmb/login'))
    ->where('any', '.*')
    ->name('portal.legacy.redirect');

// Halaman legal — central domain; di DOMAIN TENANT menampilkan Kebijakan
// Privasi Sistem Pondok (redaksi default platform, bisa diedit pesantren).
Route::get('/kebijakan-privasi', function () {
    if (tenancy()->initialized && tenant() !== null) {
        return view('tenant.kebijakan-privasi', [
            'nama' => TenantBranding::name(tenant('name') ?? 'Pesantren'),
            'isi' => KebijakanPrivasiSistem::isi(),
        ]);
    }

    return view('legal.privacy-policy');
})->name('legal.privacy');

// Penghapusan Akun & Data — WAJIB Google Play (account/data deletion URL).
// DOMAIN TENANT: halaman bermerek + redaksi (PenghapusanAkun, bisa diedit
// pesantren) + kanal kontak tenant. Central: versi generik platform.
// Publik (tanpa login) agar reviewer Play & pengguna bisa mengakses; dipakai
// sebagai URL "Penghapusan Akun" di formulir Data safety Play Console.
Route::get('/hapus-akun', HapusAkunController::class)->name('legal.account-deletion');

Route::get('/syarat-layanan', fn () => view('legal.terms-of-service'))->name('legal.terms');
Route::get('/disclaimer', fn () => view('legal.disclaimer'))->name('legal.disclaimer');
Route::get('/cookie-policy', fn () => view('legal.cookie-policy'))->name('legal.cookies');
Route::view('/brand', 'brand.index')->name('brand.guidelines');

// ── API publik konten CMS untuk website tenant (mis. api.asy-syifaa.com) ──
// Tenant di-resolve dari domain oleh middleware tenancy web. CORS: config/cors.php.
// Kontrak: docs/SPEC-API-WEBSITE-ASY-SYIFAA.md
// HARDENING (red-team RATE-002): semua endpoint baca publik di-throttle per
// tenant+IP (limiter 'public-api') agar tak bisa di-scrape/DoS tanpa batas.
Route::middleware('throttle:public-api')->group(function () {
    Route::get('/api/v1/posts', [CmsPublicApiController::class, 'posts']);
    Route::get('/api/v1/posts/{slug}', [CmsPublicApiController::class, 'post']);
    Route::get('/api/public/content/gallery', [CmsPublicApiController::class, 'gallery']);
    Route::get('/api/public/content/gallery/{slug}', [CmsPublicApiController::class, 'galleryItem']);
    Route::get('/api/public/content/profile', [CmsPublicApiController::class, 'profile']);
    Route::get('/api/public/content/settings', [CmsPublicApiController::class, 'settings']);
    // Ibadah publik (1-aplikasi / native Android): jadwal sholat + arah kiblat + donasi.
    Route::get('/api/v1/jadwal-sholat', IbadahApiController::class);
});

// Auth aplikasi NATIVE (token Sanctum). login=jemaah; demo=per-peran (gerbang demo).
// Throttle kasar per-IP di route + RateLimiter per-identifier di controller.
Route::post('/api/v1/auth/login', [AuthApiController::class, 'login'])->middleware('throttle:20,1');
Route::post('/api/v1/auth/demo/{peran}', [AuthApiController::class, 'demoLogin'])->middleware('throttle:30,1');
// Registrasi mandiri jemaah (No.WA + OTP WhatsApp), mirror JemaahAuthController.
Route::post('/api/v1/auth/daftar', [AuthApiController::class, 'daftar'])->middleware('throttle:10,1');
Route::post('/api/v1/auth/aktivasi', [AuthApiController::class, 'aktivasi'])->middleware('throttle:15,1');
Route::post('/api/v1/auth/kirim-ulang', [AuthApiController::class, 'kirimUlang'])->middleware('throttle:6,1');
Route::middleware(['auth:sanctum', 'throttle:public-api'])->group(function () {
    Route::get('/api/v1/auth/me', [AuthApiController::class, 'me']);
    Route::post('/api/v1/auth/logout', [AuthApiController::class, 'logout']);
    // SSO: tukar token → URL auto-login panel (untuk WebView app native).
    Route::post('/api/v1/auth/panel-link', [AuthApiController::class, 'panelLink']);
});

// Auto-login panel web dari tautan signed (dibuka WebView native). Sekali-pakai, TTL pendek.
Route::get('/auth/panel-masuk', PanelMasukController::class)
    ->middleware('signed')
    ->name('auth.panel-masuk');

// Komentar artikel (native): baca publik (approved) + kirim (token + izin komentar).
// Gerbang sama dgn web CommentController: auth + can:komentar + throttle:komentar.
Route::get('/api/v1/posts/{slug}/komentar', [KomentarApiController::class, 'index'])
    ->middleware('throttle:public-api');
Route::post('/api/v1/posts/{slug}/komentar', [KomentarApiController::class, 'store'])
    ->middleware(['auth:sanctum', 'can:komentar', 'throttle:komentar']);

// PPDB publik — terima pendaftaran dari form website (Fase minimal: simpan + e-tiket).
// Anti-spam: rate-limit ketat per tenant+IP (honeypot ditangani di controller).
Route::post('/api/v1/spmb/register', [PpdbPublicApiController::class, 'register'])
    ->middleware('throttle:ppdb-submit');

// API direktori publik — kompatibel kontrak legacy api.asy-syifaa.com
// (hasil-seleksi.php, direktori-santri/alumni/pengajar.php). Data publik saja.
Route::middleware('throttle:public-api')->group(function () {
    Route::get('/api/v1/ppdb/selection-results', [PublicDirectoryApiController::class, 'selectionResults']);
    Route::get('/api/public/students', [PublicDirectoryApiController::class, 'students']);
    Route::get('/api/public/staff', [PublicDirectoryApiController::class, 'staff']);
    Route::get('/api/public/guardians', [PublicDirectoryApiController::class, 'guardians']);
});

// API publik headless TERPROTEKSI (X-Api-Key per tenant + rate-limit). Kontrak:
// docs/INTEGRASI-API.md. Aditif — tak mengubah endpoint publik di atas.
Route::middleware(['api.key', 'throttle:public-api'])->prefix('api/v1')->group(function () {
    Route::get('/profil', [TenantApiController::class, 'profile'])->name('api.tenant.profil');
    Route::get('/statistik', [TenantApiController::class, 'statistics'])->name('api.tenant.statistik');
    Route::get('/jadwal-ppdb', [TenantApiController::class, 'jadwalPpdb'])->name('api.tenant.jadwal-ppdb');
});
