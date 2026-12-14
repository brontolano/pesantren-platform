<div class="space-y-4 text-sm">
    <div class="flex flex-wrap gap-2">
        @foreach ($summary as $status => $count)
            <span class="rounded-full bg-gray-100 px-3 py-1">{{ $status }}: {{ $count }}</span>
        @endforeach
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="text-gray-500">
                <tr>
                    <th class="px-2 py-2">Kanal</th>
                    <th class="px-2 py-2">Penerima</th>
                    <th class="px-2 py-2">Status</th>
                    <th class="px-2 py-2">Keterangan</th>
                    <th class="px-2 py-2">Waktu</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($deliveries as $delivery)
                    <tr class="border-t">
                        <td class="px-2 py-2">{{ $delivery->channel }}</td>
                        <td class="px-2 py-2">{{ $delivery->recipient_key }}</td>
                        <td class="px-2 py-2">{{ $delivery->status }}</td>
                        <td class="px-2 py-2">{{ $delivery->failure_reason ?: '—' }}</td>
                        <td class="px-2 py-2">{{ $delivery->sent_at?->format('d M Y H:i') ?: $delivery->updated_at?->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-2 py-6 text-center text-gray-500">Belum ada hasil pengiriman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
