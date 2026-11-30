@extends('layouts.app')
@section('title', 'Tiket dukungan')
@section('content')
<x-pesantren-ui::page-header title="Tiket dukungan" description="Kelola laporan kendala tenant. Tidak ada target waktu respons yang ditampilkan sebelum kapasitas support ditetapkan." />
<x-pesantren-ui::card aria-labelledby="support-tickets-title">
    <x-slot:header><div class="dashboard-section-heading"><div><h2 id="support-tickets-title">Antrean tiket</h2><p class="field-hint">Percakapan, catatan internal, dan lampiran dikunci menurut peran.</p></div></div></x-slot:header>
    <form class="filters" method="get" action="{{ route('platform.support.tickets.index') }}">
        <div class="field"><label for="ticket-q">Cari tiket atau pesantren</label><input class="pu-input" id="ticket-q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Nomor tiket, ringkasan, atau nama"></div>
        <div class="field"><label for="ticket-status">Status</label><select class="pu-input" id="ticket-status" name="status"><option value="">Semua status</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Belum selesai</option>@foreach(['open'=>'Baru','in_progress'=>'Ditangani','waiting_on_platform'=>'Menunggu platform','waiting_on_tenant'=>'Menunggu pesantren','resolved'=>'Selesai','closed'=>'Ditutup'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="field"><label for="ticket-priority">Prioritas</label><select class="pu-input" id="ticket-priority" name="priority"><option value="">Semua prioritas</option>@foreach(['urgent'=>'Mendesak','high'=>'Tinggi','normal'=>'Normal','low'=>'Rendah'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['priority'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <x-pesantren-ui::button type="submit" variant="secondary"><x-pesantren-ui::icon name="search" /> Terapkan</x-pesantren-ui::button>
    </form>
    @if($tickets->isEmpty())
        <x-pesantren-ui::empty-state title="Belum ada tiket" description="Tiket baru dari pesantren akan muncul di sini." icon="inbox" />
    @else
        <x-pesantren-ui::data-table label="Daftar tiket dukungan">
            <x-slot:desktop><table><caption class="pu-sr-only">Daftar kasus dukungan pesantren</caption><thead><tr><th scope="col">Tiket</th><th scope="col">Pesantren</th><th scope="col">Status</th><th scope="col">Prioritas</th><th scope="col">Penanggung jawab</th><th scope="col">Pembaruan</th><th scope="col">Tindakan</th></tr></thead><tbody>
                @foreach($tickets as $ticket)<tr><td><strong>{{ $ticket->ticket_code }}</strong><br>{{ $ticket->subject }}</td><td>{{ $ticket->organization->name }}</td><td>{{ ['open'=>'Baru','in_progress'=>'Ditangani','waiting_on_platform'=>'Menunggu platform','waiting_on_tenant'=>'Menunggu pesantren','resolved'=>'Selesai','closed'=>'Ditutup'][$ticket->status] ?? $ticket->status }}</td><td>{{ ['urgent'=>'Mendesak','high'=>'Tinggi','normal'=>'Normal','low'=>'Rendah'][$ticket->priority] ?? $ticket->priority }}</td><td>{{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</td><td>{{ $ticket->updated_at->format('d M Y H:i') }}</td><td><a class="pu-button pu-button--secondary pu-button--sm" href="{{ route('platform.support.tickets.show', $ticket) }}">Buka tiket</a></td></tr>@endforeach
            </tbody></table></x-slot:desktop>
            <x-slot:mobile><ul class="pu-data-table__mobile-list">@foreach($tickets as $ticket)<li class="pu-data-table__mobile-card"><strong>{{ $ticket->subject }}</strong><span>{{ $ticket->ticket_code }} · {{ $ticket->organization->name }}</span><span>{{ ['open'=>'Baru','in_progress'=>'Ditangani','waiting_on_platform'=>'Menunggu platform','waiting_on_tenant'=>'Menunggu pesantren','resolved'=>'Selesai','closed'=>'Ditutup'][$ticket->status] ?? $ticket->status }} · {{ ['urgent'=>'Mendesak','high'=>'Tinggi','normal'=>'Normal','low'=>'Rendah'][$ticket->priority] ?? $ticket->priority }}</span><a class="pu-button pu-button--secondary" href="{{ route('platform.support.tickets.show', $ticket) }}">Buka tiket</a></li>@endforeach</ul></x-slot:mobile>
        </x-pesantren-ui::data-table>
        <div class="pagination"><span>Halaman {{ $tickets->currentPage() }} dari {{ max(1, $tickets->lastPage()) }}</span><div class="pagination-links">{{ $tickets->links() }}</div></div>
    @endif
</x-pesantren-ui::card>
@endsection
