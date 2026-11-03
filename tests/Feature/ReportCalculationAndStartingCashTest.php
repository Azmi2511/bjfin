<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\Transaksi;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\KonverterKecamatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportCalculationAndStartingCashTest extends TestCase
{
    /**
     * Memverifikasi perhitungan saldo awal kas tunai dan rekening bank secara dinamis berdasarkan filter periode.
     */
    public function test_starting_cash_and_bank_balances_calculated_accurately(): void
    {
        $accounting = app(AccountingService::class);

        // Filter 2023 Bulan 2
        $cash2023M2 = $accounting->getStartingCashBalance(2023, 2);
        $bank2023M2 = $accounting->getStartingBankBalance(2023, 2);

        $this->assertEquals(412000, $cash2023M2, 'Saldo awal kas Februari 2023 harus sesuai saldo kas riil per 31 Januari 2023');
        $this->assertEquals(13479874, $bank2023M2, 'Saldo awal bank Februari 2023 harus sesuai saldo bank riil');

        // Filter 2024 Tahunan (akumulasi seluruh mutasi kas sebelum 2024)
        $cash2024Annual = $accounting->getStartingCashBalance(2024, null);
        $this->assertEquals(3562000, $cash2024Annual, 'Saldo awal kas tahun 2024 harus merupakan saldo akhir per 31 Desember 2023');
    }

    /**
     * Memverifikasi sinkronisasi 100% Saldo Awal, Mutasi, dan Saldo Akhir Kas
     * antara Sheet KAS BUMDESA, DUMDUKBUMDESA, LKN I, dan Neraca pada berkas ekspor Excel.
     */
    public function test_excel_export_sheets_reconciliation_and_cash_integrity(): void
    {
        $konverter = app(KonverterKecamatan::class);
        $filePath = $konverter->exportToFile(2024, 0); // 2024 Tahunan

        $this->assertFileExists($filePath);

        $spreadsheet = IOFactory::load($filePath);
        $kasSheet = $spreadsheet->getSheetByName('KAS BUMDESA');
        $dumdukSheet = $spreadsheet->getSheetByName('DUMDUKBUMDESA');
        $lknSheet = $spreadsheet->getSheetByName('LKN I');
        $neracaSheet = $spreadsheet->getSheetByName('Neraca');

        $this->assertNotNull($kasSheet);
        $this->assertNotNull($dumdukSheet);
        $this->assertNotNull($lknSheet);
        $this->assertNotNull($neracaSheet);

        // 1. Saldo Awal Kas
        $saldoAwalKasLkn = (float) $lknSheet->getCell('D9')->getCalculatedValue();
        $saldoAwalKasBukuKas = (float) $kasSheet->getCell('G10')->getCalculatedValue();

        $this->assertEquals(3562000, $saldoAwalKasLkn, 'Saldo awal kas di LKN I harus riil');
        $this->assertEquals($saldoAwalKasLkn, $saldoAwalKasBukuKas, 'Saldo awal di KAS BUMDESA harus sinkron 100% dengan LKN I');

        // 2. Mutasi Penerimaan & Pengeluaran Kas
        $totalMasukDumduk = (float) $dumdukSheet->getCell('W30')->getCalculatedValue();
        $totalKeluarDumduk = (float) $dumdukSheet->getCell('AA66')->getCalculatedValue();

        $mutasiDebetLkn = (float) $lknSheet->getCell('F9')->getCalculatedValue();
        $mutasiKreditLkn = (float) $lknSheet->getCell('G9')->getCalculatedValue();

        $this->assertEquals($totalMasukDumduk, $mutasiDebetLkn, 'Mutasi debet kas di LKN I harus sama persis dengan total masuk di DUMDUKBUMDESA');
        $this->assertEquals($totalKeluarDumduk, $mutasiKreditLkn, 'Mutasi kredit kas di LKN I harus sama persis dengan total keluar di DUMDUKBUMDESA');

        // 3. Saldo Akhir Kas
        $saldoAkhirLkn = (float) $lknSheet->getCell('H9')->getCalculatedValue();
        $kasDiNeraca = (float) $neracaSheet->getCell('K7')->getCalculatedValue();

        $this->assertEquals($saldoAkhirLkn, $kasDiNeraca, 'Posisi kas di Neraca harus sama persis dengan saldo kas akhir di LKN I');
        $this->assertEquals($saldoAwalKasLkn + $mutasiDebetLkn - $mutasiKreditLkn, $saldoAkhirLkn, 'Kalkulasi saldo akhir kas (Awal + Masuk - Keluar) harus tepat 100%');
    }

    /**
     * Memverifikasi tampilan web Laporan Arus Kas memuat Saldo Awal, Arus Kas, dan Saldo Akhir yang seimbang.
     */
    public function test_web_reports_cash_flow_statement_reconciliation(): void
    {
        $direktur = User::where('role', 'direktur')->first() ?? User::factory()->create(['role' => 'direktur']);
        $response = $this->actingAs($direktur)->get(route('reports', ['tahun' => 2024, 'bulan' => 'all']));
        $response->assertStatus(200);

        // Memastikan komponen rekonsiliasi kas tampil di halaman
        $response->assertSee('SALDO AWAL KAS DAN SETARA KAS');
        $response->assertSee('111 - Saldo Kas Tunai BUMDesa (Awal Periode)');
        $response->assertSee('112 - Saldo Rekening Bank BUMDesa (Awal Periode)');
        $response->assertSee('TOTAL SALDO AWAL KAS DAN BANK');
        $response->assertSee('ARUS KAS DARI AKTIVITAS OPERASIONAL');
        $response->assertSee('SALDO AKHIR KAS DAN SETARA KAS (AKHIR PERIODE)');

        // Verifikasi data cashFlow di view
        $cashFlow = $response->viewData('cashFlow');
        $this->assertIsArray($cashFlow);
        $this->assertArrayHasKey('saldo_awal', $cashFlow);
        $this->assertArrayHasKey('arus_masuk', $cashFlow);
        $this->assertArrayHasKey('arus_keluar', $cashFlow);
        $this->assertArrayHasKey('bersih', $cashFlow);
        $this->assertArrayHasKey('saldo_akhir', $cashFlow);

        $this->assertEquals(
            $cashFlow['saldo_awal'] + $cashFlow['bersih'],
            $cashFlow['saldo_akhir'],
            'Rekonsiliasi Arus Kas di web: Saldo Akhir harus tepat sama dengan Saldo Awal + Kenaikan Bersih'
        );
    }
}
