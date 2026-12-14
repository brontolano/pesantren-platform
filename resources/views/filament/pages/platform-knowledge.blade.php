<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">Tambah draf knowledge resmi</x-slot>
            <x-slot name="description">Hanya sumber yang disetujui yang dikirim sebagai context Live Chat publik. Knowledge tenant tidak pernah dibaca di sini.</x-slot>

            <form wire:submit="saveDraft" class="space-y-4">
                <div>
                    <label for="draftTitle" class="fi-fo-field-wrp-label">Judul</label>
                    <input id="draftTitle" type="text" wire:model="draftTitle" maxlength="180" class="fi-input w-full" required>
                </div>
                <div>
                    <label for="draftContent" class="fi-fo-field-wrp-label">Isi resmi</label>
                    <textarea id="draftContent" wire:model="draftContent" rows="8" class="fi-input w-full" required></textarea>
                    <p class="mt-1 text-xs text-gray-500">Tulis fakta resmi platform. Jangan masukkan data internal tenant atau data pribadi.</p>
                </div>
                <x-filament::button type="submit" icon="heroicon-o-document-plus">Simpan draf</x-filament::button>
            </form>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Sumber dan status approval</x-slot>
            <x-slot name="description">Approval wajib dilakukan oleh pengguna berbeda dari pembuat draf. Setiap perubahan memiliki audit lifecycle.</x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr>
                            <th class="px-3 py-2">Sumber</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Versi</th>
                            <th class="px-3 py-2">Audit</th>
                            <th class="px-3 py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->sources() as $source)
                            <tr class="border-t border-gray-200 align-top">
                                <td class="px-3 py-3">
                                    <div class="font-medium">{{ $source->title }}</div>
                                    <div class="mt-1 max-w-xl whitespace-pre-line text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($source->content, 240) }}</div>
                                    <dl class="mt-2 space-y-1 text-xs text-gray-500">
                                        <div><dt class="inline font-medium">Owner:</dt> <dd class="inline">{{ $source->createdBy?->name ?: 'Sistem' }}</dd></div>
                                        <div><dt class="inline font-medium">Asal:</dt> <dd class="inline">{{ data_get($source->meta, 'source_type', 'Belum Ada Data') }}</dd></div>
                                        <div><dt class="inline font-medium">Audience:</dt> <dd class="inline">{{ data_get($source->meta, 'audience', 'Belum Ada Data') }}</dd></div>
                                    </dl>
                                    @if ($source->rejection_reason)
                                        <div class="mt-2 text-xs text-danger-600">Alasan: {{ $source->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3">{{ $source->status }}</td>
                                <td class="px-3 py-3">{{ $source->version }}</td>
                                <td class="px-3 py-3">
                                    <div>{{ $source->audits_count }} event</div>
                                    <ol class="mt-2 space-y-1 text-xs text-gray-500">
                                        @foreach ($source->audits as $audit)
                                            <li>
                                                <span class="font-medium">{{ $audit->action }}</span>
                                                @if ($audit->from_status || $audit->to_status)
                                                    <span>({{ $audit->from_status ?: '—' }} → {{ $audit->to_status ?: '—' }})</span>
                                                @endif
                                                <span>· {{ $audit->created_at?->format('d M Y H:i') ?: '—' }}</span>
                                                <span>· {{ $audit->actor?->name ?: 'Sistem' }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if (in_array($source->status, ['draft', 'rejected'], true))
                                            <x-filament::button size="sm" color="gray" wire:click="submitSource({{ $source->id }})">Ajukan</x-filament::button>
                                        @endif
                                        @if ($source->status === 'pending_approval')
                                            <x-filament::button size="sm" wire:click="approveSource({{ $source->id }})">Setujui</x-filament::button>
                                            <x-filament::button size="sm" color="danger" wire:click="rejectSource({{ $source->id }})">Tolak</x-filament::button>
                                        @endif
                                        @if ($source->status === 'approved')
                                            <x-filament::button size="sm" color="gray" wire:click="prepareRevision({{ $source->id }})">Buat revisi</x-filament::button>
                                            <x-filament::button size="sm" color="danger" wire:click="revokeSource({{ $source->id }})">Cabut</x-filament::button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-8 text-center text-gray-500">Belum ada knowledge resmi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($revisionSourceId)
                <div class="mt-6 rounded-xl border border-gray-200 bg-gray-50 p-4">
                    <h3 class="font-semibold">Buat revisi v{{ ($sources()->firstWhere('id', $revisionSourceId)?->version ?? 0) + 1 }}</h3>
                    <p class="mt-1 text-xs text-gray-500">Revisi disimpan sebagai draf dan tidak menggantikan versi publik sampai disetujui.</p>
                    <form wire:submit="saveRevision" class="mt-4 space-y-4">
                        <div>
                            <label for="revisionTitle" class="fi-fo-field-wrp-label">Judul revisi</label>
                            <input id="revisionTitle" type="text" wire:model="revisionTitle" maxlength="180" class="fi-input w-full" required>
                        </div>
                        <div>
                            <label for="revisionContent" class="fi-fo-field-wrp-label">Isi revisi</label>
                            <textarea id="revisionContent" wire:model="revisionContent" rows="8" class="fi-input w-full" required></textarea>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-filament::button type="submit" icon="heroicon-o-document-plus">Simpan revisi sebagai draf</x-filament::button>
                            <x-filament::button type="button" color="gray" wire:click="$set('revisionSourceId', null)">Batal</x-filament::button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="mt-5">
                <label for="rejectionReason" class="fi-fo-field-wrp-label">Alasan penolakan</label>
                <textarea id="rejectionReason" wire:model="rejectionReason" rows="3" class="fi-input w-full" placeholder="Isi sebelum menekan Tolak"></textarea>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
