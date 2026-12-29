<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_can_switch_locale_to_english_and_back_to_indonesian(): void
    {
        $response = $this->get(route('locale.switch', ['locale' => 'en']));

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');

        $responseBack = $this->get(route('locale.switch', ['locale' => 'id']));

        $responseBack->assertRedirect();
        $responseBack->assertSessionHas('locale', 'id');
    }

    public function test_invalid_locale_defaults_to_indonesian(): void
    {
        $response = $this->get(route('locale.switch', ['locale' => 'invalid_lang']));

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'id');
    }

    public function test_dashboard_displays_english_when_english_locale_is_active(): void
    {
        $user = User::where('role', 'bendahara_umum')->first() ?? User::factory()->create(['role' => 'bendahara_umum']);

        $response = $this
            ->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Transaction Validation');
        $response->assertSee('Financial Reports');
        $response->assertSee('Available Cash & Bank Balance', false);
        $response->assertSee('Net Operating Profit');
    }

    public function test_dashboard_displays_indonesian_when_indonesian_locale_is_active(): void
    {
        $user = User::where('role', 'bendahara_umum')->first() ?? User::factory()->create(['role' => 'bendahara_umum']);

        $response = $this
            ->actingAs($user)
            ->withSession(['locale' => 'id'])
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dasbor');
        $response->assertSee('Validasi Transaksi');
        $response->assertSee('Laporan Keuangan');
        $response->assertSee('Saldo Kas & Bank Tersedia', false);
        $response->assertSee('Hasil Usaha Bersih');
    }
}
