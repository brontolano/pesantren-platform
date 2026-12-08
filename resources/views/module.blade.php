@php
    $modules = [
        'resepsionis' => ['label' => 'Resepsionis', 'eyebrow' => 'Pintu pertama lembaga', 'title' => 'Sambut setiap kebutuhan dengan tenang.', 'description' => 'Kelola pendaftaran, layanan awal, dan arahkan setiap tamu ke ruang yang tepat.', 'detail' => 'Resepsionis menyatukan meja depan, pencatatan tamu, permintaan layanan, dan tindak lanjut agar setiap interaksi terasa tertata.', 'features' => ['Pencatatan tamu dan kebutuhan', 'Rujukan layanan ke tim terkait', 'Riwayat interaksi yang mudah dicari'], 'next' => 'kesantrian'],
        'kesantrian' => ['label' => 'Kesantrian', 'eyebrow' => 'Ruang tumbuh santri', 'title' => 'Data santri yang lebih terarah.', 'description' => 'Bangun layanan kesantrian yang rapi, hangat, dan mudah dipantau bersama.', 'detail' => 'Kesantrian membantu tim mengelola profil, status, layanan, dan perkembangan santri dari data yang sama dan terjaga.', 'features' => ['Profil dan status santri', 'Layanan wali dan pembinaan', 'Catatan perkembangan terpusat'], 'next' => 'sdm'],
        'sdm' => ['label' => 'SDM', 'eyebrow' => 'Orang di balik gerak lembaga', 'title' => 'Tim yang tumbuh bersama.', 'description' => 'Susun peran, perkembangan, dan koordinasi SDM dalam satu ruang kerja.', 'detail' => 'SDM memberi gambaran utuh tentang orang-orang yang menjalankan pesantren, dari data personal hingga pembagian peran dan pengembangan.', 'features' => ['Data pegawai dan peran', 'Dokumen dan riwayat kerja', 'Koordinasi serta evaluasi tim'], 'next' => 'sarpras'],
        'sarpras' => ['label' => 'Sarpras', 'eyebrow' => 'Ruang dan fasilitas', 'title' => 'Rawat ruang agar kerja tetap berjalan.', 'description' => 'Catat aset, kebutuhan, dan pemeliharaan fasilitas dengan lebih mudah.', 'detail' => 'Sarpras membuat aset, ruang, pengadaan, dan pemeliharaan lebih mudah dilacak sehingga kebutuhan lembaga tidak terlewat.', 'features' => ['Inventaris aset dan ruang', 'Permintaan kebutuhan', 'Jadwal pemeliharaan'], 'next' => 'komunikasi'],
        'komunikasi' => ['label' => 'Komunikasi', 'eyebrow' => 'Terhubung setiap hari', 'title' => 'Pesan yang sampai pada waktunya.', 'description' => 'Jaga aliran informasi antara lembaga, santri, wali, dan komunitas.', 'detail' => 'Komunikasi membantu lembaga menyampaikan informasi penting melalui alur yang jelas, terdokumentasi, dan mudah dipantau.', 'features' => ['Pengumuman terarah', 'Riwayat pesan dan respons', 'Informasi untuk wali dan komunitas'], 'next' => 'administrasi'],
        'administrasi' => ['label' => 'Administrasi', 'eyebrow' => 'Kerja yang tertata', 'title' => 'Kurangi pekerjaan yang berulang.', 'description' => 'Satukan alur dokumen, layanan, dan pekerjaan harian dalam satu sistem.', 'detail' => 'Administrasi merapikan pekerjaan rutin, dokumen, dan alur persetujuan agar tim dapat bekerja konsisten tanpa kehilangan konteks.', 'features' => ['Dokumen dan arsip terpusat', 'Alur tugas dan persetujuan', 'Pelacakan pekerjaan harian'], 'next' => 'akademik'],
        'akademik' => ['label' => 'Akademik', 'eyebrow' => 'Belajar dengan arah', 'title' => 'Ruang belajar yang lebih fokus.', 'description' => 'Kelola kurikulum, jadwal, guru, dan perkembangan pembelajaran secara menyeluruh.', 'detail' => 'Akademik menyatukan perencanaan belajar dan pelaksanaan kelas agar guru, pengelola, dan wali melihat perkembangan dengan arah yang sama.', 'features' => ['Jadwal dan pembagian kelas', 'Kurikulum serta pengajar', 'Catatan hasil belajar'], 'next' => 'keuangan'],
        'keuangan' => ['label' => 'Keuangan', 'eyebrow' => 'Amanah yang transparan', 'title' => 'Keuangan yang mudah dipahami.', 'description' => 'Buat pencatatan, perencanaan, dan laporan keuangan lebih tertib.', 'detail' => 'Keuangan membantu lembaga mencatat transaksi, merencanakan kebutuhan, dan menyusun laporan yang dapat dipertanggungjawabkan.', 'features' => ['Pencatatan pemasukan dan pengeluaran', 'Anggaran dan perencanaan', 'Laporan yang mudah ditinjau'], 'next' => 'pusat-kendali'],
        'pusat-kendali' => ['label' => 'Pusat Kendali', 'eyebrow' => 'Gambaran besar lembaga', 'title' => 'Putuskan dengan pandangan yang utuh.', 'description' => 'Lihat hal-hal penting yang sedang bergerak dan tentukan langkah berikutnya.', 'detail' => 'Pusat Kendali menyajikan ringkasan lintas modul agar pimpinan memahami kondisi lembaga dan memilih prioritas dengan lebih cepat.', 'features' => ['Ringkasan aktivitas lembaga', 'Indikator lintas modul', 'Prioritas dan tindak lanjut'], 'next' => 'resepsionis'],
    ];
    $module = $modules[$slug];
    $previous = array_search($slug, array_keys($modules), true);
    $previousSlug = $previous === 0 ? 'pusat-kendali' : array_keys($modules)[$previous - 1];
    $moduleKeys = array_keys($modules);
    $moduleIcons = ['resepsionis' => 'door-enter', 'kesantrian' => 'users', 'sdm' => 'users-group', 'sarpras' => 'building-warehouse', 'komunikasi' => 'message-circle', 'administrasi' => 'file-description', 'akademik' => 'school', 'keuangan' => 'wallet', 'pusat-kendali' => 'dashboard'];
    $moduleIndex = array_search($slug, $moduleKeys, true);
    $progress = (($moduleIndex + 1) / count($moduleKeys)) * 100;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $module['label'] }} · pesantren.online</title>
    @vite(['resources/css/public-home.css'])
    <style>
        .module-body{opacity:1}.module-page{min-height:100svh;background:#102d26;color:#f7f1e7;display:grid;grid-template-columns:minmax(320px,.82fr) minmax(0,1.18fr);overflow:hidden}
        .module-copy{display:flex;flex-direction:column;justify-content:center;padding:clamp(40px,8vw,120px) clamp(28px,7vw,110px);position:relative;z-index:2;background:transparent;text-shadow:0 2px 18px #071a14aa}.module-brand{position:absolute;top:28px;left:clamp(28px,7vw,110px);color:#f7f1e7;text-decoration:none;font-weight:800;letter-spacing:-.04em}.module-brand span{color:#d9a52e}
        .module-copy .eyebrow{color:#d9a52e;margin-bottom:22px}.module-copy h1{max-width:590px;margin:0;font:700 clamp(46px,5.5vw,84px)/.94 var(--display);letter-spacing:-.06em}.module-copy h1 em{color:#d9a52e;font-style:italic}.module-copy p:not(.eyebrow){max-width:460px;color:#f7f1e7cc;margin:28px 0;font-size:17px}.module-status{font-size:11px!important;letter-spacing:.14em;text-transform:uppercase;color:#f7f1e7!important}.module-actions{display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin-top:22px}.module-actions a{display:inline-flex;align-items:center;min-height:46px;padding:0 18px;font-size:12px;font-weight:800}.module-actions .primary{background:#d9a52e;color:#102d26}.module-actions .secondary{border:1px solid #f7f1e766;color:#f7f1e7}.module-art{min-height:100svh;position:relative;background:#eadfce}.module-art img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center}.module-art:after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,#102d26 0%,#102d2670 9%,transparent 30%),linear-gradient(0deg,#102d2630,transparent 40%);pointer-events:none}.module-nav{position:absolute;left:clamp(28px,7vw,110px);bottom:32px;z-index:3;display:flex;gap:14px}.module-nav a{color:#f7f1e7cc;font-size:12px;text-decoration:none}.module-nav a:hover{color:#d9a52e}@media(max-width:800px){.module-page{display:block}.module-copy{min-height:58svh;padding:100px 24px 42px;background:linear-gradient(0deg,#102d26 74%,#102d2600)}.module-copy h1{font-size:clamp(44px,12vw,70px)}.module-copy p:not(.eyebrow){font-size:15px}.module-art{height:52svh;min-height:0}.module-art:after{background:linear-gradient(0deg,#102d2690,transparent 48%)}}
    </style>
    <style>
        /* Keep module covers at the same native ratio as the building map. */
        .module-copy { background: transparent !important; }
        .module-art:after { background: linear-gradient(90deg, #102d2620, transparent 28%) !important; }
        .module-copy { background: linear-gradient(90deg, #102d26c7 0%, #102d266b 62%, transparent 100%) !important; }
        .module-copy h1 { max-width: 500px; font-size: clamp(42px, 4.8vw, 70px); line-height: .98; }
        .module-copy p:not(.eyebrow) { max-width: 390px; margin: 24px 0; font-size: 16px; line-height: 1.55; color: #fffdf5e8; }
        .module-actions { display: none; }
        .module-nav { bottom: 24px; }
        .module-sections { background: #f7f1e7; color: #102d26; }
        .module-switcher, .module-detail { max-width: 1180px; margin: 0 auto; padding: clamp(34px, 6vw, 76px) clamp(24px, 5vw, 72px); }
        .module-switcher { display: flex; gap: 10px; overflow-x: auto; border-bottom: 1px solid #102d2620; }
        .module-switcher a { flex: 0 0 auto; padding: 10px 14px; color: #102d2699; font-size: 12px; text-decoration: none; border: 1px solid #102d2620; }
        .module-switcher a[aria-current="page"], .module-switcher a:hover { color: #102d26; border-color: #d9a52e; background: #d9a52e33; }
        .module-detail { display: grid; grid-template-columns: .7fr 1.3fr; gap: clamp(36px, 8vw, 110px); }
        .module-icon-panel { display: grid; align-content: start; gap: 18px; }
        .module-icon { width: 78px; height: 78px; display: grid; place-items: center; background: #102d26; color: #d9a52e; font-size: 36px; }
        .module-detail h2 { max-width: 620px; margin: 0 0 18px; font: 700 clamp(30px, 4vw, 58px)/.98 var(--display); letter-spacing: -.05em; }
        .module-detail p { max-width: 650px; color: #102d26b3; font-size: 17px; line-height: 1.7; }
        .module-features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 30px; padding: 0; list-style: none; }
        .module-features li { padding: 18px; border-top: 2px solid #d9a52e; color: #102d26; font-size: 14px; font-weight: 700; }
        @media(max-width:800px){ .module-detail{grid-template-columns:1fr;gap:28px}.module-features{grid-template-columns:1fr}.module-switcher{padding-block:24px} }
        .module-page { position: relative; display: block; min-height: 0; }
        .module-copy { position: absolute; inset: 0 auto 0 0; width: 52%; min-height: 0; }
        .module-art { width: 100%; aspect-ratio: 1939 / 811; min-height: 0; margin: 0; }
        @media (max-width: 800px) {
            .module-copy { position: relative; inset: auto; width: 100%; min-height: 58svh; }
            .module-art { aspect-ratio: 1939 / 811; height: auto; min-height: 0; }
        }
    </style>
</head>
<body class="site-home module-body" data-module-page>
@include('partials.public-header')
<main class="module-page">
    <section class="module-copy" aria-labelledby="module-title">
        <p class="eyebrow"><i class="ti ti-{{ $moduleIcons[$slug] }}" aria-hidden="true"></i> {{ $module['eyebrow'] }}</p>
        <h1 id="module-title">{{ $module['title'] }}</h1>
        <p>{{ $module['description'] }}</p>
        <div class="module-actions" aria-label="Navigasi modul">
            <a class="primary module-transition-link" href="{{ url('/'.$module['next']) }}">Lanjut ke {{ $modules[$module['next']]['label'] }} <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
            <a class="secondary module-transition-link" href="{{ url('/'.$previousSlug) }}"><i class="ti ti-arrow-left" aria-hidden="true"></i> {{ $modules[$previousSlug]['label'] }}</a>
        </div>
    </section>
    <figure class="module-art">
        <img src="{{ asset('images/landing/modules/'.$slug.'.jpg') }}" alt="Ilustrasi ruang kerja {{ $module['label'] }} di pesantren.online" width="1939" height="811" fetchpriority="high" decoding="async">
        <figcaption class="sr-only">{{ $module['label'] }}</figcaption>
    </figure>
    <nav class="module-nav" aria-label="Navigasi modul"><a class="module-map-link" href="{{ route('home') }}"><i class="ti ti-map-2" aria-hidden="true"></i> Kembali ke peta gedung</a><span class="module-progress" aria-label="Modul {{ $moduleIndex + 1 }} dari {{ count($moduleKeys) }}"><span style="width: {{ $progress }}%"></span></span><span class="module-counter">{{ str_pad($moduleIndex + 1, 2, '0', STR_PAD_LEFT) }} / {{ str_pad(count($moduleKeys), 2, '0', STR_PAD_LEFT) }}</span></nav>
</main>
<section class="module-sections" aria-label="Informasi {{ $module['label'] }}">
    <nav class="module-switcher" aria-label="Modul lain">
        @foreach($moduleKeys as $key)
            <a href="{{ url('/'.$key) }}" @if($key === $slug) aria-current="page" @endif>{{ $modules[$key]['label'] }}</a>
        @endforeach
    </nav>
    <section class="module-detail" aria-labelledby="module-detail-title">
        <div class="module-icon-panel">
            <div class="module-icon"><i class="ti ti-{{ $moduleIcons[$slug] }}" aria-hidden="true"></i></div>
            <p class="eyebrow">{{ $module['label'] }}</p>
        </div>
        <div>
            <h2 id="module-detail-title">{{ $module['detail'] }}</h2>
            <p>{{ $module['description'] }}</p>
            <ul class="module-features">
                @foreach($module['features'] as $feature)<li>{{ $feature }}</li>@endforeach
            </ul>
        </div>
    </section>
</section>
@include('partials.public-footer')
<script>
(() => { document.querySelectorAll('a[href]').forEach((a)=>a.addEventListener('click',(e)=>{if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target==='_blank')return;}))})();
</script>
</body>
</html>
