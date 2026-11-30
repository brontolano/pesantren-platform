@extends('layouts.app')

@section('title', 'Halaman situs')

@section('content')
<header class="pu-page-header">
    <div class="pu-page-header__copy">
        <h1 class="pu-page-header__title">Halaman situs</h1>
        <p class="pu-page-header__description">Buat halaman informasi yang berdiri sendiri. Draf hanya terlihat oleh admin sampai diterbitkan.</p>
    </div>
    <div class="pu-page-header__actions"><a class="pu-button pu-button--primary" href="{{ route('tenant.site-pages.create') }}"><x-pesantren-ui::icon name="plus" />Buat halaman</a></div>
</header>

<div class="pu-card">
    <div class="pu-card__header">Halaman pesantren</div>
    @if($pages->isEmpty())
        <div class="pu-card__body"><p style="margin:0;color:var(--pu-color-ink-600)">Belum ada halaman tambahan. Mulai dengan halaman seperti Sejarah, Program, atau Kontak.</p></div>
    @else
        <div class="pu-card__body" style="display:grid;gap:.75rem">
            @foreach($pages as $page)
                @php($snapshot = $page->publishedRevision?->snapshot)
                @php($pageStatus = !$snapshot ? ['warning', 'Draf'] : ($page->draft_version > $page->publishedRevision->draft_version ? ['warning', 'Draf berubah'] : ['success', 'Terbit']))
                <a href="{{ route('tenant.site-pages.edit', $page->getKey()) }}" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;padding:1rem;border:1px solid var(--pu-color-border);border-radius:.75rem;color:inherit;text-decoration:none;flex-wrap:wrap">
                    <span><strong>{{ $page->draft_snapshot['title'] ?? $page->slug }}</strong><small style="display:block;color:var(--pu-color-ink-600)">/p/{{ $page->slug }} · {{ ($page->draft_snapshot['show_in_navigation'] ?? false) ? 'Masuk navigasi' : 'Tidak masuk navigasi' }}</small></span>
                    <span class="pu-status pu-status--{{ $pageStatus[0] }}" style="padding:.35rem .65rem">{{ $pageStatus[1] }}</span>
                </a>
            @endforeach
        </div>
        @if($pages->hasPages())<div class="pu-card__footer">{{ $pages->links() }}</div>@endif
    @endif
</div>
@endsection
