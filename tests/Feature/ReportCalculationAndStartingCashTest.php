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

        // Filter 2023 Bulan 2 (sesuai 2. Lapkeu Bumdesa Februari 2023.xls)
        $cash2023M2 = $accounting->getStartingCashBalance(2023, 2);
        $bank2023M2 = $accounting->getStartingBankBalance(2023, 2);

        $this->assertEquals(412000, $cash2023M2, 'Saldo awal kas Februari 2023 harus sesuai saldo kas riil per 31 Januari 2023');
        $this->assertEquals(89503485, $bank2023M2, 'Saldo awal bank Februari 2023 harus sesuai LKN I Februari 2023');

        // Filter 2023 Bulan 12 (sesuai 12. Lapkeu Bumdesa Desember 2023.xls)
        $cash2023M12 = $accounting->getStartingCashBalance(2023, 12);
        $bank2023M12 = $accounting->getStartingBankBalance(2023, 12);

        $this->assertEquals(412000, $cash2023M12, 'Saldo awal kas Desember 2023 harus 412.000');
        $this->assertEquals(13479874, $bank2023M12, 'Saldo awal bank Desember 2023 harus 13.479.874');

        // Filter 2024 Tahunan (akumulasi seluruh mutasi kas & bank sebelum 2024)
        $cash2024Annual = $accounting->getStartingCashBalance(2024, null);
        $bank2024Annual = $accounting->getStartingBankBalance(2024, null);
        $this->assertEquals(3562000, $cash2024Annual, 'Saldo awal kas tahun 2024 harus merupakan saldo akhir per 31 Desember 2023');
        $this->assertEquals(13475874, $bank2024Annual, 'Saldo awal bank tahun 2024 harus merupakan saldo akhir per 31 Desember 2023');
    }

    /**
     * Memverifikasi hasil ekspor Desember 2023 identik dengan angka resmi 12. Lapkeu Bumdesa Desember 2023.xls.
     */
    public function test_december_2023_excel_export_matches_official_reference_workbook(): void
    {
        $konverter = app(KonverterKecamatan::class);
        $filePath = $konverter->exportToFile(2023, 12);

        $this->assertFileExists($filePath);

        $spreadsheet = IOFactory::load($filePath);
        $kas = $spreadsheet->getSheetByName('KAS BUMDESA');
        $dumduk = $spreadsheet->getSheetByName('DUMDUKBUMDESA');
        $jm = $spreadsheet->getSheetByName('JM');
        $lkn = $spreadsheet->getSheetByName('LKN I');
        $lr = $spreadsheet->getSheetByName('LABARUGI');
        $neraca = $spreadsheet->getSheetByName('Neraca');
        $modalUnit = $spreadsheet->getSheetByName('MODAL KE UNIT USAHA');
        $persentase1 = $spreadsheet->getSheetByName('PERSENTASE PEMB PENDAPATAN 1');
        $amprahUsp = $spreadsheet->getSheetByName('AMPRAH USP');

        // 1. KAS BUMDESA (Kas Tunai 111 & Buku Memorial Bank 112)
        $this->assertSame(412000.0, (float) $kas->getCell('G10')->getCalculatedValue());
        $this->assertSame(67500000.0, (float) $kas->getCell('E24')->getCalculatedValue());
        $this->assertSame(64350000.0, (float) $kas->getCell('F24')->getCalculatedValue());
        $this->assertSame(3562000.0, (float) $kas->getCell('G24')->getCalculatedValue());
        $this->assertSame(4000.0, (float) $kas->getCell('E84')->getCalculatedValue());
        $this->assertSame(4000.0, (float) $kas->getCell('F84')->getCalculatedValue());

        // Nama penandatangan diambil dinamis dari database
        $this->assertSame('DRS. H. M. SYUKRI', $kas->getCell('B38')->getValue());
        $this->assertSame('RAUDHAH, S.E.', $kas->getCell('F38')->getValue());

        // 2. DUMDUKBUMDESA & JM kontrol keseimbangan = 0 / BETUL
        $this->assertSame(0.0, (float) $dumduk->getCell('W33')->getCalculatedValue());
        $this->assertSame(0.0, (float) $dumduk->getCell('O69')->getCalculatedValue());
        $this->assertSame('BETUL', $jm->getCell('E46')->getCalculatedValue());

        // 3. LKN I (Saldo Awal, Mutasi, Saldo Akhir sama persis dengan berkas Desember 2023)
        $this->assertSame(1156001672.0, (float) $lkn->getCell('D51')->getCalculatedValue());
        $this->assertSame(1156001672.0, (float) $lkn->getCell('E51')->getCalculatedValue());
        $this->assertSame(131854000.0, (float) $lkn->getCell('F51')->getCalculatedValue());
        $this->assertSame(131854000.0, (float) $lkn->getCell('G51')->getCalculatedValue());
        $this->assertSame(1216151672.0, (float) $lkn->getCell('H51')->getCalculatedValue());
        $this->assertSame(1216151672.0, (float) $lkn->getCell('I51')->getCalculatedValue());

        $this->assertSame(3562000.0, (float) $lkn->getCell('H9')->getCalculatedValue());
        $this->assertSame(13475874.0, (float) $lkn->getCell('H10')->getCalculatedValue());
        $this->assertSame(1153609819.0, (float) $lkn->getCell('H11')->getCalculatedValue());
        $this->assertSame(5380000.0, (float) $lkn->getCell('H12')->getCalculatedValue());
        $this->assertSame(6152000.0, (float) $lkn->getCell('I17')->getCalculatedValue());
        $this->assertSame(1178206819.0, (float) $lkn->getCell('I23')->getCalculatedValue());
        $this->assertSame(11169000.0, (float) $lkn->getCell('I25')->getCalculatedValue());

        // 4. LABARUGI (Bulan Lalu, Bulanan, Kumulatif)
        $this->assertSame(-16494126.0, (float) $lr->getCell('D42')->getCalculatedValue());
        $this->assertSame(-4000.0, (float) $lr->getCell('I42')->getCalculatedValue());
        $this->assertSame(-16498126.0, (float) $lr->getCell('N42')->getCalculatedValue());

        // 5. Neraca (Aktiva == Passiva == 1.176.027.693, Selisih E29 == 0)
        $this->assertSame(1176027693.0, (float) $neraca->getCell('K12')->getCalculatedValue());
        $this->assertSame(1176027693.0, (float) $neraca->getCell('K26')->getCalculatedValue());
        $this->assertSame(0.0, (float) $neraca->getCell('E29')->getCalculatedValue());

        // 6. MODAL KE UNIT USAHA & Bebas #DIV/0! pada PERSENTASE / AMPRAH USP
        $this->assertSame(1096609819.0, (float) $modalUnit->getCell('D10')->getCalculatedValue());
        $this->assertSame(57000000.0, (float) $modalUnit->getCell('E10')->getCalculatedValue());
        $this->assertSame(1153609819.0, (float) $modalUnit->getCell('H10')->getCalculatedValue());
        $this->assertSame(0.0, (float) $persentase1->getCell('B21')->getCalculatedValue());
        $this->assertSame(0.0, (float) $amprahUsp->getCell('D14')->getCalculatedValue());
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
