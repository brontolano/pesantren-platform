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
            'operationalSettings' => $configuration->operationalSettings(),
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

    public function updateOperationalSettings(Request $request, PlatformConfiguration $configuration, PlatformAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'pilot_institution_name' => ['nullable', 'string', 'max:180'],
            'pilot_institution_url' => ['nullable', 'url:http,https', 'max:255'],
            'pilot_first_flow' => ['nullable', 'string', 'max:500'],
            'support_whatsapp_number' => ['nullable', 'regex:/^[1-9][0-9]{7,19}$/'],
            'support_ai_hours' => ['required', 'string', 'max:100'],
            'support_remote_hours' => ['required', 'string', 'max:100'],
            'support_onsite_schedule' => ['nullable', 'string', 'max:500'],
            'contribution_recipient_name' => ['nullable', 'string', 'max:180'],
            'contribution_governance_owner' => ['nullable', 'string', 'max:180'],
            'contribution_use' => ['required', 'string', 'max:500'],
            'data_retention_policy' => ['nullable', 'string', 'max:2000'],
            'incident_handling_target' => ['required', 'string', 'max:500'],
            'maintenance_window_target' => ['required', 'string', 'max:500'],
            'rpo_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'rto_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
        ]);

        foreach (['pilot_first_flow', 'support_onsite_schedule', 'contribution_recipient_name', 'contribution_governance_owner', 'contribution_use', 'data_retention_policy', 'incident_handling_target', 'maintenance_window_target'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }

        foreach (['pilot_institution_name', 'pilot_institution_url'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }

        $data['support_whatsapp_number'] = filled($data['support_whatsapp_number'] ?? null) ? $data['support_whatsapp_number'] : null;
        $data['rpo_hours'] = isset($data['rpo_hours']) ? (int) $data['rpo_hours'] : null;
        $data['rto_hours'] = isset($data['rto_hours']) ? (int) $data['rto_hours'] : null;

        $configuration->updateOperationalSettings($data, $request->user('platform'), $audit);

        return back()->with('success', 'Pengaturan operasional disimpan. Kebijakan yang membutuhkan keputusan tetap ditandai belum ditetapkan.');
    }
}
