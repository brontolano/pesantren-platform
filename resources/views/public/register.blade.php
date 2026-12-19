<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konsultasikan kebutuhan · pesantren.online</title>
    <meta name="description" content="Ceritakan kebutuhan lembaga Anda kepada tim pesantren.online.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('public.register') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('public.register') }}">
    <meta property="og:title" content="Konsultasikan kebutuhan · pesantren.online">
    <meta property="og:description" content="Ceritakan kebutuhan lembaga Anda kepada tim pesantren.online.">
    @include('partials.public-structured-data', ['name' => 'Konsultasikan kebutuhan · pesantren.online', 'description' => 'Ceritakan kebutuhan lembaga Anda kepada tim pesantren.online.', 'url' => route('public.register')])
    @vite(['resources/css/public-home.css'])
    <style>
        .register-page{max-width:1040px;margin:auto;padding:clamp(48px,7vw,84px) 20px 80px}
        .register-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(260px,.75fr);gap:28px;align-items:start;margin-top:28px}
        .register-card{padding:clamp(22px,4vw,34px);background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:0 12px 35px rgba(16,42,34,.05)}
        .register-aside{padding:24px;background:var(--cream);border:1px solid var(--line);border-radius:20px}
        .register-aside h2{margin:0 0 12px;font-family:var(--display);font-size:1.15rem;color:var(--deep-teal)}
        .register-aside ol{margin:0;padding-left:18px;color:var(--muted);display:grid;gap:10px}
        .register-aside .register-safety{margin-top:18px;padding:12px 14px;border-left:3px solid var(--gold);background:var(--paper);border-radius:8px;font-size:.9rem;color:var(--ink)}
        .register-page h1{font-size:clamp(2.3rem,5.4vw,4rem);line-height:1.02;letter-spacing:-.04em;margin:14px 0 12px}
        .register-page p{color:var(--muted)}
        .register-page label{display:block;font-weight:700;margin-top:16px}
        .register-page input,.register-page select,.register-page textarea{width:100%;padding:12px;margin-top:6px;box-sizing:border-box;font:inherit;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--ink)}
        .register-page input[aria-invalid="true"],.register-page select[aria-invalid="true"],.register-page textarea[aria-invalid="true"]{border-color:#a33030}
        .register-page input:focus-visible,.register-page select:focus-visible,.register-page textarea:focus-visible,.register-page .btn:focus-visible{outline:3px solid var(--emerald);outline-offset:2px}
        .register-page textarea{min-height:120px}
        .register-page .field-error{display:block;margin-top:6px;color:#a33030;font-size:.88rem;font-weight:600}
        .register-page .check{display:flex;gap:10px;align-items:flex-start;font-weight:400;margin-top:18px;min-height:24px;align-items:center}
        .register-page .check input{width:24px;min-width:24px;height:24px;min-height:24px;margin-top:0;flex:0 0 auto}
        .register-page .btn{margin-top:22px;background:var(--emerald);color:#fff;border:0;padding:13px 20px;font-weight:800;border-radius:10px;cursor:pointer}
        .register-page .btn:hover{background:var(--deep-teal)}
        .register-page .notice{padding:18px 20px;background:var(--cream);border-left:4px solid var(--emerald);border-radius:12px}
        .register-page .error-summary{padding:14px 16px;background:#fff2f2;border:1px solid #f0b8b8;border-radius:12px;color:#7f1d1d;margin-bottom:12px}
        .register-page .error-summary ul{margin:8px 0 0;padding-left:18px}
        .register-page a{color:var(--emerald)}
        .register-page .consent-privacy-note{margin:8px 0 0 34px;font-size:.9rem}
        .register-page > p:first-child a{display:inline-flex;min-height:24px;align-items:center;font-weight:700}
        @media(max-width:860px){.register-grid{grid-template-columns:1fr}}
    </style>
</head>
<body class="public-register-page site-public">
    <a class="skip-link" href="#konten">Lewati ke isi utama</a>
    @include('partials.public-header', ['renderCentralChat' => false])
    <main id="konten" class="register-page" tabindex="-1">
        <p><a href="{{ route('home') }}">← pesantren.online</a></p>
        <p class="eyebrow">Konsultasi awal</p>
        <h1>Konsultasikan kebutuhan</h1>
        <p>Ceritakan konteks awal lembaga Anda. Tim kami meninjau permohonan lalu menghubungi Anda untuk memetakan prioritas dan urutan langkahnya.</p>

        @if(session('reference'))
            <div class="notice" role="status">
                <strong>Permohonan diterima.</strong><br>
                Nomor referensi: <strong>{{ session('reference') }}</strong>
                <p>
                    Langkah berikutnya: tim akan meninjau permohonan Anda. Bila ingin menindaklanjuti,
                    kirim nomor referensi ini melalui
                    <a href="https://wa.me/628557271197?text={{ rawurlencode('Halo pesantren.online, saya ingin menindaklanjuti permohonan '.session('reference')) }}" target="_blank" rel="noopener">WhatsApp tim</a>
                    atau
                    <a href="mailto:admin@brontolano.com?subject={{ rawurlencode('Tindak lanjut permohonan '.session('reference')) }}">email</a>.
                </p>
            </div>
        @else
            <div class="register-grid">
                <div class="register-card">
                    @if(isset($errors) && $errors->any())
                        <div class="error-summary" role="alert">
                            <strong>Periksa kembali isian formulir:</strong>
                            <ul>
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @php
                        $institutionOptions = ['Pesantren', 'Madrasah', 'Sekolah', 'Majelis taklim', 'Komunitas Islam', 'Yayasan', 'LAZIS', 'KBIHU', 'Lembaga sosial', 'Lainnya'];
                    @endphp
                    <form method="post" action="{{ route('public.register.store') }}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                        <input type="hidden" name="source" value="website">
                        <div style="position:absolute;left:-10000px" aria-hidden="true">
                            <label for="register-website">Website</label>
                            <input id="register-website" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <label for="register-organization">Nama lembaga</label>
                        <input id="register-organization" name="organization" value="{{ old('organization') }}" required maxlength="180" autocomplete="organization" @error('organization') aria-invalid="true" aria-describedby="err-organization" @enderror>
                        @error('organization')<small id="err-organization" class="field-error">{{ $message }}</small>@enderror

                        <label for="register-institution-type">Jenis lembaga</label>
                        <select id="register-institution-type" name="institution_type" required @error('institution_type') aria-invalid="true" aria-describedby="err-institution-type" @enderror>
                            <option value="">Pilih jenis lembaga</option>
                            @foreach($institutionOptions as $option)
                                <option value="{{ $option }}" @selected(old('institution_type') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('institution_type')<small id="err-institution-type" class="field-error">{{ $message }}</small>@enderror

                        <label for="register-contact-name">Nama kontak</label>
                        <input id="register-contact-name" name="contact_name" value="{{ old('contact_name') }}" required maxlength="120" autocomplete="name" @error('contact_name') aria-invalid="true" aria-describedby="err-contact-name" @enderror>
                        @error('contact_name')<small id="err-contact-name" class="field-error">{{ $message }}</small>@enderror

                        <label for="register-email">Email</label>
                        <input id="register-email" type="email" name="email" value="{{ old('email') }}" required maxlength="180" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="err-email" @enderror>
                        @error('email')<small id="err-email" class="field-error">{{ $message }}</small>@enderror

                        <label for="register-whatsapp">WhatsApp (opsional)</label>
                        <input id="register-whatsapp" type="tel" name="whatsapp" value="{{ old('whatsapp') }}" maxlength="30" autocomplete="tel" placeholder="Contoh: 081234567890" @error('whatsapp') aria-invalid="true" aria-describedby="err-whatsapp" @enderror>
                        @error('whatsapp')<small id="err-whatsapp" class="field-error">{{ $message }}</small>@enderror

                        <label for="register-location">Kabupaten/kota (opsional)</label>
                        <input id="register-location" name="location" value="{{ old('location') }}" maxlength="255" autocomplete="address-level2" @error('location') aria-invalid="true" aria-describedby="err-location" @enderror>
                        @error('location')<small id="err-location" class="field-error">{{ $message }}</small>@enderror

                        <label for="register-need">Kebutuhan utama</label>
                        <textarea id="register-need" name="need" required maxlength="2000" placeholder="Ceritakan proses yang paling ingin dirapikan terlebih dahulu." @error('need') aria-invalid="true" aria-describedby="err-need" @enderror>{{ old('need') }}</textarea>
                        @error('need')<small id="err-need" class="field-error">{{ $message }}</small>@enderror

                        <div class="register-consent">
                            <label class="check" for="register-consent">
                                <input id="register-consent" type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="err-consent" @enderror>
                                <span>Saya setuju tim pesantren.online menggunakan data pada formulir ini untuk meninjau permohonan dan menghubungi saya terkait konsultasi.</span>
                            </label>
                            <p class="consent-privacy-note">Baca <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.</p>
                        </div>
                        @error('consent')<small id="err-consent" class="field-error">{{ $message }}</small>@enderror

                        <button class="btn" type="submit">Kirim permohonan</button>
                    </form>
                </div>
                <aside class="register-aside" aria-label="Alur setelah pengiriman">
                    <h2>Apa yang terjadi setelah dikirim?</h2>
                    <ol>
                        <li>Anda menerima nomor referensi sebagai bukti pencatatan permohonan.</li>
                        <li>Tim meninjau jenis lembaga dan kebutuhan awal yang Anda tulis.</li>
                        <li>Kami menghubungi Anda lewat email atau WhatsApp untuk menjadwalkan diskusi.</li>
                    </ol>
                    <p class="register-safety"><strong>Data minimum:</strong> jangan menuliskan kata sandi, nomor rekening, atau data pribadi santri pada formulir ini.</p>
                </aside>
            </div>
        @endif
    </main>
    @include('partials.public-footer')
    @include('partials.central-chat')
</body>
</html>
