<?php

namespace Tests\Feature;

use App\Models\PlatformOperator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_operator_can_manage_operational_policy_and_changes_are_audited(): void
    {
        $operator = $this->operator('product');

        $this->actingAs($operator, 'platform')
            ->get(route('platform.configuration'))
            ->assertOk()
            ->assertSee('Retensi data dan pemulihan')
            ->assertSee('24/7');

        $this->actingAs($operator, 'platform')
            ->patch(route('platform.configuration.operational'), [
                'pilot_institution_name' => 'Pondok Uji',
                'pilot_institution_url' => 'https://pondok-uji.example',
                'pilot_first_flow' => '',
                'support_whatsapp_number' => '6281234567890',
                'support_ai_hours' => '24/7',
                'support_remote_hours' => '24/7',
                'support_onsite_schedule' => '',
                'contribution_recipient_name' => '',
                'contribution_governance_owner' => '',
                'contribution_use' => 'Infrastruktur, SDM, dan pengembangan platform',
                'data_retention_policy' => 'Hapus 1 tahun setelah layanan berakhir',
                'incident_handling_target' => '1–2 jam saat stabil',
                'maintenance_window_target' => 'Maksimal 1 hari kerja',
                'rpo_hours' => '',
                'rto_hours' => '',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $stored = DB::connection('central')
            ->table('platform_operational_settings')
            ->where('key', 'operational_policies')
            ->value('value');
        $settings = json_decode($stored, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Pondok Uji', $settings['pilot_institution_name']);
        $this->assertSame('6281234567890', $settings['support_whatsapp_number']);
        $this->assertNull($settings['contribution_recipient_name']);
        $this->assertSame('Infrastruktur, SDM, dan pengembangan platform', $settings['contribution_use']);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'platform.operational_settings_changed',
            'actor_id' => $operator->id,
        ], 'central');
    }

    public function test_operational_policy_requires_settings_permission_and_valid_contact_values(): void
    {
        $operations = $this->operator('operations');

        $this->actingAs($operations, 'platform')
            ->patch(route('platform.configuration.operational'), [])
            ->assertForbidden();
    }

    public function test_invalid_whatsapp_number_is_rejected_without_saving(): void
    {
        $product = $this->operator('product');

        $this->actingAs($product, 'platform')
            ->patchJson(route('platform.configuration.operational'), [
                'support_whatsapp_number' => '+62 812 3456 7890',
                'support_ai_hours' => '24/7',
                'support_remote_hours' => '24/7',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['support_whatsapp_number']);

        $this->assertDatabaseMissing('platform_operational_settings', [
            'key' => 'operational_policies',
        ], 'central');
    }

    private function operator(string $role): PlatformOperator
    {
        return PlatformOperator::query()->create([
            'name' => 'Operator Uji',
            'email' => $role.'-'.bin2hex(random_bytes(3)).'@example.test',
            'password' => 'correct-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
