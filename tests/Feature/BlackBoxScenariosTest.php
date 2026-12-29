<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Jurnal;
use App\Models\LaporanKeuangan;
use App\Models\Transaksi;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BlackBoxScenariosTest extends TestCase
{
    use DatabaseTransactions;

    protected UnitUsaha $pusat;

    protected UnitUsaha $wifi;

    protected UnitUsaha $usp;

    protected UnitUsaha $kebun;

    protected User $bendaharaUnit;

    protected User $bendaharaUmum;

    protected User $direktur;

    protected function setUp(): void
    {
        parent::setUp();

        if (UnitUsaha::count() === 0) {
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }

        $this->pusat = UnitUsaha::where('kode_unit', 'PUSAT')->firstOrFail();
        $this->wifi = UnitUsaha::where('kode_unit', 'WIFI')->firstOrFail();
        $this->usp = UnitUsaha::where('kode_unit', 'USP')->firstOrFail();
        $this->kebun = UnitUsaha::where('kode_unit', 'KEBUN')->firstOrFail();

        $this->bendaharaUnit = User::where('role', 'bendahara_unit')
            ->where('id_unit', $this->wifi->id_unit)
            ->firstOrFail();
        $this->bendaharaUmum = User::where('role', 'bendahara_umum')->firstOrFail();
        $this->direktur = User::where('role', 'direktur')->firstOrFail();
    }

    /**
     * BB-01: Autentikasi - Login dengan kredensial valid (REST API & Web).
     */
    public function test_bb01_login_with_valid_credentials_issues_bearer_token_and_redirects(): void
    {
        $apiResponse = $this->postJson('/api/auth/login', [
            'email' => $this->bendaharaUnit->email,
            'password' => 'password123',
        ]);

        $apiResponse->assertOk()
            ->assertJsonStructure([
                'status',
                'access_token',
                'token_type',
                'user' => ['id', 'nama', 'email', 'role'],
            ])
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'bendahara_unit');

        $webResponse = $this->post('/login', [
            'email' => $this->bendaharaUmum->email,
            'password' => 'password123',
        ]);

        $webResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->bendaharaUmum);
    }

    /**
     * BB-02: Autentikasi - Login dengan kredensial tidak valid mengembalikan HTTP 401 pada REST API.
     */
    public function test_bb02_login_with_invalid_credentials_returns_401(): void
    {
        $wrongPassword = $this->postJson('/api/auth/login', [
            'email' => $this->bendaharaUnit->email,
            'password' => 'salah-password',
        ]);

        $wrongPassword->assertStatus(401)
            ->assertJsonPath('status', 'error');

        $unknownEmail = $this->postJson('/api/auth/login', [
            'email' => 'tidak.terdaftar@kualaalam.desa.id',
            'password' => 'password123',
        ]);

        $unknownEmail->assertStatus(401)
            ->assertJsonPath('status', 'error');
    }

    /**
     * BB-03: Hak Akses / Otorisasi - Bendahara Unit memanggil endpoint persetujuan ditolak HTTP 403.
     */
    public function test_bb03_bendahara_unit_cannot_approve_transaction_via_api(): void
    {
        $tx = Transaksi::create([
            'id_unit' => $this->wifi->id_unit,
            'id_user' => $this->bendaharaUnit->id,
            'tanggal' => '2026-02-10',
            'jenis_transaksi' => 'masuk',
            'kode_akun' => '41-WF',
            'nominal' => 150000,
            'keterangan' => 'Uji otorisasi lintas peran BB-03',
            'status' => 'menunggu',
        ]);

        Sanctum::actingAs($this->bendaharaUnit);

        $response = $this->postJson("/api/validation/{$tx->id_transaksi}/approve");

        $response->assertStatus(403);
        $this->assertSame('menunggu', $tx->fresh()->status);
    }

    /**
     * BB-04: Input Transaksi (Mobile API) - Pencatatan lengkap & valid menyimpan bukti nota tanpa mengubah saldo kas.
     */
    public function test_bb04_mobile_transaction_with_valid_data_and_receipt_saves_pending_without_changing_balance(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->bendaharaUnit);

        $accounting = app(AccountingService::class);
        $incomeBefore = $accounting->getIncomeStatement(2026, 2);

        $file = UploadedFile::fake()->image('nota_bb04.jpg')->size(1024);

        $response = $this->post('/api/transactions', [
            'id_unit' => $this->wifi->id_unit,
            'kode_akun' => '41-WF',
            'tanggal' => '2026-02-11',
            'jenis_transaksi' => 'masuk',
            'nominal' => 150000,
            'keterangan' => 'Pembayaran WiFi Pelanggan BB-04',
            'bukti_foto' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'menunggu');

        $txId = $response->json('data.id_transaksi');
        $tx = Transaksi::findOrFail($txId);
        $this->assertNotNull($tx->bukti_transaksi);

        $storedRelative = ltrim(str_replace('/storage/', '', $tx->bukti_transaksi), '/');
        Storage::disk('public')->assertExists($storedRelative);

        // Saldo laporan terverifikasi belum berubah sebelum transaksi disetujui
        $incomeAfter = $accounting->getIncomeStatement(2026, 2);
        $this->assertEquals($incomeBefore['total_pendapatan'], $incomeAfter['total_pendapatan']);
    }

    /**
     * BB-05: Input Transaksi (Mobile API) - Uji nilai batas nominal (Rp0, negatif ditolak; Rp1 diterima).
     */
    public function test_bb05_nominal_boundary_values_validation(): void
    {
        Sanctum::actingAs($this->bendaharaUnit);

        $basePayload = [
            'id_unit' => $this->wifi->id_unit,
            'kode_akun' => '41-WF',
            'tanggal' => '2026-02-12',
            'jenis_transaksi' => 'masuk',
            'keterangan' => 'Uji boundary nominal BB-05',
        ];

        $this->postJson('/api/transactions', array_merge($basePayload, ['nominal' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);

        $this->postJson('/api/transactions', array_merge($basePayload, ['nominal' => -50000]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nominal']);

        $this->postJson('/api/transactions', array_merge($basePayload, ['nominal' => 1]))
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'menunggu');
    }

    /**
     * BB-06: Input Transaksi (Mobile API) - Validasi batas ukuran (5 MB) dan format berkas bukti (JPG/PNG).
     */
    public function test_bb06_receipt_file_size_and_format_boundary_validation(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->bendaharaUnit);

        $basePayload = [
            'id_unit' => $this->wifi->id_unit,
            'kode_akun' => '41-WF',
            'tanggal' => '2026-02-13',
            'jenis_transaksi' => 'masuk',
            'nominal' => 100000,
            'keterangan' => 'Uji boundary file BB-06',
        ];

        // Tepat 5.0 MB (5120 KB) JPG -> diterima
        $exact5Mb = UploadedFile::fake()->image('nota_5mb.jpg')->size(5120);
        $this->post('/api/transactions', array_merge($basePayload, ['bukti_foto' => $exact5Mb]), ['Accept' => 'application/json'])
            ->assertStatus(201);

        // > 5.0 MB (5223 KB ~ 5.1 MB) JPG -> ditolak
        $over5Mb = UploadedFile::fake()->image('nota_51mb.jpg')->size(5223);
        $this->post('/api/transactions', array_merge($basePayload, ['bukti_foto' => $over5Mb]), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bukti_foto']);

        // Format PDF -> ditolak
        $pdfFile = UploadedFile::fake()->create('nota.pdf', 200, 'application/pdf');
        $this->post('/api/transactions', array_merge($basePayload, ['bukti_foto' => $pdfFile]), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bukti_foto']);

        // Format EXE -> ditolak
        $exeFile = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');
        $this->post('/api/transactions', array_merge($basePayload, ['bukti_foto' => $exeFile]), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bukti_foto']);
    }

    /**
     * BB-07: Input Transaksi (Mobile API) - Kolom wajib (keterangan, tanggal, nominal) ditolak jika dikosongkan.
     */
    public function test_bb07_required_fields_cannot_be_empty_on_transaction_submission(): void
    {
        Sanctum::actingAs($this->bendaharaUnit);

        $response = $this->postJson('/api/transactions', [
            'id_unit' => $this->wifi->id_unit,
            'kode_akun' => '41-WF',
            'jenis_transaksi' => 'masuk',
            'tanggal' => '',
            'nominal' => '',
            'keterangan' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal', 'nominal', 'keterangan']);
    }

    /**
     * BB-08 & BB-09 & BB-12: Persetujuan (Debit=Kredit), Penolakan dengan alasan, & Notifikasi Mobile Real-Time.
     */
    public function test_bb08_bb09_bb12_validation_approval_rejection_and_mobile_notifications(): void
    {
        $txApprove = Transaksi::create([
            'id_unit' => $this->wifi->id_unit,
            'id_user' => $this->bendaharaUnit->id,
            'tanggal' => '2026-02-14',
            'jenis_transaksi' => 'masuk',
            'kode_akun' => '41-WF',
            'nominal' => 250000,
            'keterangan' => 'Setoran WiFi Disetujui BB-08',
            'status' => 'menunggu',
        ]);

        $txReject = Transaksi::create([
            'id_unit' => $this->wifi->id_unit,
            'id_user' => $this->bendaharaUnit->id,
            'tanggal' => '2026-02-14',
            'jenis_transaksi' => 'keluar',
            'kode_akun' => '51-WF',
            'nominal' => 75000,
            'keterangan' => 'Beli Kabel Ditolak BB-09',
            'status' => 'menunggu',
        ]);

        // BB-08: Bendahara Umum menyetujui transaksi -> jurnal seimbang (Debit = Kredit)
        $this->actingAs($this->bendaharaUmum)
            ->post(route('validation.approve', ['id' => $txApprove->id_transaksi]))
            ->assertRedirect();

        $txApprove->refresh();
        $this->assertSame('disetujui', $txApprove->status);

        $jurnal = Jurnal::with('details')->where('id_transaksi', $txApprove->id_transaksi)->firstOrFail();
        $this->assertEquals(250000, $jurnal->details->sum('debit'));
        $this->assertEquals(250000, $jurnal->details->sum('kredit'));

        // BB-09: Bendahara Umum menolak transaksi dengan alasan wajib
        $this->actingAs($this->bendaharaUmum)
            ->post(route('validation.reject', ['id' => $txReject->id_transaksi]), [
                'alasan' => 'Foto kuitansi buram / nominal tidak sesuai nota',
            ])
            ->assertRedirect();

        $txReject->refresh();
        $this->assertSame('ditolak', $txReject->status);
        $this->assertSame('Foto kuitansi buram / nominal tidak sesuai nota', $txReject->catatan_validasi);
        $this->assertNull(Jurnal::where('id_transaksi', $txReject->id_transaksi)->first());

        // BB-12: Endpoint notifikasi mobile Bendahara Unit menerima pembaruan status disetujui & ditolak
        Sanctum::actingAs($this->bendaharaUnit);
        $notifResponse = $this->getJson('/api/notifications');

        $notifResponse->assertOk()
            ->assertJsonPath('status', 'success');

        $notifItems = collect($notifResponse->json('data'));
        $this->assertTrue($notifItems->contains(fn ($n) => ($n['type'] ?? '') === 'approved' && str_contains($n['body'] ?? '', 'Setoran WiFi Disetujui BB-08')));
        $this->assertTrue($notifItems->contains(fn ($n) => ($n['type'] ?? '') === 'rejected' && str_contains($n['body'] ?? '', 'Foto kuitansi buram')));
    }

    /**
     * BB-11 (API): Direktur sahkan laporan (is_locked=true & signature_hash), Bendahara Umum ditolak HTTP 403.
     */
    public function test_bb11_api_director_approval_and_bendahara_umum_forbidden(): void
    {
        $report = LaporanKeuangan::firstOrCreate([
            'periode_tahun' => 2026,
            'periode_bulan' => 2,
        ], [
            'status_laporan' => 'diajukan',
            'is_locked' => false,
        ]);

        // Bendahara Umum mencoba mengesahkan via API -> HTTP 403
        Sanctum::actingAs($this->bendaharaUmum);
        $this->postJson("/api/reports/{$report->id_laporan}/approve")
            ->assertStatus(403);

        // Direktur mengesahkan via API -> HTTP 200 & periode terkunci
        Sanctum::actingAs($this->direktur);
        $this->postJson("/api/reports/{$report->id_laporan}/approve", [
            'catatan' => 'Disahkan via API BB-11',
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $report->refresh();
        $this->assertTrue((bool) $report->is_locked);
        $this->assertNotNull($report->signature_hash);
    }

    /**
     * BB-13: Rekonsiliasi Historis - Neraca Saldo seimbang (Debit = Kredit, selisih Rp0) pada periode historis 2023.
     */
    public function test_bb13_historical_reconciliation_trial_balance_and_income_statement_have_zero_discrepancy(): void
    {
        $accounting = app(AccountingService::class);
        $trialBalance = $accounting->getTrialBalance(2023, 1);
        $incomeStatement = $accounting->getIncomeStatement(2023, 1);

        $this->assertEquals(
            round($trialBalance['total_debit'], 2),
            round($trialBalance['total_kredit'], 2),
            'Total Debit dan Kredit Neraca Saldo Januari 2023 harus seimbang (selisih Rp0).'
        );

        $expectedProfit = round($incomeStatement['total_pendapatan'] - $incomeStatement['total_beban'], 2);
        $this->assertEquals($expectedProfit, round($incomeStatement['laba_bersih'], 2));
    }
}
