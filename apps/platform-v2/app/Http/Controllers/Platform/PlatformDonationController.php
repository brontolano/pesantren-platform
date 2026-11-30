<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\DonationBankAccount;
use App\Models\DonationRequest;
use App\Models\Organization;
use App\Services\Platform\DonationSettingsService;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlatformDonationController extends Controller
{
    public function index(Request $request, DonationSettingsService $settingsService): View
    {
        $operator = $request->user('platform');
        $canManageDonations = $operator->hasPlatformPermission('donations.manage');
        $canConfigureDonations = $operator->hasPlatformPermission('donations.configure');
        $bankAccountColumns = ['id', 'bank_name', 'is_active', 'sort_order'];

        if ($canConfigureDonations) {
            $bankAccountColumns = [...$bankAccountColumns, 'account_name', 'account_number', 'logo_path', 'instructions'];
        }

        $bankAccounts = DonationBankAccount::query()
            ->select($bankAccountColumns)
            ->orderBy('sort_order')
            ->orderBy('bank_name')
            ->get();
        $filters = $request->validate(['organization_search' => ['nullable', 'string', 'max:120']]);
        $organizationSearch = trim((string) ($filters['organization_search'] ?? ''));
        $organizations = collect();

        if ($canManageDonations && $bankAccounts->contains('is_active', true)) {
            $organizations = Organization::query()
                ->where('setup_state', 'ready')
                ->where('service_state', 'active')
                ->when($organizationSearch !== '', function ($query) use ($organizationSearch): void {
                    $query->where(function ($query) use ($organizationSearch): void {
                        $query->where('name', 'like', '%'.$organizationSearch.'%')
                            ->orWhere('canonical_domain', 'like', '%'.$organizationSearch.'%');
                    });
                })
                ->orderBy('name')
                ->paginate(20, ['id', 'name'], 'organization_page')
                ->withQueryString();
        }

        return view('platform.subscriptions', [
            'bankAccounts' => $bankAccounts,
            'settings' => $settingsService->current(),
            'organizations' => $organizations,
            'organizationSearch' => $organizationSearch,
            'requests' => DonationRequest::query()->with('organization')->latest()->paginate(20),
            'summary' => [
                'pending' => DonationRequest::query()->whereIn('status', ['pending', 'reported'])->count(),
                'confirmed' => DonationRequest::query()->where('status', 'confirmed')->count(),
            ],
            'canManageDonations' => $canManageDonations,
            'canConfigureDonations' => $canConfigureDonations,
        ]);
    }

    public function updateSettings(Request $request, DonationSettingsService $settingsService, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'automatic_requests_enabled' => ['required', 'boolean'],
            'cadence_months' => ['required', 'integer', 'in:1,3,6,12'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);
        abort_if((bool) $data['automatic_requests_enabled'] && ! DonationBankAccount::query()->where('is_active', true)->exists(), 409, 'Aktifkan setidaknya satu rekening donasi sebelum menjadwalkan permintaan.');
        $settingsService->update([
            'automatic_requests_enabled' => (bool) $data['automatic_requests_enabled'],
            'cadence_months' => (int) $data['cadence_months'],
            'message' => filled($data['message'] ?? null) ? trim($data['message']) : null,
        ], $request->user('platform'), $audit);

        return back()->with('success', 'Pengaturan permintaan donasi diperbarui. Permintaan bersifat sukarela dan tidak mengubah akses layanan.');
    }

    public function storeBankAccount(Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'min:2', 'max:100'],
            'account_name' => ['required', 'string', 'min:2', 'max:150'],
            'account_number' => ['required', 'string', 'min:4', 'max:64', 'regex:/^[0-9 -]+$/'],
            'instructions' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ]);
        $operator = $request->user('platform');
        $logoPath = $request->file('logo')?->storePublicly('donation-banks', 'public');
        try {
            $account = DB::connection('central')->transaction(function () use ($data, $operator, $logoPath, $audit): DonationBankAccount {
                $account = DonationBankAccount::query()->create([
                    'bank_name' => trim($data['bank_name']),
                    'account_name' => trim($data['account_name']),
                    'account_number' => preg_replace('/\s+/', '', $data['account_number']),
                    'instructions' => filled($data['instructions'] ?? null) ? trim($data['instructions']) : null,
                    'sort_order' => (int) ($data['sort_order'] ?? 0),
                    'is_active' => true,
                    'logo_path' => $logoPath,
                    'created_by' => $operator->getKey(),
                    'updated_by' => $operator->getKey(),
                ]);
                $audit->record('donation.bank_account_created', null, ['bank_name' => $account->bank_name, 'is_active' => true], DonationBankAccount::class, $account->getKey(), $operator);

                return $account;
            });
        } catch (\Throwable $exception) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            throw $exception;
        }

        return back()->with('success', 'Rekening donasi ditambahkan. Pastikan nama pemilik dan nomor rekening diperiksa sebelum ditampilkan.');
    }

    public function updateBankAccount(DonationBankAccount $bankAccount, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'min:2', 'max:100'],
            'account_name' => ['required', 'string', 'min:2', 'max:150'],
            'account_number' => ['required', 'string', 'min:4', 'max:64', 'regex:/^[0-9 -]+$/'],
            'instructions' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['required', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ]);
        $operator = $request->user('platform');
        $oldLogo = $bankAccount->logo_path;
        $newLogo = $request->file('logo')?->storePublicly('donation-banks', 'public');
        try {
            $bankAccount = DB::connection('central')->transaction(function () use ($bankAccount, $data, $operator, $newLogo, $audit): DonationBankAccount {
                $locked = DonationBankAccount::query()->lockForUpdate()->findOrFail($bankAccount->getKey());
                $before = ['bank_name' => $locked->bank_name, 'is_active' => $locked->is_active];
                $locked->fill([
                    'bank_name' => trim($data['bank_name']),
                    'account_name' => trim($data['account_name']),
                    'account_number' => preg_replace('/\s+/', '', $data['account_number']),
                    'instructions' => filled($data['instructions'] ?? null) ? trim($data['instructions']) : null,
                    'sort_order' => (int) $data['sort_order'],
                    'is_active' => (bool) $data['is_active'],
                    'updated_by' => $operator->getKey(),
                ]);
                if ($newLogo) {
                    $locked->logo_path = $newLogo;
                }
                $locked->save();
                $audit->record('donation.bank_account_updated', null, [
                    'from' => $before,
                    'to' => ['bank_name' => $locked->bank_name, 'is_active' => $locked->is_active],
                ], DonationBankAccount::class, $locked->getKey(), $operator);

                return $locked;
            });
        } catch (\Throwable $exception) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }
            throw $exception;
        }
        if ($newLogo && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        return back()->with('success', 'Rekening donasi diperbarui.');
    }

    public function createRequest(Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:central.organizations,id'],
            'suggested_amount' => ['nullable', 'integer', 'min:1000', 'max:1000000000000'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);
        $organization = Organization::query()
            ->whereKey($data['organization_id'])
            ->where('setup_state', 'ready')
            ->where('service_state', 'active')
            ->firstOrFail();
        abort_unless(DonationBankAccount::query()->where('is_active', true)->exists(), 409, 'Tambahkan rekening donasi aktif sebelum membuat permintaan.');
        $operator = $request->user('platform');
        DB::connection('central')->transaction(function () use ($organization, $data, $operator, $audit): void {
            $donationRequest = DonationRequest::query()->create([
                'organization_id' => $organization->getKey(),
                'request_code' => 'DN-'.now()->format('ym').'-'.Str::upper(Str::random(6)),
                'source' => 'manual',
                'suggested_amount' => $data['suggested_amount'] ?? null,
                'status' => 'pending',
                'message' => filled($data['message'] ?? null) ? trim($data['message']) : null,
                'requested_by' => $operator->getKey(),
            ]);
            $audit->record('donation.request_created', $organization->getKey(), [
                'request_code' => $donationRequest->request_code,
                'source' => 'manual',
                'suggested_amount' => $donationRequest->suggested_amount,
            ], DonationRequest::class, $donationRequest->getKey(), $operator);
        });

        return back()->with('success', 'Permintaan donasi sukarela dibuat. Layanan pesantren tidak berubah jika permintaan ini tidak dibayar.');
    }

    public function confirmDonation(DonationRequest $donationRequest, Request $request, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate(['confirmed_amount' => ['required', 'integer', 'min:1', 'max:1000000000000']]);
        abort_unless(in_array($donationRequest->status, ['pending', 'reported'], true), 409, 'Permintaan ini sudah diproses.');
        $operator = $request->user('platform');
        $organizationId = $donationRequest->organization_id;
        DB::connection('central')->transaction(function () use ($donationRequest, $data, $operator, $audit, $organizationId): void {
            $locked = DonationRequest::query()->lockForUpdate()->findOrFail($donationRequest->getKey());
            abort_unless(in_array($locked->status, ['pending', 'reported'], true), 409, 'Permintaan ini sudah diproses.');
            $requestCreatorId = AuditEvent::query()
                ->where('event', 'donation.request_created')
                ->where('subject_type', DonationRequest::class)
                ->where('subject_id', (string) $locked->getKey())
                ->where('actor_type', 'platform_operator')
                ->value('actor_id');
            $sameRequester = (int) $locked->requested_by === (int) $operator->getKey()
                || ($requestCreatorId !== null && (int) $requestCreatorId === (int) $operator->getKey());
            abort_unless(! $sameRequester, 403, 'Operator yang membuat permintaan tidak dapat mengonfirmasi transfernya sendiri. Minta operator lain memeriksa mutasi.');
            $previous = $locked->status;
            $locked->forceFill([
                'status' => 'confirmed',
                'confirmed_amount' => (int) $data['confirmed_amount'],
                'confirmed_at' => now(),
                'confirmed_by' => $operator->getKey(),
            ])->save();
            $audit->record('donation.confirmed_manually', $organizationId, [
                'request_code' => $locked->request_code,
                'previous_status' => $previous,
                'confirmed_amount' => (int) $data['confirmed_amount'],
            ], DonationRequest::class, $locked->getKey(), $operator);
        });

        return back()->with('success', 'Donasi ditandai diterima setelah pemeriksaan manual.');
    }
}
