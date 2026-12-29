<?php

namespace Tests\Feature;

use App\Models\LaporanKeuangan;
use App\Models\UnitUsaha;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DirectorRoleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $direktur;

    protected User $bendaharaUmum;

    protected function setUp(): void
    {
        parent::setUp();

        if (UnitUsaha::count() === 0) {
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }

        $this->direktur = User::where('role', 'direktur')->first()
            ?? User::factory()->create(['role' => 'direktur']);

        $this->bendaharaUmum = User::where('role', 'bendahara_umum')->first()
            ?? User::factory()->create(['role' => 'bendahara_umum']);
    }

    /**
     * Direktur dapat melihat Dashboard Eksekutif beserta grafik tren arus kas & aksi khusus Direktur (SU-11).
     */
    public function test_director_sees_executive_dashboard_without_treasurer_only_links(): void
    {
        $response = $this->actingAs($this->direktur)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Grafik Tren Arus Kas Bulanan Tahun');
        $response->assertSee('Tinjau &amp; Sahkan Laporan', false);
        $response->assertSee('Pantau Riwayat Transaksi');
        $response->assertDontSee('Kas &amp; Memorial Pusat', false);
        $response->assertDontSee('Kelola Data Master');
    }

    /**
     * Direktur tidak dapat mengakses rute khusus Bendahara Umum (RBAC 403).
     */
    public function test_director_cannot_access_bendahara_umum_routes(): void
    {
        $this->actingAs($this->direktur)->get('/validation')->assertStatus(403);
        $this->actingAs($this->direktur)->get(route('transaksi.umum-input'))->assertStatus(403);
        $this->actingAs($this->direktur)->get(route('master.index'))->assertStatus(403);
    }

    /**
     * Direktur dapat mengesahkan laporan secara digital (SHA-256) dan mengunci periode (BB-11 / SU-12),
     * sedangkan Bendahara Umum ditolak (403) jika mencoba mengesahkan.
     */
    public function test_only_director_can_approve_and_lock_financial_report(): void
    {
        $report = LaporanKeuangan::firstOrCreate([
            'periode_tahun' => 2026,
            'periode_bulan' => 4,
        ], [
            'status_laporan' => 'diajukan',
            'is_locked' => false,
        ]);

        // Bendahara Umum ditolak (HTTP 403) saat mencoba mengesahkan laporan
        $this->actingAs($this->bendaharaUmum)
            ->post(route('reports.approve', ['id' => $report->id_laporan]), [
                'catatan' => 'Percobaan ilegal',
            ])
            ->assertStatus(403);

        // Direktur berhasil mengesahkan laporan secara digital
        $response = $this->actingAs($this->direktur)
            ->post(route('reports.approve', ['id' => $report->id_laporan]), [
                'catatan' => 'Disetujui sesuai pemeriksaan eksekutif.',
            ]);

        $response->assertRedirect();

        $report->refresh();
        $this->assertSame('disetujui', $report->status_laporan);
        $this->assertTrue((bool) $report->is_locked);
        $this->assertSame($this->direktur->id, $report->approved_by);
        $this->assertNotNull($report->signature_hash);
        $this->assertSame(64, strlen($report->signature_hash));
        $this->assertSame('Disetujui sesuai pemeriksaan eksekutif.', $report->catatan_direktur);
    }
}
