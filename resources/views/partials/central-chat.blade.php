@php($centralChatFullPage = $centralChatFullPage ?? false)
@if (config('ai.central_chat.enabled', false) && \App\Support\CentralChatPublicAccess::allows(request()) && ($renderCentralChat ?? true))
    <div
        class="central-chat{{ $centralChatFullPage ? ' central-chat--full-page' : '' }}"
        data-central-chat
        data-full-page="{{ $centralChatFullPage ? 'true' : 'false' }}"
        data-session-url="{{ route('public.chat.central.session') }}"
        data-handoff-issue-url="{{ route('public.chat.central.handoff.issue') }}"
        data-handoff-accept-url="{{ route('public.chat.central.handoff.accept') }}"
        data-demo-url="{{ config('demo.public_url') }}"
        data-demo-handoff-enabled="{{ config('demo.public_chat_handoff_enabled', false) ? 'true' : 'false' }}"
        data-status-url="{{ route('public.chat.central.status') }}"
        data-message-url="{{ route('public.chat.central.message') }}"
        data-handoff-url="{{ route('public.chat.central.handoff') }}"
        data-greeting="{{ config('ai.central_chat.greeting') }}"
        data-csrf="{{ csrf_token() }}"
    >
        @if (! $centralChatFullPage)
            <button class="central-chat-toggle" type="button" data-chat-toggle aria-expanded="false" aria-controls="central-chat-panel">
                <span class="central-chat-toggle-mascot-wrap" aria-hidden="true">
                    <img class="central-chat-toggle-mascot" src="{{ asset('assets/brand/mascot-ai.png') }}" alt="" width="32" height="32">
                    <span class="central-chat-toggle-dot"></span>
                </span>
                <span>Tanya AI</span>
                <span class="central-chat-unread" data-chat-unread hidden>0</span>
            </button>
        @endif
        <section class="central-chat-panel" id="central-chat-panel" data-chat-panel @if (! $centralChatFullPage) hidden @endif role="{{ $centralChatFullPage ? 'region' : 'dialog' }}" aria-modal="false" aria-labelledby="central-chat-title">
            <header class="central-chat-panel-header">
                <div class="central-chat-identity">
                    <div>
                        <p class="central-chat-eyebrow">Pesantren.online</p>
                        <h2 id="central-chat-title">Tanya tentang platform</h2>
                        <span class="central-chat-mascot-status" role="status" aria-live="polite">
                            <span class="central-chat-status-dot" data-chat-status-dot aria-hidden="true"></span>
                            <span data-chat-mascot-status>Siap membantu</span>
                        </span>
                    </div>
                </div>
                <div class="central-chat-header-actions">
                    <button class="central-chat-motion-toggle" type="button" data-chat-motion-toggle aria-pressed="false">Kurangi gerak</button>
                    @if (! $centralChatFullPage)
                        <button class="central-chat-close" type="button" data-chat-close aria-label="Tutup chat">×</button>
                    @endif
                </div>
            </header>
            <p class="central-chat-boundary">Jawaban berasal dari pengetahuan publik platform. Jangan kirim data santri atau rahasia lembaga. @if (! $centralChatFullPage)<a href="{{ route('public.chat.central.full') }}">Buka halaman penuh</a>@endif</p>
            <nav class="central-chat-quick-actions" aria-label="Pilihan bantuan">
                <a class="central-chat-cta central-chat-cta-primary" href="{{ route('public.register') }}">Konsultasikan kebutuhan</a>
                <button class="central-chat-cta central-chat-cta-secondary" type="button" data-chat-continue>Lanjut bersama AI</button>
            </nav>
            <div class="central-chat-messages" data-chat-messages aria-live="polite" aria-label="Percakapan">
                <div class="central-chat-typing" data-chat-typing hidden role="status" aria-live="polite">
                    <span class="central-chat-typing-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span>Khadim sedang menyiapkan jawaban</span>
                </div>
            </div>
            <div class="khadim-path">
                <div class="central-chat-mascot-stage">
                    @if (! $centralChatFullPage)
                        <button type="button" class="central-chat-mascot-bubble" data-chat-bubble aria-controls="central-chat-panel">
                            Ada yang ingin ditanyakan?
                        </button>
                    @endif
                    <button type="button" class="central-chat-mascot-shell" data-chat-mascot aria-label="Sapa Khadim" aria-describedby="central-chat-mascot-help" title="Seret atau gunakan tombol panah untuk memindahkan. Home untuk kembali ke kiri bawah.">
                        <img class="central-chat-mascot" src="{{ asset('assets/brand/mascot-ai.png') }}" alt="" draggable="false" width="64" height="64">
                        <span class="central-chat-mascot-orbit" aria-hidden="true">✦</span>
                    </button>
                </div>
            </div>
            <p id="central-chat-mascot-help" class="sr-only">Khadim dapat diseret dengan mouse atau sentuhan. Gunakan tombol panah untuk memindahkan dan Home untuk mengembalikannya ke kiri bawah. Gerak otomatis dapat dimatikan dari tombol Kurangi gerak.</p>
            <p class="central-chat-error" data-chat-error role="alert" hidden></p>
            <form class="central-chat-form" data-chat-form>
                <label class="sr-only" for="central-chat-input">Tulis pertanyaan</label>
                <textarea id="central-chat-input" data-chat-input rows="2" maxlength="2000" placeholder="Tulis pertanyaan…" required></textarea>
                <small class="chat-processing-note">Dengan mengirim pesan atau meminta petugas, Anda menyetujui pemrosesan percakapan oleh AI dan tim layanan.</small>
                <div class="central-chat-actions">
                    <button class="central-chat-human" type="button" data-chat-handoff>Hubungi petugas</button>
                    <button class="central-chat-send" data-chat-send type="submit">Kirim</button>
                </div>
            </form>
        </section>
    </div>
    @vite('resources/js/central-chat.js')
@endif
