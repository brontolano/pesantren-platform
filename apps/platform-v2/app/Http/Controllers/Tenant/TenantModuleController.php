<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ModuleCatalogItem;
use App\Models\TenantModuleEntitlement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantModuleController extends Controller
{
    public function catalog(): View
    {
        $organization = app('current-organization');
        $modules = ModuleCatalogItem::query()
            ->with(['entitlements' => fn ($query) => $query->where('organization_id', $organization->getKey())])
            ->orderBy('name')
            ->get();

        return view('tenant.modules.catalog', compact('organization', 'modules'));
    }

    public function show(string $moduleKey, Request $request): View
    {
        $organization = app('current-organization');
        $module = ModuleCatalogItem::query()->where('key', $moduleKey)->first();
        abort_unless($module && $module->available && $module->implemented, 404, 'Modul ini belum tersedia.');

        $enabled = TenantModuleEntitlement::query()
            ->where('organization_id', $organization->id)
            ->where('module_catalog_item_id', $module->id)
            ->exists();
        abort_unless($enabled, 404, 'Modul ini belum diaktifkan untuk organisasi Anda.');

        if ($module->key === 'identity') {
            return view('tenant.module-identity', ['organization' => $organization, 'module' => $module]);
        }

        abort(404, 'Modul ini belum tersedia.');
    }
}
