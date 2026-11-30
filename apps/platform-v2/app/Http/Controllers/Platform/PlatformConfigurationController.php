<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformConfiguration;
use App\Support\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformConfigurationController extends Controller
{
    public function show(Request $request, PlatformConfiguration $configuration): View
    {
        return view('platform.configuration', [
            'onboardingEnabled' => $configuration->onboardingEnabled(),
            'canManage' => $request->user('platform')->hasPlatformPermission('settings.manage'),
            'mfaRequired' => config('security.platform_mfa_required'),
            'invitationTtlMinutes' => config('tenancy.invitation_ttl_minutes'),
        ]);
    }

    public function updateOnboarding(Request $request, PlatformConfiguration $configuration, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $operator = $request->user('platform');

        $configuration->setOnboardingEnabled((bool) $data['enabled'], $operator, $audit);

        return back()->with('success', 'Penerimaan pesantren baru diperbarui.');
    }
}
