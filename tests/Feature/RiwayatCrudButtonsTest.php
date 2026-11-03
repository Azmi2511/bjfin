<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Transaksi;
use App\Models\UnitUsaha;
use App\Models\User;
use Tests\TestCase;

class RiwayatCrudButtonsTest extends TestCase
{
    /**
     * Memverifikasi tombol aksi CRUD (Detail, Edit, Hapus) ter-render secara valid dan dapat diklik.
     */
    public function test_riwayat_transaksi_buttons_render_valid_click_attributes(): void
    {
        $bendahara = User::where('role', 'bendahara_umum')->first() ?? User::factory()->create(['role' => 'bendahara_umum']);
        $unit = UnitUsaha::first();
        $coa = ChartOfAccount::first();

        // Buat sample transaksi
        $tx = Transaksi::create([
            'id_unit' => $unit->id_unit,
            'id_user' => $bendahara->id,
            'tanggal' => now()->format('Y-m-d'),
            'jenis_transaksi' => 'keluar',
            'kode_akun' => $coa->kode_akun,
            'nominal' => 250000,
            'keterangan' => 'Pembelian ATK dan Kertas Kantor',
            'status' => 'disetujui',
            'data_tambahan' => [
                'no_bukti' => 'BKK-TEST-001',
                'rekening_kas' => '111',
            ],
        ]);

        $response = $this->actingAs($bendahara)->get(route('transaksi.riwayat'));
        $response->assertStatus(200);

        // Memastikan tidak ada @click="viewDetail({" yang merusak HTML parser
        $response->assertDontSee('@click="viewDetail({');
        $response->assertDontSee('@click="openEditModal({');
        $response->assertDontSee('@click="openDeleteModal({');

        // Memastikan tombol memanggil function dengan ID yang bersih
        $response->assertSee('viewDetailById(' . $tx->id_transaksi . ')');
        $response->assertSee('openEditModalById(' . $tx->id_transaksi . ')');
        $response->assertSee('openDeleteModalById(' . $tx->id_transaksi . ')');

        // Memastikan modal detail, edit, dan hapus ada di DOM
        $response->assertSee('Rincian Transaksi & Jurnal');
        $response->assertSee('Ubah Data Transaksi');
        $response->assertSee('Hapus Transaksi Ini?');

        // Bersihkan
        $tx->delete();
    }
}
