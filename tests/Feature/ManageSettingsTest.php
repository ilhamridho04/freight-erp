<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ShieldSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_super_admin_can_open_settings_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/pengaturan')
            ->assertSuccessful();
    }

    public function test_regular_user_cannot_open_settings_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/pengaturan')
            ->assertForbidden();
    }

    public function test_admin_can_save_company_settings(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'name' => 'PT Esensial Global Forwarding',
                'legal_name' => 'PT Esensial Global Forwarding',
                'npwp' => '01.234.567.8-901.000',
                'address' => 'Tanjung Priok, Jakarta Utara',
                'city' => 'Jakarta Utara',
                'country' => 'Indonesia',
                'phone' => '',
                'email' => 'quote@esensiallog.com',
                'website' => 'https://esensiallog.com',
                'bank_name' => 'Bank Contoh',
                'bank_account_title' => 'PT Esensial Global Forwarding',
                'bank_account_number' => '1234567890',
                'bank_iban' => '',
                'bank_swift' => 'ABCDIDJA',
                'currency' => 'IDR',
                'ppn_rate' => 11,
                'pph_rate' => 2,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('PT Esensial Global Forwarding', Setting::get('company.name'));
        $this->assertSame('01.234.567.8-901.000', Setting::get('company.npwp'));
        $this->assertSame('Bank Contoh', Setting::get('company.bank.name'));
        $this->assertSame('IDR', Setting::get('company.currency'));
        $this->assertEqualsWithDelta(0.11, Setting::get('tax.ppn_rate'), 0.0001);
        $this->assertEqualsWithDelta(0.02, Setting::get('tax.pph_rate'), 0.0001);
    }
}
