@extends('layouts.app')
@section('title', 'Konfigurasi sistem')

@section('content')
<x-pesantren-ui::page-header title="Konfigurasi sistem" description="Kelola informasi dukungan, kontribusi sukarela, dan kesiapan operasional platform." />

<x-pesantren-ui::card aria-labelledby="onboarding-setting-title">
    <x-slot:header><div><h2 id="onboarding-setting-title">Pendaftaran pesantren</h2><p class="field-hint">Kontrol apakah tim dapat membuat draf pesantren baru.</p></div></x-slot:header>
    <div class="setting-row">
        <div><strong>{{ $onboardingEnabled ? 'Penerimaan dibuka' : 'Penerimaan dihentikan sementara' }}</strong><p class="field-hint">{{ $onboardingEnabled ? 'Operator yang berizin dapat membuat draf baru.' : 'Pembuatan draf baru ditolak sampai penerimaan dibuka kembali.' }}</p></div>
        @if($canManage)
            <form method="post" action="{{ route('platform.configuration.onboarding') }}">@csrf @method('PATCH')<input type="hidden" name="enabled" value="{{ $onboardingEnabled ? 0 : 1 }}"><x-pesantren-ui::button type="submit" variant="{{ $onboardingEnabled ? 'secondary' : 'primary' }}">{{ $onboardingEnabled ? 'Hentikan sementara' : 'Buka penerimaan' }}</x-pesantren-ui::button></form>
        @else
            <span class="field-hint">Pengaturan ini hanya dapat diubah oleh operator berizin.</span>
        @endif
    </div>
</x-pesantren-ui::card>

<form method="post" action="{{ route('platform.configuration.operational') }}" class="configuration-form">
    @csrf
    @method('PATCH')

    <x-pesantren-ui::card aria-labelledby="pilot-setting-title">
        <x-slot:header><div><h2 id="pilot-setting-title">Pesantren uji awal</h2><p class="field-hint">Catatan koordinasi pilot. Pengaturan ini tidak membuat akun atau menghubungi pesantren.</p></div></x-slot:header>
        <div class="form-grid">
            <div class="field"><label for="pilot_institution_name">Nama pesantren</label><input class="pu-input" id="pilot_institution_name" name="pilot_institution_name" maxlength="180" value="{{ old('pilot_institution_name', $operationalSettings['pilot_institution_name']) }}" @disabled(! $canManage)></div>
            <div class="field"><label for="pilot_institution_url">Situs pesantren</label><input class="pu-input" id="pilot_institution_url" name="pilot_institution_url" type="url" maxlength="255" value="{{ old('pilot_institution_url', $operationalSettings['pilot_institution_url']) }}" @disabled(! $canManage)></div>
            <div class="field form-grid__wide"><label for="pilot_first_flow">Alur uji pertama</label><input class="pu-input" id="pilot_first_flow" name="pilot_first_flow" maxlength="500" value="{{ old('pilot_first_flow', $operationalSettings['pilot_first_flow']) }}" placeholder="Belum ditentukan" @disabled(! $canManage)><span class="field-hint">Pilot Asy-Syifaa direncanakan meninjau domain, status, kesehatan layanan, dan log yang sudah disaring pada CMS pelanggan. Ini rencana uji, bukan klaim bahwa seluruh fitur telah tersedia.</span></div>
        </div>
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="support-setting-title">
        <x-slot:header><div><h2 id="support-setting-title">Dukungan dan komplain</h2><p class="field-hint">Atur informasi kanal bantuan. Jam layanan bukan janji waktu tanggapan atau penyelesaian.</p></div></x-slot:header>
        <div class="form-grid">
            <div class="field"><label for="support_whatsapp_number">Nomor WhatsApp tim support</label><input class="pu-input" id="support_whatsapp_number" name="support_whatsapp_number" inputmode="numeric" autocomplete="tel" maxlength="20" pattern="[1-9][0-9]{7,19}" value="{{ old('support_whatsapp_number', $operationalSettings['support_whatsapp_number']) }}" placeholder="6281234567890" @disabled(! $canManage)><span class="field-hint">Gunakan kode negara dan angka saja, misalnya 6281234567890. @if(filled($operationalSettings['support_whatsapp_number']))Nomor sudah diatur.@else Nomor belum diatur.@endif</span></div>
            <div class="field"><label for="support_ai_hours">Ketersediaan dukungan AI</label><input class="pu-input" id="support_ai_hours" name="support_ai_hours" maxlength="100" required value="{{ old('support_ai_hours', $operationalSettings['support_ai_hours']) }}" @disabled(! $canManage)></div>
            <div class="field"><label for="support_remote_hours">Ketersediaan teknis jarak jauh</label><input class="pu-input" id="support_remote_hours" name="support_remote_hours" maxlength="100" required value="{{ old('support_remote_hours', $operationalSettings['support_remote_hours']) }}" @disabled(! $canManage)></div>
            <div class="field"><label for="support_onsite_schedule">Pengaturan dukungan onsite</label><input class="pu-input" id="support_onsite_schedule" name="support_onsite_schedule" maxlength="500" value="{{ old('support_onsite_schedule', $operationalSettings['support_onsite_schedule']) }}" placeholder="Dijadwalkan bersama tim" @disabled(! $canManage)><span class="field-hint">Jadwal kunjungan disepakati dengan tim support melalui WhatsApp. Nomor WA belum diatur.</span></div>
        </div>
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="contribution-setting-title">
        <x-slot:header><div><h2 id="contribution-setting-title">Kontribusi sukarela</h2><p class="field-hint">Informasi ini melengkapi rekening pada menu Donasi. Mengisi formulir ini tidak menerbitkan permintaan kontribusi.</p></div></x-slot:header>
        <div class="form-grid">
            <div class="field"><label for="contribution_recipient_name">Nama badan atau pihak penerima</label><input class="pu-input" id="contribution_recipient_name" name="contribution_recipient_name" maxlength="180" value="{{ old('contribution_recipient_name', $operationalSettings['contribution_recipient_name']) }}" placeholder="Belum ditentukan" @disabled(! $canManage)><span class="field-hint">Tentukan penerima resmi sebelum informasi kontribusi ditampilkan kepada pesantren.</span></div>
            <div class="field"><label for="contribution_governance_owner">Penanggung jawab tata kelola dan komplain</label><input class="pu-input" id="contribution_governance_owner" name="contribution_governance_owner" maxlength="180" value="{{ old('contribution_governance_owner', $operationalSettings['contribution_governance_owner']) }}" placeholder="Belum ditentukan" @disabled(! $canManage)></div>
            <div class="field form-grid__wide"><label for="contribution_use">Tujuan kontribusi sukarela</label><textarea class="pu-input" id="contribution_use" name="contribution_use" rows="3" maxlength="500" required @disabled(! $canManage)>{{ old('contribution_use', $operationalSettings['contribution_use']) }}</textarea><span class="field-hint">Kontribusi bersifat sukarela untuk menunjang infrastruktur, sumber daya manusia, dan pengembangan Pesantren.online.</span></div>
            <div class="field form-grid__wide"><p class="field-hint">Kanal komplain yang direncanakan: WhatsApp tim support di atas. Atur nomornya sebelum kanal ini diumumkan. Kontribusi tetap sukarela dan tidak memengaruhi akses layanan.</p></div>
        </div>
    </x-pesantren-ui::card>

    <x-pesantren-ui::card aria-labelledby="data-policy-title">
        <x-slot:header><div><h2 id="data-policy-title">Retensi data dan pemulihan</h2><p class="field-hint">Catat kebijakan pemilik produk dan target operasional; bedakan dari kemampuan yang sudah diuji.</p></div></x-slot:header>
        <div class="form-grid">
            <div class="field form-grid__wide"><label for="data_retention_policy">Kebijakan masa penyimpanan data</label><textarea class="pu-input" id="data_retention_policy" name="data_retention_policy" rows="4" maxlength="2000" placeholder="Belum ditentukan" @disabled(! $canManage)>{{ old('data_retention_policy', $operationalSettings['data_retention_policy']) }}</textarea><span class="field-hint">Retensi berarti berapa lama data disimpan sebelum diarsipkan atau dihapus. Catatan ini belum mengatur penghapusan otomatis.</span></div>
            <div class="field"><label for="incident_handling_target">Target penanganan gangguan</label><input class="pu-input" id="incident_handling_target" name="incident_handling_target" maxlength="500" required value="{{ old('incident_handling_target', $operationalSettings['incident_handling_target']) }}" @disabled(! $canManage)><span class="field-hint">Target pemilik: 1–2 jam saat operasional stabil. Belum menjadi SLA teruji.</span></div>
            <div class="field"><label for="maintenance_window_target">Batas pemeliharaan terencana</label><input class="pu-input" id="maintenance_window_target" name="maintenance_window_target" maxlength="500" required value="{{ old('maintenance_window_target', $operationalSettings['maintenance_window_target']) }}" @disabled(! $canManage)><span class="field-hint">Target pemilik: maksimal 1 hari kerja; perlu divalidasi dengan kemampuan tim.</span></div>
            <div class="field"><label for="rpo_hours">Batas kehilangan data yang dapat diterima (RPO, jam)</label><input class="pu-input" id="rpo_hours" name="rpo_hours" type="number" min="1" max="8760" step="1" value="{{ old('rpo_hours', $operationalSettings['rpo_hours']) }}" placeholder="Belum ditentukan" @disabled(! $canManage)><span class="field-hint">RPO menjawab: berapa banyak data terbaru yang mungkin hilang setelah gangguan?</span></div>
            <div class="field"><label for="rto_hours">Target waktu pemulihan layanan (RTO, jam)</label><input class="pu-input" id="rto_hours" name="rto_hours" type="number" min="1" max="8760" step="1" value="{{ old('rto_hours', $operationalSettings['rto_hours']) }}" placeholder="Belum ditentukan" @disabled(! $canManage)><span class="field-hint">RTO menjawab: berapa lama layanan boleh pulih setelah gangguan?</span></div>
            <div class="field form-grid__wide"><p class="field-hint">Data direncanakan dihapus 1 tahun setelah layanan berakhir. Nilai di atas hanya menyimpan kebijakan/target: belum mengatur penghapusan otomatis, backup, rollback, atau proses pemulihan. RPO tetap belum diputuskan dan seluruh kemampuan harus dibuktikan melalui uji.</p></div>
        </div>
    </x-pesantren-ui::card>

    @if($canManage)
        <div class="configuration-form__actions"><x-pesantren-ui::button type="submit" variant="primary">Simpan pengaturan</x-pesantren-ui::button></div>
    @else
        <p class="field-hint">Anda dapat melihat konfigurasi, tetapi hanya operator dengan izin pengelolaan yang dapat mengubahnya.</p>
    @endif
</form>

<x-pesantren-ui::card aria-labelledby="security-setting-title">
    <x-slot:header><div><h2 id="security-setting-title">Kebijakan akses</h2><p class="field-hint">Ringkasan nilai aman yang dipakai aplikasi.</p></div></x-slot:header>
    <dl class="configuration-facts">
        <div><dt>MFA operator</dt><dd><x-pesantren-ui::badge :tone="$mfaRequired ? 'success' : 'warning'">{{ $mfaRequired ? 'Wajib' : 'Tidak diwajibkan di lingkungan lokal' }}</x-pesantren-ui::badge></dd></div>
        <div><dt>Masa berlaku undangan admin</dt><dd>{{ number_format($invitationTtlMinutes, 0, ',', '.') }} menit</dd></div>
        <div><dt>Secret dan kredensial</dt><dd>Tidak ditampilkan di konsol</dd></div>
    </dl>
    <p class="field-hint">Nilai keamanan dan kredensial runtime dikelola melalui konfigurasi server. Konsol hanya mengubah pengaturan yang tercantum sebagai pilihan aman.</p>
</x-pesantren-ui::card>
@endsection
