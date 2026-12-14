<?php

namespace App\Services;

use App\Models\PlatformTenantLocationHistory;
use App\Models\Tenant;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

class PlatformTenantLocationHistoryService
{
    /**
     * Simpan snapshot lokasi hanya bila benar-benar berubah.
     * Riwayat berada di koneksi pusat agar tim platform dapat membacanya dari
     * Detail Mitra, termasuk saat perubahan dilakukan Admin Mitra.
     */
    public function record(Tenant $tenant, ?Authenticatable $actor, string $source): PlatformTenantLocationHistory
    {
        $snapshot = $this->snapshot($tenant);
        $latest = PlatformTenantLocationHistory::query()
            ->where('tenant_id', (string) $tenant->getKey())
            ->latest('changed_at')
            ->latest('id')
            ->first();

        if ($latest !== null && $this->sameLocation($latest, $snapshot)) {
            return $latest;
        }

        return PlatformTenantLocationHistory::query()->create([
            'tenant_id' => (string) $tenant->getKey(),
            'changed_by_user_id' => $actor?->getAuthIdentifier(),
            'actor_name' => $actor?->getAttribute('name'),
            'actor_email' => $actor?->getAttribute('email'),
            'source' => $source,
            'address' => $snapshot['address'],
            'latitude' => $snapshot['latitude'],
            'longitude' => $snapshot['longitude'],
            'changed_at' => now(),
        ]);
    }

    /** @return Collection<int,PlatformTenantLocationHistory> */
    public function history(Tenant $tenant, int $limit = 10): Collection
    {
        return PlatformTenantLocationHistory::query()
            ->where('tenant_id', (string) $tenant->getKey())
            ->latest('changed_at')
            ->latest('id')
            ->limit(max(1, min($limit, 50)))
            ->get();
    }

    /** @return array{address:?string,latitude:?string,longitude:?string} */
    public function snapshot(Tenant $tenant): array
    {
        return [
            'address' => filled($address = $tenant->getAttribute('contact_address') ?? $tenant->getAttribute('address'))
                ? trim((string) $address)
                : null,
            'latitude' => $this->coordinate($tenant->getAttribute('location_latitude'), -90, 90),
            'longitude' => $this->coordinate($tenant->getAttribute('location_longitude'), -180, 180),
        ];
    }

    /** @return array<int,string> */
    public function historyLines(Tenant $tenant, int $limit = 10): array
    {
        return $this->history($tenant, $limit)->map(function (PlatformTenantLocationHistory $item): string {
            $when = $item->changed_at?->format('d M Y, H:i') ?? 'Waktu tidak tersedia';
            $actor = $item->actor_name ?: ($item->actor_email ?: 'Sistem');
            $location = $item->address ?: 'Alamat belum diisi';
            if ($item->latitude !== null && $item->longitude !== null) {
                $location .= sprintf(' (%s, %s)', $item->latitude, $item->longitude);
            }

            return "{$when} · {$actor} · {$this->sourceLabel($item->source)} · {$location}";
        })->values()->all();
    }

    /** @return array{address:?string,latitude:?string,longitude:?string} */
    private function normalize(array $location): array
    {
        return [
            'address' => $location['address'] ?? null,
            'latitude' => $location['latitude'] ?? null,
            'longitude' => $location['longitude'] ?? null,
        ];
    }

    /** @param array{address:?string,latitude:?string,longitude:?string} $snapshot */
    private function sameLocation(PlatformTenantLocationHistory $latest, array $snapshot): bool
    {
        return $this->normalize([
            'address' => $latest->address,
            'latitude' => $latest->latitude,
            'longitude' => $latest->longitude,
        ]) === $this->normalize($snapshot);
    }

    private function coordinate(mixed $value, float $minimum, float $maximum): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;
        if ($number < $minimum || $number > $maximum) {
            return null;
        }

        return number_format($number, 7, '.', '');
    }

    private function sourceLabel(string $source): string
    {
        return match ($source) {
            'activation' => 'Aktivasi lembaga',
            'tenant_admin' => 'Admin Mitra',
            'platform_create' => 'Tim Pusat membuat mitra',
            'platform_edit' => 'Tim Pusat memperbarui mitra',
            default => $source,
        };
    }
}
