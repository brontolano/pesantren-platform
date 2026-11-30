<?php

namespace App\Services\Provisioning;

use App\Mail\TenantAdminInvitationMail;
use App\Models\Organization;
use App\Models\PlatformInvitation;
use App\Support\PlatformAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PlatformInvitationService
{
    public function __construct(private readonly PlatformAudit $audit) {}

    public function issueForSetup(Organization $organization): PlatformInvitation
    {
        $email = mb_strtolower(trim($organization->first_admin_email));
        $token = Str::random(64);
        $minutes = max(5, min(120, (int) config('tenancy.invitation_ttl_minutes', 30)));
        $invitation = DB::connection('central')->transaction(function () use ($organization, $email, $token, $minutes): PlatformInvitation {
            $existing = PlatformInvitation::query()
                ->where('organization_id', $organization->id)
                ->where('email', $email)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                // Expire the old hash before re-issuing so retry never leaves two usable links.
                $existing->forceFill(['expires_at' => now()])->save();
            }

            $invitation = PlatformInvitation::query()->create([
                'organization_id' => $organization->id,
                'email' => $email,
                'token_hash' => Hash::make($token),
                'expires_at' => now()->addMinutes($minutes),
            ]);
            $this->audit->record('organization.admin_invitation_created', $organization->id, ['role' => 'tenant_admin'], PlatformInvitation::class, $invitation->id);

            return $invitation;
        });

        $baseUrl = app()->environment('local')
            ? rtrim((string) config('app.url'), '/')
            : (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$organization->canonical_domain;
        $url = $baseUrl.'/pondok/invitation/'.$token;
        try {
            Mail::to($email)->send(new TenantAdminInvitationMail($organization, $url, $invitation->expires_at));
        } catch (\Throwable $exception) {
            DB::connection('central')->transaction(function () use ($invitation, $organization): void {
                $locked = PlatformInvitation::query()->lockForUpdate()->findOrFail($invitation->getKey());
                $locked->forceFill(['expires_at' => now()])->save();
                $this->audit->record('organization.admin_invitation_delivery_failed', $organization->id, ['reason' => 'mail_transport_failed'], PlatformInvitation::class, $locked->getKey());
            });
            throw $exception;
        }
        $this->audit->record('organization.admin_invitation_sent', $organization->id, ['email' => $email], PlatformInvitation::class, $invitation->id);

        return $invitation;
    }
}
