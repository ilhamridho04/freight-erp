<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_set_and_get_round_trip(): void
    {
        Setting::set('company.name', 'PT Contoh Logistik');

        $this->assertSame('PT Contoh Logistik', Setting::get('company.name'));
    }

    public function test_values_refresh_after_a_setting_changes(): void
    {
        Setting::set('company.city', 'Bandung');

        $this->assertSame('Bandung', Setting::get('company.city'));

        Setting::set('company.city', 'Surabaya');

        $this->assertSame('Surabaya', Setting::get('company.city'));
    }

    public function test_get_returns_default_for_missing_key(): void
    {
        $this->assertSame('fallback', Setting::get('company.missing', 'fallback'));
    }

    public function test_apply_to_config_overrides_company_and_tax_keys_only(): void
    {
        Setting::set('company.name', 'PT Override');
        Setting::set('tax.ppn_rate', 0.12);
        Setting::set('other.key', 'ignored');

        Setting::applyToConfig();

        $this->assertSame('PT Override', config('company.name'));
        $this->assertEquals(0.12, config('tax.ppn_rate'));
        $this->assertNull(config('other.key'));
    }
}
