<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CmsPublicApiController;
use App\Http\Controllers\Api\IbadahApiController;
use App\Http\Controllers\Api\KomentarApiController;
use App\Http\Controllers\Api\PpdbPublicApiController;
use App\Http\Controllers\Api\PublicDirectoryApiController;
use App\Http\Controllers\Api\TenantApiController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\CentralBlogController;
use App\Http\Controllers\DonasiPublikController;
use App\Http\Controllers\HapusAkunController;
use App\Http\Controllers\LauncherController;
use App\Http\Controllers\PanelMasukController;
use App\Http\Controllers\PublicPlatformController;
use App\Http\Controllers\PlatformSupportAttachmentController;
use App\Models\CentralArticle;
use App\Http\Controllers\TenantWebsiteController;
use App\Support\KebijakanPrivasiSistem;
use App\Support\TenantBranding;
use App\Support\TenantLoginDomain;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Modules\CMS\Http\Controllers\AppShellController;
use Modules\CMS\Http\Controllers\EmbedWidgetController;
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

        return view('landing', compact('landingArticles'));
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

// `/platform` dicadangkan untuk dashboard Filament pusat. Halaman informasi
// publik memakai URL terpisah agar tidak menimpa route root panel admin.
Route::view('/jelajahi-platform', 'platform-explore')->name('public.platform.explore');
Route::get('/blog', [CentralBlogController::class, 'index'])->name('public.blog.index');
Route::get('/blog/preview/{id}', [CentralBlogController::class, 'preview'])
    ->whereNumber('id')
    ->middleware('auth')
    ->name('public.blog.preview');
Route::get('/blog/{slug}', [CentralBlogController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.blog.show');
foreach (['core', 'kesantrian', 'keuangan', 'notifikasi', 'cms', 'ppdb', 'portal_wali', 'ledger', 'pajak', 'payroll', 'pembiayaan', 'pengadaan', 'akademik', 'asrama', 'tahfidz', 'kesehatan', 'kegiatan', 'mutu', 'crm', 'koperasi', 'file_storage', 'ai'] as $modulePath) {
    Route::get('/'.$modulePath, function () use ($modulePath) {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

        return view('module', ['slug' => $modulePath]);
    })->name('public.module.'.$modulePath);
}
Route::get('/modul/ppdb', function () {
    abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

    return view('module', ['slug' => 'ppdb']);
})->name('public.module.ppdb.detail');
foreach (['core', 'kesantrian', 'keuangan', 'notifikasi', 'cms', 'ppdb', 'portal_wali', 'ledger', 'pajak', 'payroll', 'pembiayaan', 'pengadaan', 'akademik', 'asrama', 'tahfidz', 'kesehatan', 'kegiatan', 'mutu', 'crm', 'koperasi', 'file_storage', 'ai'] as $modulePath) {
    Route::get('/modul/'.$modulePath, function () use ($modulePath) {
        abort_unless(in_array(request()->getHost(), config('tenancy.central_domains', []), true), 404);

        return view('module', ['slug' => $modulePath]);
    })->name('public.module.catalog.'.$modulePath);
}
Route::get('/tentang', fn () => app(PublicPlatformController::class)->page('tentang'))->name('public.about');
Route::get('/kontak', fn () => app(PublicPlatformController::class)->page('kontak'))->name('public.contact');
Route::get('/privasi', fn () => app(PublicPlatformController::class)->page('privasi'))->name('public.privacy');
Route::get('/ketentuan', fn () => app(PublicPlatformController::class)->page('ketentuan'))->name('public.terms');
Route::get('/aksesibilitas', fn () => app(PublicPlatformController::class)->page('aksesibilitas'))->name('public.accessibility');
Route::get('/daftar', [PublicPlatformController::class, 'register'])->name('public.register');
Route::post('/daftar', [PublicPlatformController::class, 'store'])
    ->middleware(['throttle:10,1', 'throttle:ppdb-submit'])
    ->name('public.register.store');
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
Route::get('/v3', fn () => view('landing-v3'))->name('home.v3-preview');

// robots.txt & sitemap.xml — tenant-aware (host dinamis) untuk indeksasi mesin pencari.
Route::get('/robots.txt', function () {
    $host = request()->getSchemeAndHttpHost();

    return response("User-agent: *\nAllow: /\n\nSitemap: {$host}/sitemap.xml\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('seo.robots');

Route::get('/sitemap.xml', function () {
    $host = request()->getSchemeAndHttpHost();
    $now = now()->toAtomString();
    $urls = ['/'];
    if (in_array(request()->getHost(), config('tenancy.central_domains', []), true)) {
        $urls = array_merge($urls, [
            '/jelajahi-platform', '/tentang', '/kontak', '/privasi', '/ketentuan',
            '/aksesibilitas', '/daftar', '/brand', '/core', '/kesantrian', '/keuangan', '/notifikasi',
            '/cms', '/modul/ppdb', '/portal_wali', '/ledger', '/pajak', '/payroll', '/pembiayaan',
            '/pengadaan', '/akademik', '/asrama', '/tahfidz', '/kesehatan', '/kegiatan', '/mutu',
            '/crm', '/koperasi', '/file_storage', '/ai',
            '/blog',
        ]);
        $centralConnection = config('tenancy.database.central_connection', config('database.default'));
        if (Schema::connection($centralConnection)->hasTable('central_articles')) {
            $urls = array_merge($urls, CentralArticle::query()->published()->pluck('slug')->map(fn (string $slug): string => '/blog/'.rawurlencode($slug))->all());
        }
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
