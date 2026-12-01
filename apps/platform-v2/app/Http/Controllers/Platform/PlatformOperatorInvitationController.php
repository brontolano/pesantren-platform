<?php

namespace App\Http\Controllers\Platform;

use App\Auth\PlatformRole;
use App\Http\Controllers\Controller;
use App\Mail\PlatformOperatorInvitationMail;
use App\Models\PlatformOperator;
use App\Models\PlatformOperatorInvitation;
use App\Services\Platform\PlatformOwnerAccessLock;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformOperatorInvitationController extends Controller
{
    public function create(string $token): View
    {
        $invitation = $this->invitation($token);

        return view('auth.platform-operator-invitation', compact('invitation', 'token'));
    }

    public function store(Request $request, string $token, PlatformAudit $audit, PlatformOwnerAccessLock $ownerAccessLock): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], ['password.min' => 'Gunakan kata sandi minimal 12 karakter.', 'password.confirmed' => 'Konfirmasi kata sandi belum sama.']);
        $invitation = $this->invitation($token);
        $operator = DB::connection('central')->transaction(function () use ($invitation, $data, $token, $audit, $ownerAccessLock): PlatformOperator {
            $ownerAccessLock->acquire();
            $locked = PlatformOperatorInvitation::query()->lockForUpdate()->findOrFail($invitation->getKey());
            abort_unless($locked->isUsable() && hash_equals($locked->token_hash, hash('sha256', $token)), 410, 'Tautan undangan sudah dipakai atau kedaluwarsa.');
            abort_if(PlatformOperator::query()->whereRaw('LOWER(email) = ?', [$locked->email])->exists(), 409, 'Email ini sudah memiliki akun operator. Hubungi pemilik platform.');

            $operator = PlatformOperator::query()->create([
                'name' => $locked->name,
                'email' => $locked->email,
                'password' => $data['password'],
                'role' => $locked->role,
                'is_active' => true,
            ]);
            $locked->forceFill(['accepted_at' => now()])->save();
            $audit->record('operator.invitation_accepted', null, ['role' => $operator->role], PlatformOperator::class, $operator->getKey());

            return $operator;
        });

        Auth::guard('platform')->login($operator, false);
        $request->session()->regenerate();
        $request->session()->put('platform_access_version', $operator->access_version);

        return redirect()->route('platform.dashboard')->with('success', 'Akun operator aktif. Siapkan verifikasi dua langkah sebelum mulai bekerja.');
    }

    public function invite(Request $request, PlatformAudit $audit, PlatformOwnerAccessLock $ownerAccessLock): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', Rule::in(array_keys(PlatformRole::options()))],
        ]);
        $email = mb_strtolower(trim($data['email']));
        abort_if(PlatformOperator::query()->whereRaw('LOWER(email) = ?', [$email])->exists(), 422, 'Email ini sudah memiliki akun operator.');
        $token = Str::random(64);
        $minutes = max(10, min(1440, (int) config('tenancy.operator_invitation_ttl_minutes', 60)));
        $operator = $request->user('platform');
        $invitation = DB::connection('central')->transaction(function () use ($data, $email, $token, $minutes, $operator, $audit, $ownerAccessLock): PlatformOperatorInvitation {
            $ownerAccessLock->acquire();
            abort_if(PlatformOperator::query()->whereRaw('LOWER(email) = ?', [$email])->exists(), 422, 'Email ini sudah memiliki akun operator.');
            PlatformOperatorInvitation::query()->where('email', $email)->whereNull('accepted_at')->update(['expires_at' => now()]);

            $invitation = PlatformOperatorInvitation::query()->create([
                'name' => trim($data['name']),
                'email' => $email,
                'role' => $data['role'],
                'token_hash' => hash('sha256', $token),
                'invited_by' => $operator->getKey(),
                'expires_at' => now()->addMinutes($minutes),
            ]);
            $audit->record('operator.invitation_created', null, ['role' => $invitation->role], PlatformOperatorInvitation::class, $invitation->getKey(), $operator);

            return $invitation;
        });

        try {
            Mail::to($email)->send(new PlatformOperatorInvitationMail(
                $invitation->name,
                route('platform.operator-invitation.create', ['token' => $token]),
                $invitation->expires_at,
            ));
        } catch (\Throwable $exception) {
            DB::connection('central')->transaction(function () use ($invitation, $operator, $audit): void {
                $locked = PlatformOperatorInvitation::query()->lockForUpdate()->findOrFail($invitation->getKey());
                $locked->forceFill(['expires_at' => now()])->save();
                $audit->record('operator.invitation_delivery_failed', null, ['reason' => 'mail_transport_failed'], PlatformOperatorInvitation::class, $locked->getKey(), $operator);
            });
            throw $exception;
        }

        $audit->record('operator.invitation_sent', null, ['role' => $invitation->role], PlatformOperatorInvitation::class, $invitation->getKey(), $operator);

        return back()->with('success', 'Undangan operator dikirim melalui kanal email yang dikonfigurasi.');
    }

    private function invitation(string $token): PlatformOperatorInvitation
    {
        abort_unless(strlen($token) >= 32 && strlen($token) <= 128, 404);
        $invitation = PlatformOperatorInvitation::query()->where('token_hash', hash('sha256', $token))->first();
        abort_unless($invitation && $invitation->isUsable(), 410, 'Tautan undangan sudah dipakai atau kedaluwarsa.');

        return $invitation;
    }
}
