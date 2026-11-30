@extends('layouts.app')
@section('title', $announcement->title)
@section('panelType', 'tenant')
@section('content')
<x-pesantren-ui::page-header title="{{ $announcement->title }}" description="{{ ['informasi'=>'Informasi','teknis'=>'Pembaruan teknis','pemeliharaan'=>'Pemeliharaan'][$announcement->category] ?? $announcement->category }} · Berlaku {{ $announcement->starts_at->format('d M Y H:i') }}">
    <x-slot:actions><a class="pu-button pu-button--secondary" href="{{ route('tenant.announcements.index') }}">Kembali ke kotak masuk</a></x-slot:actions>
</x-pesantren-ui::page-header>
<x-pesantren-ui::card aria-labelledby="announcement-title">
    @if($announcement->urgency === 'mendesak')<div class="notice notice-warning" role="alert">Pengumuman mendesak. Informasi ini tetap tersedia di kotak masuk hingga masa berlakunya berakhir.</div>@endif
    <div id="announcement-title" class="tenant-announcement-body">{{ $announcement->body }}</div>
    <p class="field-hint">{{ ['normal'=>'Informasi normal','penting'=>'Informasi penting','mendesak'=>'Informasi mendesak'][$announcement->urgency] ?? $announcement->urgency }}@if($announcement->expires_at) · Berakhir {{ $announcement->expires_at->format('d M Y H:i') }}@endif</p>
    @if($announcement->urgency !== 'mendesak')<form method="post" action="{{ route('tenant.announcements.archive', $announcement) }}" class="announcement-archive-form">@csrf<x-pesantren-ui::button type="submit" variant="secondary">Arsipkan pesan ini</x-pesantren-ui::button></form>@endif
</x-pesantren-ui::card>
@endsection
