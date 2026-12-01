@extends('layouts.app')
@section('title', 'Kotak masuk')
@section('panelType', 'tenant')
@section('content')
<x-pesantren-ui::page-header title="Kotak masuk platform" description="Informasi resmi untuk {{ $organization->name }}. Yang belum dibaca: {{ $newCount }}.">
    <x-slot:actions>@if($archived)<a class="pu-button pu-button--secondary" href="{{ route('tenant.announcements.index') }}">Kotak masuk</a>@else<a class="pu-button pu-button--secondary" href="{{ route('tenant.announcements.index', ['archived' => 1]) }}">Buka arsip</a>@endif</x-slot:actions>
</x-pesantren-ui::page-header>
<x-pesantren-ui::card aria-labelledby="tenant-announcements-title">
    <x-slot:header><h2 id="tenant-announcements-title">{{ $archived ? 'Arsip Anda' : 'Pengumuman yang berlaku' }}</h2></x-slot:header>
    @if($announcements->isEmpty())
        <x-pesantren-ui::empty-state title="Belum ada pengumuman" description="{{ $archived ? 'Pengumuman yang Anda arsipkan akan muncul di sini.' : 'Informasi baru dari platform akan muncul di sini.' }}" icon="mail" />
    @else
        <ul class="tenant-announcement-list">
            @foreach($announcements as $announcement)
                @php($receipt = $announcement->receipts->first())
                <li class="{{ $announcement->urgency === 'mendesak' ? 'tenant-announcement--urgent' : '' }}"><a href="{{ route('tenant.announcements.show', $announcement) }}"><span class="tenant-announcement__top"><strong>{{ $announcement->title }}</strong>@if(! $receipt?->read_at)<span class="pu-badge">Baru</span>@endif</span><span>{{ ['informasi'=>'Informasi','teknis'=>'Teknis','pemeliharaan'=>'Pemeliharaan'][$announcement->category] ?? $announcement->category }} · {{ ['normal'=>'Normal','penting'=>'Penting','mendesak'=>'Mendesak'][$announcement->urgency] ?? $announcement->urgency }}</span><small>Berlaku sejak {{ $announcement->starts_at->format('d M Y H:i') }}</small></a></li>
            @endforeach
        </ul>
        <div class="pagination"><span>Halaman {{ $announcements->currentPage() }} dari {{ max(1, $announcements->lastPage()) }}</span><div class="pagination-links">{{ $announcements->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection
