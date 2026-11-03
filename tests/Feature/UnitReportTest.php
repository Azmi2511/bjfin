<?php

namespace Tests\Feature;

use App\Models\UnitUsaha;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class UnitReportTest extends TestCase
{
    /**
     * Memverifikasi tampilan web laporan saat filter unit usaha dipilih.
     */
    public function test_web_reports_filter_by_unit_usaha(): void
    {
        $direktur = User::where('role', 'direktur')->first() ?? User::factory()->create(['role' => 'direktur']);
        $unitWifi = UnitUsaha::where('kode_unit', 'WIFI')->first();

        $this->assertNotNull($unitWifi);

        $response = $this->actingAs($direktur)->get(route('reports', [
            'tahun' => 2025,
            'bulan' => 'all',
            'id_unit' => $unitWifi->id_unit,
        ]));

        $response->assertStatus(200);

        // Memastikan view menerima variabel unit
        $selectedUnit = $response->viewData('selectedUnit');
        $this->assertNotNull($selectedUnit);
        $this->assertEquals('WIFI', $selectedUnit->kode_unit);

        // Memastikan teks judul dan akun kas khusus unit Wifi tampil
        $response->assertSee('PEMBUKUAN KEUANGAN UNIT USAHA');
        $response->assertSee('11-WF - Saldo Kas Unit Wifi');
        $response->assertSee('12-WF - Saldo Rekening Bank Unit Wifi');
        $response->assertSee('Unduh Excel WIFI');
    }

    /**
     * Memverifikasi unduhan Excel khusus unit usaha menghasilkan multi-sheet resmi operasional unit.
     */
    public function test_download_unit_specific_excel_report(): void
    {
        $direktur = User::where('role', 'direktur')->first() ?? User::factory()->create(['role' => 'direktur']);
        $unitWifi = UnitUsaha::where('kode_unit', 'WIFI')->first();

        $this->assertNotNull($unitWifi);

        $response = $this->actingAs($direktur)->get(route('reports.download-excel', [
            'tahun' => 2025,
            'bulan' => 1,
            'id_unit' => $unitWifi->id_unit,
        ]));

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition') ?? '', 'Laporan_Unit_WIFI_2025_01.xlsx')
        );

        $downloadedFilePath = $response->getFile()->getPathname();
        $this->assertFileExists($downloadedFilePath);

        $spreadsheet = IOFactory::load($downloadedFilePath);
        $sheetNames = $spreadsheet->getSheetNames();
        $this->assertContains('KAS WIFI', $sheetNames);
        $this->assertContains('DUMWIFI', $sheetNames);
        $this->assertContains('DUKWIFI', $sheetNames);
        $this->assertContains('LKN I', $sheetNames);
        $this->assertContains('RL Gab BulKum', $sheetNames);
        $this->assertContains('Neraca Gab', $sheetNames);
        $this->assertContains('pemb jasa (2)', $sheetNames);
        $this->assertContains('LPP WIFI', $sheetNames);

        // Verifikasi kalkulasi riil lintas sheet Wifi
        $kasWifi = $spreadsheet->getSheetByName('KAS WIFI');
        $dumWifi = $spreadsheet->getSheetByName('DUMWIFI');
        $dukWifi = $spreadsheet->getSheetByName('DUKWIFI');
        $lknWifi = $spreadsheet->getSheetByName('LKN I');
        $rlWifi = $spreadsheet->getSheetByName('RL Gab BulKum');
        $neracaWifi = $spreadsheet->getSheetByName('Neraca Gab');
        $pembJasaWifi = $spreadsheet->getSheetByName('pemb jasa (2)');

        // 1. Buku Kas & DUM/DUK
        $this->assertEquals($kasWifi->getCell('F234')->getCalculatedValue(), $dumWifi->getCell('S26')->getCalculatedValue());
        $this->assertEquals($kasWifi->getCell('G234')->getCalculatedValue(), $dukWifi->getCell('X32')->getCalculatedValue());
        $this->assertEquals(0, (float) $dumWifi->getCell('S32')->getCalculatedValue());
        $this->assertEquals(0, (float) $dukWifi->getCell('X36')->getCalculatedValue());

        // 2. LKN I mengambil mutasi Kas dari DUM dan DUK
        $this->assertEquals($dumWifi->getCell('S26')->getCalculatedValue(), $lknWifi->getCell('E7')->getCalculatedValue());
        $this->assertEquals($dukWifi->getCell('X32')->getCalculatedValue(), $lknWifi->getCell('F7')->getCalculatedValue());
        $this->assertEquals($kasWifi->getCell('H234')->getCalculatedValue(), $lknWifi->getCell('G7')->getCalculatedValue());

        // 3. Laba Rugi & Neraca Gabungan terhitung dan seimbang
        $this->assertNotNull($rlWifi->getCell('E20')->getCalculatedValue());
        $this->assertNotNull($rlWifi->getCell('E34')->getCalculatedValue());
        $this->assertEquals($lknWifi->getCell('G7')->getCalculatedValue(), $neracaWifi->getCell('E11')->getCalculatedValue());
        $this->assertEquals($neracaWifi->getCell('E19')->getCalculatedValue(), $neracaWifi->getCell('E37')->getCalculatedValue());

        // 4. Pembagian Jasa
        $this->assertEquals($rlWifi->getCell('E34')->getCalculatedValue(), $pembJasaWifi->getCell('B12')->getCalculatedValue());
    }

    /**
     * Memverifikasi unduhan Excel khusus unit USP menghasilkan sheet resmi sesuai template USP.
     */
    public function test_download_usp_unit_specific_excel_report(): void
    {
        $direktur = User::where('role', 'direktur')->first() ?? User::factory()->create(['role' => 'direktur']);
        $unitUsp = UnitUsaha::where('kode_unit', 'USP')->first();

        $this->assertNotNull($unitUsp);

        $response = $this->actingAs($direktur)->get(route('reports.download-excel', [
            'tahun' => 2024,
            'bulan' => 1,
            'id_unit' => $unitUsp->id_unit,
        ]));

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition') ?? '', 'Laporan_Unit_USP_2024_01.xlsx')
        );

        $downloadedFilePath = $response->getFile()->getPathname();
        $this->assertFileExists($downloadedFilePath);

        $spreadsheet = IOFactory::load($downloadedFilePath);
        $sheetNames = $spreadsheet->getSheetNames();
        $this->assertContains('KAS USP', $sheetNames);
        $this->assertContains('DUMUED', $sheetNames);
        $this->assertContains('DUKUED', $sheetNames);
        $this->assertContains('LKN I', $sheetNames);
        $this->assertContains('RL Gab BulKum', $sheetNames);
        $this->assertContains('Neraca Gab', $sheetNames);

        // Verifikasi kalkulasi riil lintas sheet USP
        $kasUsp = $spreadsheet->getSheetByName('KAS USP');
        $dumUsp = $spreadsheet->getSheetByName('DUMUED');
        $dukUsp = $spreadsheet->getSheetByName('DUKUED');
        $lknUsp = $spreadsheet->getSheetByName('LKN I');

        $this->assertEqualsWithDelta((float) $kasUsp->getCell('F89')->getCalculatedValue(), (float) $dumUsp->getCell('R25')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta((float) $kasUsp->getCell('G89')->getCalculatedValue(), (float) $dukUsp->getCell('X32')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta(0, (float) $dumUsp->getCell('R31')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta(0, (float) $dukUsp->getCell('X36')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta((float) $dumUsp->getCell('R25')->getCalculatedValue(), (float) $lknUsp->getCell('E7')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta((float) $dukUsp->getCell('X32')->getCalculatedValue(), (float) $lknUsp->getCell('F7')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta((float) $kasUsp->getCell('H89')->getCalculatedValue(), (float) $lknUsp->getCell('G7')->getCalculatedValue(), 0.01);
    }

    /**
     * Memverifikasi unduhan Excel untuk konsolidasi/pusat tetap menghasilkan 18 sheet standar resmi kecamatan.
     */
    public function test_download_pusat_excel_report_remains_kecamatan_standard(): void
    {
        $direktur = User::where('role', 'direktur')->first() ?? User::factory()->create(['role' => 'direktur']);

        $response = $this->actingAs($direktur)->get(route('reports.download-excel', [
            'tahun' => 2024,
            'bulan' => 'all',
            'id_unit' => 'all',
        ]));

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition') ?? '', 'Laporan_BUMDes_Kuala_Alam_2024_Tahunan.xlsx')
        );

        $downloadedFilePath = $response->getFile()->getPathname();
        $this->assertFileExists($downloadedFilePath);

        $spreadsheet = IOFactory::load($downloadedFilePath);
        $sheetNames = $spreadsheet->getSheetNames();

        // Verifikasi keberadaan sheet standar kecamatan
        $this->assertContains('DUMDUKBUMDESA', $sheetNames);
        $this->assertContains('KAS BUMDESA', $sheetNames);
        $this->assertContains('LKN I', $sheetNames);
        $this->assertContains('Neraca', $sheetNames);
    }
}
