<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API read-only untuk ruang kerja pusat /platform (irisan lokal pertama).
 *
 * Keamanan:
 * - Hanya boleh diakses dari host pusat (`tenancy.central_domains`).
 * - Wajib terautentikasi (`auth:sanctum`) dan berwenang sebagai platform super admin
 *   (`tenant_id === null` dan peran `super_admin`).
 * - Tidak mengembalikan data santri, kredensial, atau rahasia tenant.
 */
class PlatformWorkspaceApiController extends Controller
{
    /** GET /api/platform/me — identitas operator pusat aktif. */
    public function me(Request $request): JsonResponse
    {
        $user = $this->authorizedPlatformUser($request);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
                'scope' => 'platform',
            ],
        ]);
    }

    /** GET /api/platform/summary — ringkasan layanan terukur (TEN-05, SUP-03). */
    public function summary(Request $request): JsonResponse
    {
        $this->authorizedPlatformUser($request);

        $total = Tenant::query()->count();
        $active = Tenant::query()->where('is_active', true)->count();
        $inactive = Tenant::query()->where('is_active', false)->count();
        $withHealthCheck = Tenant::query()->whereNotNull('last_health_check_at')->count();

        return response()->json([
            'ok' => true,
            'data' => [
                'total_tenants' => $total,
                'active_tenants' => $active,
                'inactive_tenants' => $inactive,
                'checked_tenants' => $withHealthCheck,
                'measured_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /** GET /api/platform/tenants — registry tenant terpaginasi (TEN-01). */
    public function tenants(Request $request): JsonResponse
    {
        $this->authorizedPlatformUser($request);

        $validated = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:40'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Tenant::query()->with('domains');

        if (! empty($validated['query'])) {
            $term = trim($validated['query']);
            $query->where(function ($builder) use ($term): void {
                $builder->where('name', 'like', "%{$term}%")
                    ->orWhere('id', 'like', "%{$term}%")
                    ->orWhereHas('domains', function ($domainQuery) use ($term): void {
                        $domainQuery->where('domain', 'like', "%{$term}%");
                    });
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginator = $query->orderBy('name')->paginate($perPage);

        $items = $paginator->getCollection()->map(static fn (Tenant $tenant): array => [
            'id' => (string) $tenant->getTenantKey(),
            'name' => (string) $tenant->name,
            'public_name' => $tenant->public_name,
            'status' => (string) ($tenant->status ?? ($tenant->is_active ? 'active' : 'inactive')),
            'is_active' => (bool) $tenant->is_active,
            'domains' => $tenant->domains->pluck('domain')->values()->all(),
            'last_health_check_at' => $tenant->last_health_check_at?->toIso8601String(),
        ])->values()->all();

        return response()->json([
            'ok' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    private function authorizedPlatformUser(Request $request): User
    {
        abort_unless(
            in_array($request->getHost(), config('tenancy.central_domains', []), true),
            404,
        );

        /** @var User|null $user */
        $user = $request->user();

        abort_unless($user !== null, 401);
        abort_unless($user->isPlatformSuperAdmin(), 403);

        return $user;
    }
}
