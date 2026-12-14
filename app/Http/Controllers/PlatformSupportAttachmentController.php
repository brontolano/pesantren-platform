<?php

namespace App\Http\Controllers;

use App\Models\PlatformSupportAttachment;
use Illuminate\Support\Facades\Storage;

class PlatformSupportAttachmentController extends Controller
{
    public function __invoke(PlatformSupportAttachment $attachment)
    {
        // Attachment metadata is deliberately denormalized for tenant checks,
        // so do not serve a row whose ticket belongs to another tenant. A
        // malformed central row must be hidden even from platform operators.
        abort_unless((string) $attachment->ticket?->tenant_id === (string) $attachment->tenant_id, 404);

        abort_unless(auth()->check(), 403);

        $user = auth()->user();
        $isPlatformUser = ($user->isPlatformSuperAdmin() ?? false)
            && in_array(request()->getHost(), config('tenancy.central_domains', []), true);
        $isTenantUser = ($user->isTenantStaff() ?? false)
            && tenant() !== null
            && (string) tenant()->getTenantKey() === (string) $attachment->tenant_id;

        abort_unless($isPlatformUser || $isTenantUser, 403);

        $disk = Storage::disk('platform-private');
        abort_unless($disk->exists($attachment->path), 404);

        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($attachment->original_name)) ?: 'lampiran';

        return response()->download($disk->path($attachment->path), $filename, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
