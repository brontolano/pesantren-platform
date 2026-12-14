<!doctype html>
<html lang="id">
<head>
    @include('partials.favicon')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aktivasi ruang kerja — pesantren.online</title>
    @vite(['resources/css/public-home.css'])
    <style>
        .activation-page{max-width:680px;margin:auto;padding:48px 20px 80px}
        .activation-page h1{font-size:clamp(2.4rem,7vw,4.4rem);line-height:1;margin:28px 0 12px}
        .activation-page p{color:var(--muted)}
        .activation-page .notice{padding:16px;background:var(--cream);border-left:4px solid var(--emerald);margin:20px 0}
        .activation-page .btn{margin-top:14px;background:var(--emerald);color:#fff;border:0;padding:13px 18px;font-weight:800;border-radius:10px;cursor:pointer}
        .activation-page a{color:var(--emerald)}
    </style>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke isi utama</a>
    <main id="konten" class="activation-page" tabindex="-1">
        <p><a href="{{ route('home') }}">← pesantren.online</a></p>
        @php($status = session('activation_status', $state['status']))
        @if($status === 'valid')
            <p>Aktivasi ruang kerja</p>
            <h1>{{ $state['lead']?->organization ?? 'Lembaga Anda' }}</h1>
            <p>Pengajuan Anda telah diterima. Klik tombol berikut untuk membuat ruang kerja bersih dan akun Superadmin Mitra.</p>
            <div class="notice">Tautan ini hanya dapat dipakai sampai {{ optional($state['token']?->expires_at)->translatedFormat('d F Y H:i') }}.</div>
            <form method="post" action="{{ route('public.activation.activate') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button class="btn" type="submit">Aktifkan ruang kerja</button>
            </form>
        @elseif($status === 'active')
            <p>Aktivasi selesai</p>
            <h1>Ruang kerja siap.</h1>
            <div class="notice">Akun {{ $state['lead']?->email ?? 'pemilik lembaga' }} sudah aktif. Masuk melalui domain ruang kerja yang diberikan oleh pesantren.online.</div>
            @if($workspaceLoginUrl)
                <a class="btn" href="{{ $workspaceLoginUrl }}">Masuk ke ruang kerja</a>
            @else
                <a class="btn" href="{{ route('home') }}">Kembali ke pesantren.online</a>
            @endif
        @elseif($status === 'expired')
            <p>Tautan kedaluwarsa</p>
            <h1>Minta tautan baru.</h1>
            <p>Tautan ini sudah lewat masa berlaku. Kirim ulang untuk membuat tautan terbaru; tautan lama tidak akan dapat digunakan lagi.</p>
            <form method="post" action="{{ route('public.activation.resend') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button class="btn" type="submit">Kirim tautan baru</button>
            </form>
        @elseif($status === 'replaced')
            <p>Tautan diganti</p>
            <h1>Gunakan email terbaru.</h1>
            <div class="notice">Tautan ini sudah tidak berlaku karena tautan aktivasi yang lebih baru telah diterbitkan.</div>
        @elseif($status === 'email_conflict')
            <p>Aktivasi memerlukan pemeriksaan</p>
            <h1>Email sudah digunakan.</h1>
            <div class="notice">Email ini sudah terhubung ke akun lain. Hubungi tim pesantren.online dengan nomor referensi pengajuan agar kepemilikan akun dapat dikonfirmasi.</div>
        @else
            <p>Tautan tidak dapat digunakan.</p>
            <h1>Aktivasi tidak ditemukan.</h1>
            <p>Periksa kembali tautan dari email terbaru atau hubungi tim pesantren.online dengan nomor referensi pengajuan.</p>
        @endif
    </main>
</body>
</html>
