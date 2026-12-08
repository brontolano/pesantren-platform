<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajukan konsultasi — pesantren.online</title>
    <meta name="description" content="Ceritakan kebutuhan lembaga Anda kepada tim pesantren.online.">
    @vite(['resources/css/public-home.css'])
    <style>
        .register-page{max-width:720px;margin:auto;padding:48px 20px 80px}
        .register-page h1{font-size:clamp(2.5rem,7vw,4.8rem);line-height:1;margin:28px 0 12px}
        .register-page p{color:var(--muted)}
        .register-page label{display:block;font-weight:700;margin-top:16px}
        .register-page input,.register-page select,.register-page textarea{width:100%;padding:12px;margin-top:6px;box-sizing:border-box;font:inherit;border:1px solid var(--line);border-radius:10px;background:#fff}
        .register-page textarea{min-height:110px}
        .register-page .check{display:flex;gap:8px;align-items:flex-start;font-weight:400}
        .register-page .check input{width:auto;margin-top:5px}
        .register-page .btn{margin-top:22px;background:var(--emerald);color:#fff;border:0;padding:13px 18px;font-weight:800;border-radius:10px}
        .register-page .notice{padding:14px;background:var(--cream);border-left:4px solid var(--emerald)}
        .register-page a{color:var(--emerald)}
    </style>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke isi utama</a>
    <main id="konten" class="register-page" tabindex="-1">
        <p><a href="/">← pesantren.online</a></p>
        <h1>Ajukan konsultasi</h1>
        <p>Ceritakan kebutuhan lembaga Anda. Tim akan membantu memetakan langkah awal dan ruang kerja yang sesuai.</p>

        @if(session('reference'))
            <div class="notice" role="status">
                <strong>Permohonan diterima.</strong><br>
                Nomor referensi: {{ session('reference') }}
                <p>
                    Langkah berikutnya: tim akan meninjau permohonan Anda. Bila ingin menindaklanjuti,
                    kirim nomor referensi ini melalui
                    <a href="https://wa.me/6285572711197?text={{ rawurlencode('Halo Pesantren.online, saya ingin menindaklanjuti permohonan '.session('reference')) }}" target="_blank" rel="noopener">WhatsApp tim</a>
                    atau
                    <a href="mailto:admin@brontolano.com?subject={{ rawurlencode('Tindak lanjut permohonan '.session('reference')) }}">email</a>.
                </p>
            </div>
        @else
            @if(isset($errors) && $errors->any())
                <div role="alert">
                    <strong>Periksa isian:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('public.register.store') }}">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                <input type="hidden" name="source" value="website">
                <div style="position:absolute;left:-10000px" aria-hidden="true">
                    <label>Website<input name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                <label>Nama lembaga<input name="organization" value="{{ old('organization') }}" required maxlength="180"></label>
                <label>Jenis lembaga<select name="institution_type" required><option value="">Pilih</option><option>Pesantren</option><option>Madrasah</option><option>Sekolah</option><option>Majelis taklim</option><option>Komunitas Islam</option><option>Yayasan</option><option>LAZIS</option><option>KBIHU</option><option>Lembaga sosial</option><option>Lainnya</option></select></label>
                <label>Nama kontak<input name="contact_name" value="{{ old('contact_name') }}" required maxlength="120"></label>
                <label>Email<input type="email" name="email" value="{{ old('email') }}" required maxlength="180"></label>
                <label>WhatsApp<input name="whatsapp" value="{{ old('whatsapp') }}" required maxlength="30"></label>
                <label>Lokasi<input name="location" value="{{ old('location') }}" required maxlength="120"></label>
                <label>Jumlah unit<input type="number" name="unit_count" value="{{ old('unit_count') }}" min="1" max="10000"></label>
                <label>Kebutuhan utama<textarea name="need" required maxlength="2000">{{ old('need') }}</textarea></label>
                <label class="check"><input type="checkbox" name="consent" value="1" required> Saya menyetujui data ini dipakai untuk meninjau permohonan.</label>
                <button class="btn" type="submit">Kirim permohonan</button>
            </form>
        @endif
    </main>
</body>
</html>
