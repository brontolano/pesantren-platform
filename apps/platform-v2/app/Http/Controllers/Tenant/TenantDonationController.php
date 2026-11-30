<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\DonationBankAccount;
use App\Models\DonationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantDonationController extends Controller
{
    public function show(): View
    {
        $organization = app('current-organization');

        return view('tenant.donations', [
            'organization' => $organization,
            'bankAccounts' => DonationBankAccount::query()->where('is_active', true)->orderBy('sort_order')->orderBy('bank_name')->get(),
            'requests' => DonationRequest::query()->where('organization_id', $organization->getKey())->latest()->paginate(10),
        ]);
    }

    public function report(DonationRequest $donationRequest, Request $request): RedirectResponse
    {
        $organization = app('current-organization');
        abort_unless((int) $donationRequest->organization_id === (int) $organization->getKey(), 404);
        $data = $request->validate(['reported_amount' => ['required', 'integer', 'min:1', 'max:1000000000000']]);

        DB::connection('central')->transaction(function () use ($donationRequest, $organization, $data, $request): void {
            $locked = DonationRequest::query()->lockForUpdate()->findOrFail($donationRequest->getKey());
            abort_unless((int) $locked->organization_id === (int) $organization->getKey() && $locked->status === 'pending', 409, 'Permintaan ini sudah dilaporkan atau ditutup.');
            $locked->forceFill([
                'reported_amount' => (int) $data['reported_amount'],
                'reported_at' => now(),
                'status' => 'reported',
            ])->save();
            AuditEvent::query()->create([
                'organization_id' => $organization->getKey(),
                'actor_type' => 'tenant_admin',
                'actor_id' => $request->user('tenant')?->getAuthIdentifier(),
                'event' => 'donation.transfer_reported',
                'subject_type' => DonationRequest::class,
                'subject_id' => (string) $locked->getKey(),
                'metadata' => ['request_code' => $locked->request_code, 'reported_amount' => (int) $data['reported_amount']],
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Laporan transfer dikirim dan menunggu pemeriksaan operator. Layanan tetap berjalan seperti biasa.');
    }
}
