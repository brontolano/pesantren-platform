@extends('layouts.app')
@section('title', 'Pengumuman platform')
@section('content')
<x-pesantren-ui::page-header title="Pengumuman platform" description="Sampaikan informasi di kotak masuk tenant. Pengumuman ini tidak mengirim email atau WhatsApp.">
    <x-slot:actions><a class="pu-button pu-button--primary" href="{{ route('platform.announcements.create') }}"><x-pesantren-ui::icon name="plus" /> Buat pengumuman</a></x-slot:actions>
</x-pesantren-ui::page-header>
<x-pesantren-ui::card aria-labelledby="announcement-list-title">
    <x-slot:header><h2 id="announcement-list-title">Riwayat pengumuman</h2></x-slot:header>
    @if($announcements->isEmpty())
        <x-pesantren-ui::empty-state title="Belum ada pengumuman" description="Buat pengumuman setelah memeriksa audiens dan waktu berlakunya." icon="mail" />
    @else
        <x-pesantren-ui::data-table label="Riwayat pengumuman platform">
            <x-slot:desktop><table><caption class="pu-sr-only">Riwayat informasi yang diterbitkan ke kotak masuk tenant</caption><thead><tr><th scope="col">Judul</th><th scope="col">Audiens</th><th scope="col">Kategori</th><th scope="col">Urgensi</th><th scope="col">Mulai berlaku</th><th scope="col">Dibuat oleh</th></tr></thead><tbody>
                @foreach($announcements as $announcement)<tr><td><strong>{{ $announcement->title }}</strong><br><span class="field-hint">{{ ['published'=>'Diterbitkan','scheduled'=>'Terjadwal'][$announcement->state] ?? $announcement->state }}</span></td><td>{{ $announcement->audience === 'all' ? 'Semua pesantren siap' : ($announcement->organization?->name ?? 'Pesantren tidak tersedia') }}</td><td>{{ ['informasi'=>'Informasi','teknis'=>'Teknis','pemeliharaan'=>'Pemeliharaan'][$announcement->category] ?? $announcement->category }}</td><td>{{ ['normal'=>'Normal','penting'=>'Penting','mendesak'=>'Mendesak'][$announcement->urgency] ?? $announcement->urgency }}</td><td>{{ $announcement->starts_at->format('d M Y H:i') }}</td><td>{{ $announcement->createdBy?->name ?? 'Akun operator tidak tersedia' }}</td></tr>@endforeach
            </tbody></table></x-slot:desktop>
            <x-slot:mobile><ul class="pu-data-table__mobile-list">@foreach($announcements as $announcement)<li class="pu-data-table__mobile-card"><strong>{{ $announcement->title }}</strong><span>{{ $announcement->audience === 'all' ? 'Semua pesantren siap' : ($announcement->organization?->name ?? 'Pesantren tidak tersedia') }}</span><span>{{ ['informasi'=>'Informasi','teknis'=>'Teknis','pemeliharaan'=>'Pemeliharaan'][$announcement->category] ?? $announcement->category }} · {{ ['normal'=>'Normal','penting'=>'Penting','mendesak'=>'Mendesak'][$announcement->urgency] ?? $announcement->urgency }}</span><small>Mulai {{ $announcement->starts_at->format('d M Y H:i') }}</small></li>@endforeach</ul></x-slot:mobile>
        </x-pesantren-ui::data-table>
        <div class="pagination"><span>Halaman {{ $announcements->currentPage() }} dari {{ max(1, $announcements->lastPage()) }}</span><div class="pagination-links">{{ $announcements->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection
