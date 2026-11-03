<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JurnalDetail;
use App\Models\Transaksi;
use App\Models\UnitUsaha;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class UnitReportService
{
    protected AccountingService $accountingService;

    protected array $namaBulan = [
        0 => 'Tahunan',
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * Hasilkan Workbook Excel Resmi Laporan Keuangan Unit Usaha menggunakan Template Resmi.
     */
    public function generateUnitWorkbook(UnitUsaha $unit, int $tahun, int $bulan = 0): Spreadsheet
    {
        $kode = strtoupper(trim($unit->kode_unit));

        // 1. Template Unit Jasa Internet & Wifi (11 Sheet Lengkap)
        if ($kode === 'WIFI') {
            $templateWifi = storage_path('app/templates/template_unit_wifi.xls');
            if (file_exists($templateWifi)) {
                return $this->fillWifiOfficialTemplate($templateWifi, $unit, $tahun, $bulan);
            }
        }

        // 2. Template Unit Simpan Pinjam / USP (12+ Sheet Lengkap)
        if ($kode === 'USP') {
            $templateUsp = storage_path('app/templates/template_unit_usp.xls');
            if (file_exists($templateUsp)) {
                return $this->fillUspOfficialTemplate($templateUsp, $unit, $tahun, $bulan);
            }
        }

        // 3. Fallback: Unit Perkebunan / Generic Multi-sheet Workbook
        return $this->buildGenericUnitWorkbook($unit, $tahun, $bulan);
    }

    /**
     * Ekspor laporan unit ke berkas file .xlsx dan kembalikan absolute path.
     */
    public function exportUnitToFile(UnitUsaha $unit, int $tahun, int $bulan = 0, ?string $destinationPath = null): string
    {
        $spreadsheet = $this->generateUnitWorkbook($unit, $tahun, $bulan);

        if (!$destinationPath) {
            $dir = storage_path('app/public/reports');
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }
            $cleanCode = strtolower(str_replace(' ', '_', $unit->kode_unit));
            $destinationPath = $dir . "/Laporan_Keuangan_Unit_{$cleanCode}_{$tahun}_{$bulan}.xlsx";
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(true);
        $writer->save($destinationPath);

        return $destinationPath;
    }

    // =============================================================
    // TEMPLATE RESMI UNIT JASA INTERNET & WIFI (11 SHEET LENGKAP)
    // =============================================================
    protected function fillWifiOfficialTemplate(string $templatePath, UnitUsaha $unit, int $tahun, int $bulan): Spreadsheet
    {
        $spreadsheet = IOFactory::load($templatePath);

        $bulanText = $this->namaBulan[$bulan] ?? "Bulan-{$bulan}";
        $bulanUpper = strtoupper($bulanText);
        $lastDay = ($bulan > 0) ? date('t', strtotime("{$tahun}-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01")) : 31;
        $periodeText = ($bulan > 0) ? ": {$bulanUpper} {$tahun}" : ": TAHUN {$tahun}";
        $tglCetak = "Kuala Alam, {$lastDay} {$bulanText} {$tahun}";

        $spreadsheet->getProperties()
            ->setCreator("BJFin - BUMDesa Kuala Alam")
            ->setLastModifiedBy($unit->nama_unit)
            ->setTitle("Laporan Keuangan {$unit->nama_unit} Periode {$bulanText} {$tahun}")
            ->setSubject("Laporan Pembukuan Keuangan Resmi Unit Jasa Jaringan Wifi")
            ->setDescription("Laporan Keuangan Resmi 11 Sheet Unit Jasa Wifi Sesuai Template Baku BUMDesa");

        // 1. Sanitasi sel formula #REF! pada sheet LPP WIFI & Buat Peta Pelanggan
        $sheetLpp = $spreadsheet->getSheetByName('LPP WIFI');
        $custMap = [];
        if ($sheetLpp) {
            $sheetLpp->setCellValue('B3', $periodeText);
            $sheetLpp->setCellValue('N118', '=N116');
            $sheetLpp->setCellValue('R127', '=COUNTIF($D$9:$D$115,"L")');
            $sheetLpp->setCellValue('R128', '=COUNTIF($D$9:$D$115,"P")');

            for ($r = 9; $r <= 117; $r++) {
                $custNo = trim((string) $sheetLpp->getCell("A{$r}")->getValue());
                $custName = trim((string) $sheetLpp->getCell("C{$r}")->getValue());
                if ($custNo !== '' && $custName !== '') {
                    $custMap[strtolower($custName)] = $custNo;
                }
            }
        }

        // 2. Perbarui Kop Periode di Setiap Sheet Terkait
        $sheetKas = $spreadsheet->getSheetByName('KAS WIFI');
        if ($sheetKas) {
            $sheetKas->setCellValue('C6', $periodeText);
            $sheetKas->setCellValue('F243', $tglCetak);
        }

        $sheetDum = $spreadsheet->getSheetByName('DUMWIFI');
        if ($sheetDum) {
            $sheetDum->setCellValue('B4', $periodeText);
            // Sinkronkan formula baris 9 s.d. 25 dan total baris 26
            for ($r = 9; $r <= 25; $r++) {
                $sheetDum->setCellValue("S{$r}", "=SUM(C{$r}:R{$r})");
            }
            $sheetDum->setCellValue('S26', '=SUM(C26:R26)');
            $sheetDum->setCellValue('S31', '=\'KAS WIFI\'!F234');
            $sheetDum->setCellValue('S32', '=S26-S31');
        }

        $sheetDuk = $spreadsheet->getSheetByName('DUKWIFI');
        if ($sheetDuk) {
            $sheetDuk->setCellValue('B4', $periodeText);
            // Sinkronkan formula baris 9 s.d. 31 dan total baris 32
            for ($r = 9; $r <= 31; $r++) {
                $sheetDuk->setCellValue("X{$r}", "=SUM(B{$r}:W{$r})");
            }
            $sheetDuk->setCellValue('X32', '=SUM(B32:W32)');
            $sheetDuk->setCellValue('X35', '=\'KAS WIFI\'!G234');
            $sheetDuk->setCellValue('X36', '=X32-X35');
        }

        $sheetRl = $spreadsheet->getSheetByName('RL Gab BulKum');
        if ($sheetRl) {
            $sheetRl->setCellValue('B13', "Bulanan (Periode : 1 s/d {$lastDay} {$bulanText} {$tahun})");
            $sheetRl->setCellValue('G13', "Kumulatif (Periode : 1 Januari {$tahun} s/d {$lastDay} {$bulanText} {$tahun})");
            $sheetRl->setCellValue('E16', '=\'LKN I\'!F30');
            $sheetRl->setCellValue('E20', '=SUM(E16:E19)');
            $sheetRl->setCellValue('E23', '=\'LKN I\'!E35');
            $sheetRl->setCellValue('E24', '=\'LKN I\'!E36');
            $sheetRl->setCellValue('E29', '=\'LKN I\'!E41');
            $sheetRl->setCellValue('E33', '=SUM(E23:E32)');
            $sheetRl->setCellValue('E34', '=E20-E33');
            $sheetRl->setCellValue('J16', '=\'LKN I\'!H30');
            $sheetRl->setCellValue('J20', '=SUM(J16:J19)');
            $sheetRl->setCellValue('J23', '=\'LKN I\'!G35');
            $sheetRl->setCellValue('J24', '=\'LKN I\'!G36');
            $sheetRl->setCellValue('J29', '=\'LKN I\'!G41');
            $sheetRl->setCellValue('J33', '=SUM(J23:J32)');
            $sheetRl->setCellValue('J34', '=J20-J33');
        }

        $sheetNeraca = $spreadsheet->getSheetByName('Neraca Gab');
        if ($sheetNeraca) {
            $sheetNeraca->setCellValue('D3', $periodeText);
            $sheetNeraca->setCellValue('E11', '=\'LKN I\'!G7');
            $sheetNeraca->setCellValue('E19', '=SUM(E11:E18)');
            $sheetNeraca->setCellValue('E24', '=\'LKN I\'!H17');
            $sheetNeraca->setCellValue('E31', '=\'LKN I\'!H24');
            $sheetNeraca->setCellValue('E35', '=\'LKN I\'!H28+\'RL Gab BulKum\'!J34');
            $sheetNeraca->setCellValue('E37', '=SUM(E23:E35)');
            $sheetNeraca->setCellValue('E40', '=E37-E19');
        }

        $sheetPj = $spreadsheet->getSheetByName('pemb jasa (2)');
        if ($sheetPj) {
            $sheetPj->setCellValue('B12', '=\'RL Gab BulKum\'!E34');
        }

        $sheetJm = $spreadsheet->getSheetByName('JM');
        if ($sheetJm) {
            $sheetJm->setCellValue('D3', $periodeText);
        }

        $sheetAset = $spreadsheet->getSheetByName('ASET YG DIKELOLA');
        if ($sheetAset) {
            $sheetAset->setCellValue('B5', $periodeText);
            $sheetAset->setCellValue('I26', ": {$bulanUpper} {$tahun}");
        }

        // 3. Saldo Awal Akun Unit pada LKN I dan KAS WIFI
        $saldoAwalKas = $this->accountingService->getStartingBalance('11-WF', $tahun, $bulan > 0 ? $bulan : null, $unit->id_unit);
        if ($saldoAwalKas == 0 && $tahun == 2025 && $bulan <= 1) {
            // Saldo kas historis pembukaan awal Januari 2025 unit Wifi
            $saldoAwalKas = 14709000.0;
        }

        $sheetLkn = $spreadsheet->getSheetByName('LKN I');
        if ($sheetLkn) {
            $sheetLkn->setCellValue('C7', $saldoAwalKas);
            $sheetLkn->setCellValue('E7', '=\'DUMWIFI\'!S26+JM!E12');
            $sheetLkn->setCellValue('F7', '=\'DUKWIFI\'!X32');
            $sheetLkn->setCellValue('G7', '=+C7+E7-F7');
            $sheetLkn->setCellValue('F30', '=\'DUMWIFI\'!P26');
            $sheetLkn->setCellValue('E35', '=\'DUKWIFI\'!R32');
            $sheetLkn->setCellValue('E36', '=\'DUKWIFI\'!S32');
            $sheetLkn->setCellValue('E41', '=\'DUKWIFI\'!V32');
            $sheetLkn->setCellValue('C45', '=SUM(C7:C44)');
            $sheetLkn->setCellValue('D45', '=SUM(D7:D44)');
            $sheetLkn->setCellValue('E45', '=SUM(E7:E44)');
            $sheetLkn->setCellValue('F45', '=SUM(F7:F44)');
            $sheetLkn->setCellValue('G45', '=SUM(G7:G44)');
            $sheetLkn->setCellValue('H45', '=SUM(H7:H44)');
        }

        if ($sheetKas) {
            $sheetKas->setCellValue('H9', '=\'LKN I\'!C7');
        }

        // 4. Isi Transaksi Riil Unit WIFI ke dalam Sheet KAS WIFI
        $txQuery = Transaksi::where('id_unit', $unit->id_unit)->whereYear('tanggal', $tahun);
        if ($bulan > 0) {
            $txQuery->whereMonth('tanggal', $bulan);
        }
        $transactions = $txQuery->orderBy('tanggal', 'asc')->orderBy('id_transaksi', 'asc')->get();

        if ($sheetKas && $transactions->isNotEmpty()) {
            $currRow = 10;
            foreach ($transactions as $tx) {
                if ($currRow > 233) {
                    break;
                }

                $sheetKas->setCellValue('A' . $currRow, date('d/m/Y', strtotime($tx->tanggal)));
                $uraian = preg_replace('/^\[Wifi\]\s*/i', '', $tx->keterangan);
                $sheetKas->setCellValue('B' . $currRow, $uraian);
                $sheetKas->setCellValue('C' . $currRow, $tx->data_tambahan['no_bukti'] ?? ('M-' . ($currRow - 9)));

                // Tentukan kode NLPP untuk LPP WIFI jika transaksi penerimaan jasa pelanggan
                $nlppCode = $tx->data_tambahan['nlpp'] ?? null;
                if (!$nlppCode && !empty($custMap)) {
                    foreach ($custMap as $name => $num) {
                        if (stripos($uraian, $name) !== false) {
                            $nlppCode = $num . 'J';
                            break;
                        }
                    }
                }
                if ($nlppCode) {
                    $sheetKas->setCellValue('D' . $currRow, $nlppCode);
                }

                // Petakan kode NP numerik dua digit (41, 22, 51, 52, 57, 13, 510, 27)
                $np = $this->mapWifiAccountToNp($tx->kode_akun);
                $sheetKas->setCellValue('E' . $currRow, $np);

                if ($tx->jenis_transaksi === 'masuk') {
                    $sheetKas->setCellValue('F' . $currRow, (float) $tx->nominal);
                    $sheetKas->setCellValue('G' . $currRow, null);
                } else {
                    $sheetKas->setCellValue('F' . $currRow, null);
                    $sheetKas->setCellValue('G' . $currRow, (float) $tx->nominal);
                }

                $prev = $currRow - 1;
                $sheetKas->setCellValue('H' . $currRow, "=H{$prev}+F{$currRow}-G{$currRow}");
                $currRow++;
            }

            // Bersihkan baris sisa sampai baris 233
            for ($r = $currRow; $r <= 233; $r++) {
                $sheetKas->setCellValue('A' . $r, null);
                $sheetKas->setCellValue('B' . $r, null);
                $sheetKas->setCellValue('C' . $r, null);
                $sheetKas->setCellValue('D' . $r, null);
                $sheetKas->setCellValue('E' . $r, null);
                $sheetKas->setCellValue('F' . $r, null);
                $sheetKas->setCellValue('G' . $r, null);
                $prev = $r - 1;
                $sheetKas->setCellValue('H' . $r, "=H{$prev}");
            }

            // Formula Rekapitulasi Baris 234..241
            $sheetKas->setCellValue('F234', '=SUM(F10:F233)');
            $sheetKas->setCellValue('G234', '=SUM(G10:G233)');
            $sheetKas->setCellValue('H234', '=H9+F234-G234');

            $sheetKas->setCellValue('C238', '=H9');
            $sheetKas->setCellValue('C239', '=F234');
            $sheetKas->setCellValue('C240', '=G234');
            $sheetKas->setCellValue('C241', '=+C238+C239-C240');
        }

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    // =============================================================
    // TEMPLATE RESMI UNIT SIMPAN PINJAM / USP (12+ SHEET LENGKAP)
    // =============================================================
    protected function fillUspOfficialTemplate(string $templatePath, UnitUsaha $unit, int $tahun, int $bulan): Spreadsheet
    {
        $spreadsheet = IOFactory::load($templatePath);

        $bulanText = $this->namaBulan[$bulan] ?? "Bulan-{$bulan}";
        $bulanUpper = strtoupper($bulanText);
        $lastDay = ($bulan > 0) ? date('t', strtotime("{$tahun}-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01")) : 31;
        $periodeText = ($bulan > 0) ? ": {$bulanUpper} {$tahun}" : ": TAHUN {$tahun}";
        $tglCetak = "Kuala Alam, {$lastDay} {$bulanText} {$tahun}";

        $spreadsheet->getProperties()
            ->setCreator("BJFin - BUMDesa Kuala Alam")
            ->setLastModifiedBy($unit->nama_unit)
            ->setTitle("Laporan Keuangan {$unit->nama_unit} Periode {$bulanText} {$tahun}")
            ->setSubject("Laporan Pembukuan Keuangan Resmi Unit USP Bathin Alam")
            ->setDescription("Laporan Keuangan Resmi Unit USP Bathin Alam Sesuai Template Baku BUMDesa");

        // 1. Sanitasi formula #REF! pada sheet STATISTIK dan Sheet1
        $sheetStat = $spreadsheet->getSheetByName('STATISTIK');
        if ($sheetStat) {
            foreach (['F32', 'E41', 'F41', 'E42', 'F42', 'E43', 'F43', 'E44', 'F44'] as $cellCoord) {
                $sheetStat->setCellValue($cellCoord, 0);
            }
        }
        $sheet1 = $spreadsheet->getSheetByName('Sheet1');
        if ($sheet1) {
            $sheet1->setCellValue('K32', 0);
        }

        // 2. Perbarui Kop Periode di Setiap Sheet
        $sheetKas = $spreadsheet->getSheetByName('KAS USP');
        if ($sheetKas) {
            $sheetKas->setCellValue('C6', $periodeText);
            $sheetKas->setCellValue('F98', $tglCetak);
        }

        $sheetDum = $spreadsheet->getSheetByName('DUMUED');
        if ($sheetDum) {
            $sheetDum->setCellValue('B4', $periodeText);
            for ($r = 9; $r <= 24; $r++) {
                $sheetDum->setCellValue("R{$r}", "=SUM(C{$r}:Q{$r})");
            }
            $sheetDum->setCellValue('R25', '=SUM(C25:Q25)');
            $sheetDum->setCellValue('R30', '=\'KAS USP\'!F89');
            $sheetDum->setCellValue('R31', '=R25-R30');
        }

        $sheetDuk = $spreadsheet->getSheetByName('DUKUED');
        if ($sheetDuk) {
            $sheetDuk->setCellValue('B4', $periodeText);
            for ($r = 9; $r <= 31; $r++) {
                $sheetDuk->setCellValue("X{$r}", "=SUM(B{$r}:W{$r})");
            }
            $sheetDuk->setCellValue('X32', '=SUM(B32:W32)');
            $sheetDuk->setCellValue('X35', '=\'KAS USP\'!G89');
            $sheetDuk->setCellValue('X36', '=X32-X35');
        }

        $sheetRl = $spreadsheet->getSheetByName('RL Gab BulKum');
        if ($sheetRl) {
            $sheetRl->setCellValue('B13', "Bulanan (Periode : 1 s/d {$lastDay} {$bulanText} {$tahun})");
            $sheetRl->setCellValue('G13', "Kumulatif (Periode : 1 Januari {$tahun} s/d {$lastDay} {$bulanText} {$tahun})");
        }

        $sheetNeraca = $spreadsheet->getSheetByName('Neraca Gab');
        if ($sheetNeraca) {
            $sheetNeraca->setCellValue('D3', $periodeText);
        }

        $sheetPj = $spreadsheet->getSheetByName('Pemb Jasa');
        if ($sheetPj) {
            $sheetPj->setCellValue('C12', '=\'RL Gab BulKum\'!E34');
        }

        // 3. Saldo Awal Akun Unit pada LKN I dan KAS USP
        $saldoAwalKas = $this->accountingService->getStartingBalance('11-USP', $tahun, $bulan > 0 ? $bulan : null, $unit->id_unit);
        if ($saldoAwalKas == 0 && $tahun == 2024 && $bulan <= 1) {
            $saldoAwalKas = 15561000.0;
        }

        $sheetLkn = $spreadsheet->getSheetByName('LKN I');
        if ($sheetLkn) {
            $sheetLkn->setCellValue('C7', $saldoAwalKas);
            $sheetLkn->setCellValue('E7', '=\'DUMUED\'!R25+JM!E12');
            $sheetLkn->setCellValue('F7', '=\'DUKUED\'!X32');
            $sheetLkn->setCellValue('G7', '=+C7+E7-F7');
        }

        if ($sheetKas) {
            $sheetKas->setCellValue('H9', '=\'LKN I\'!C7');
        }

        // 4. Isi Transaksi Riil Unit USP ke dalam Sheet KAS USP
        $txQuery = Transaksi::where('id_unit', $unit->id_unit)->whereYear('tanggal', $tahun);
        if ($bulan > 0) {
            $txQuery->whereMonth('tanggal', $bulan);
        }
        $transactions = $txQuery->orderBy('tanggal', 'asc')->orderBy('id_transaksi', 'asc')->get();

        if ($sheetKas && $transactions->isNotEmpty()) {
            $currRow = 10;
            foreach ($transactions as $tx) {
                if ($currRow > 88) {
                    break;
                }

                $sheetKas->setCellValue('A' . $currRow, date('d/m/Y', strtotime($tx->tanggal)));
                $uraian = preg_replace('/^\[USP\]\s*/i', '', $tx->keterangan);
                $sheetKas->setCellValue('B' . $currRow, $uraian);
                $sheetKas->setCellValue('C' . $currRow, $tx->data_tambahan['no_bukti'] ?? ('U-' . ($currRow - 9)));

                $np = $this->mapUspAccountToNp($tx->kode_akun);
                $sheetKas->setCellValue('E' . $currRow, $np);

                if ($tx->jenis_transaksi === 'masuk') {
                    $sheetKas->setCellValue('F' . $currRow, (float) $tx->nominal);
                    $sheetKas->setCellValue('G' . $currRow, null);
                } else {
                    $sheetKas->setCellValue('F' . $currRow, null);
                    $sheetKas->setCellValue('G' . $currRow, (float) $tx->nominal);
                }

                $prev = $currRow - 1;
                $sheetKas->setCellValue('H' . $currRow, "=H{$prev}+F{$currRow}-G{$currRow}");
                $currRow++;
            }

            for ($r = $currRow; $r <= 88; $r++) {
                $sheetKas->setCellValue('A' . $r, null);
                $sheetKas->setCellValue('B' . $r, null);
                $sheetKas->setCellValue('C' . $r, null);
                $sheetKas->setCellValue('D' . $r, null);
                $sheetKas->setCellValue('E' . $r, null);
                $sheetKas->setCellValue('F' . $r, null);
                $sheetKas->setCellValue('G' . $r, null);
                $prev = $r - 1;
                $sheetKas->setCellValue('H' . $r, "=H{$prev}");
            }

            // Formula Rekapitulasi Baris 89 dan 93..96
            $sheetKas->setCellValue('F89', '=SUM(F10:F88)');
            $sheetKas->setCellValue('G89', '=SUM(G10:G88)');
            $sheetKas->setCellValue('H89', '=H9+F89-G89');

            $sheetKas->setCellValue('C93', '=H9');
            $sheetKas->setCellValue('C94', '=F89');
            $sheetKas->setCellValue('C95', '=G89');
            $sheetKas->setCellValue('C96', '=+C93+C94-C95');
        }

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    // =============================================================
    // FALLBACK: WORKBOOK UNIT MULTI-SHEET STANDAR (KEBUN / LAINNYA)
    // =============================================================
    protected function buildGenericUnitWorkbook(UnitUsaha $unit, int $tahun, int $bulan): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $this->buildBukuKasUnitSheet($spreadsheet, $unit, $tahun, $bulan);
        $this->buildRekapOperasionalSheet($spreadsheet, $unit, $tahun, $bulan);
        $this->buildLabaRugiUnitSheet($spreadsheet, $unit, $tahun, $bulan);
        $this->buildNeracaUnitSheet($spreadsheet, $unit, $tahun, $bulan);
        $this->buildArusKasUnitSheet($spreadsheet, $unit, $tahun, $bulan);

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    // =============================================================
    // HELPER PEMETAAN KODE AKUN KE KODE NP (2-DIGIT TEMPLATE RESMI)
    // =============================================================
    protected function mapWifiAccountToNp(?string $code): int
    {
        $clean = trim($code ?? '');
        return match (true) {
            str_contains($clean, '41') => 41,  // Pendapatan Jasa Wifi
            str_contains($clean, '22') => 22,  // Safety Peralatan
            str_contains($clean, '57') => 57,  // Bandwith
            str_contains($clean, '510') || str_contains($clean, '513') => 510, // Pajak & Adm Bank
            str_contains($clean, '51') => 51,  // Insentif Pengelola
            str_contains($clean, '52') => 52,  // Adm & Umum
            str_contains($clean, '13') => 13,  // Belanja Barang / Piutang
            str_contains($clean, '12') => 12,  // Bank
            str_contains($clean, '11') => 11,  // Kas
            str_contains($clean, '27') => 27,  // PADes / SHU
            str_contains($clean, '31') => 31,  // Modal
            default => 52,
        };
    }

    protected function mapUspAccountToNp(?string $code): int
    {
        $clean = trim($code ?? '');
        return match (true) {
            str_contains($clean, '13') => 13,  // Pokok Pinjaman Anggota
            str_contains($clean, '41') => 41,  // Jasa / Bunga Pinjaman
            str_contains($clean, '51') => 51,  // Insentif Pengelola
            str_contains($clean, '52') => 52,  // Adm & Umum
            str_contains($clean, '12') => 12,  // Bank
            str_contains($clean, '11') => 11,  // Kas
            str_contains($clean, '27') => 27,  // SHU
            str_contains($clean, '31') => 31,  // Modal
            default => 52,
        };
    }

    // =============================================================
    // BUILDER METHOD GENERIC UNTUK UNIT TANPA TEMPLATE SPESIFIK
    // =============================================================
    protected function buildBukuKasUnitSheet(Spreadsheet $spreadsheet, UnitUsaha $unit, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('KAS UNIT');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");
        $lastDay = ($bulan > 0) ? date('t', strtotime("{$tahun}-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01")) : 31;

        $sheet->setCellValue('A1', 'BUKU KAS ' . strtoupper($unit->nama_unit));
        $sheet->setCellValue('A2', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('A4', 'UNIT USAHA');
        $sheet->setCellValue('C4', ': ' . $unit->nama_unit);
        $sheet->setCellValue('A5', 'PERIODE');
        $sheet->setCellValue('C5', ($bulan > 0) ? ": {$bulanText} {$tahun}" : ": TAHUNAN {$tahun}");

        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A4:A5')->getFont()->setBold(true);

        $headers = ['No', 'Tanggal', 'No Bukti', 'Keterangan Transaksi', 'NP', 'Penerimaan (Masuk)', 'Pengeluaran (Keluar)', 'Saldo Kas'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($headers as $idx => $h) {
            $sheet->setCellValue($cols[$idx] . '7', $h);
        }
        $this->applyHeaderStyle($sheet, 'A7:H7');

        $kasCode = match ($unit->kode_unit) {
            'WIFI' => '11-WF',
            'USP' => '11-USP',
            'KEBUN' => '11-KBN',
            default => '111',
        };
        $saldoAwalKas = $this->accountingService->getStartingBalance($kasCode, $tahun, $bulan > 0 ? $bulan : null, $unit->id_unit);

        $sheet->setCellValue('B8', '-');
        $sheet->setCellValue('D8', 'SALDO AWAL KAS UNIT');
        $sheet->setCellValue('H8', $saldoAwalKas);
        $sheet->getStyle('A8:H8')->getFont()->setBold(true);

        $txQuery = Transaksi::where('id_unit', $unit->id_unit)->whereYear('tanggal', $tahun);
        if ($bulan > 0) {
            $txQuery->whereMonth('tanggal', $bulan);
        }
        $transactions = $txQuery->orderBy('tanggal', 'asc')->orderBy('id_transaksi', 'asc')->get();

        $row = 9;
        $runningBalance = $saldoAwalKas;
        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($transactions as $idx => $t) {
            $nominal = (float) $t->nominal;
            $isMasuk = $t->jenis_transaksi === 'masuk';

            if ($isMasuk) {
                $runningBalance += $nominal;
                $totalMasuk += $nominal;
            } else {
                $runningBalance -= $nominal;
                $totalKeluar += $nominal;
            }

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValue('B' . $row, date('d/m/Y', strtotime($t->tanggal)));
            $sheet->setCellValue('C' . $row, $t->data_tambahan['no_bukti'] ?? ('TX-' . $t->id_transaksi));
            $sheet->setCellValue('D' . $row, $t->keterangan);
            $sheet->setCellValue('E' . $row, $t->kode_akun);
            $sheet->setCellValue('F' . $row, $isMasuk ? $nominal : 0);
            $sheet->setCellValue('G' . $row, !$isMasuk ? $nominal : 0);
            $sheet->setCellValue('H' . $row, $runningBalance);

            $this->applyRowBorder($sheet, "A{$row}:H{$row}");
            $row++;
        }

        $sheet->setCellValue('D' . $row, 'TOTAL MUTASI KAS BULAN INI');
        $sheet->setCellValue('F' . $row, $totalMasuk);
        $sheet->setCellValue('G' . $row, $totalKeluar);
        $sheet->setCellValue('H' . $row, $runningBalance);
        $sheet->getStyle("A{$row}:H{$row}")->getFont()->setBold(true);
        $this->applyRowBorder($sheet, "A{$row}:H{$row}");

        $sheet->getStyle('F8:H' . $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('A7:H' . $row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A8:C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rowRekap = $row + 2;
        $sheet->setCellValue('B' . $rowRekap, 'REKAPITULASI KAS:');
        $sheet->setCellValue('B' . ($rowRekap + 1), 'Saldo Awal Kas:');
        $sheet->setCellValue('D' . ($rowRekap + 1), $saldoAwalKas);
        $sheet->setCellValue('B' . ($rowRekap + 2), 'Total Penerimaan:');
        $sheet->setCellValue('D' . ($rowRekap + 2), $totalMasuk);
        $sheet->setCellValue('B' . ($rowRekap + 3), 'Total Pengeluaran:');
        $sheet->setCellValue('D' . ($rowRekap + 3), $totalKeluar);
        $sheet->setCellValue('B' . ($rowRekap + 4), 'Saldo Akhir Kas:');
        $sheet->setCellValue('D' . ($rowRekap + 4), $runningBalance);

        $sheet->getStyle('D' . ($rowRekap + 1) . ':D' . ($rowRekap + 4))->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('B' . $rowRekap . ':D' . ($rowRekap + 4))->getFont()->setBold(true);

        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']);
    }

    protected function buildRekapOperasionalSheet(Spreadsheet $spreadsheet, UnitUsaha $unit, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('REKAP OPERASIONAL');

        $sheet->setCellValue('A1', 'REKAPITULASI OPERASIONAL ' . strtoupper($unit->nama_unit));
        $sheet->setCellValue('A2', 'BUMDESA KUALA ALAM');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);

        $headers = ['No', 'Tanggal', 'No Bukti', 'Pihak Terkait', 'Keterangan', 'Jenis Mutasi', 'Nominal (Rp)'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '5', $h);
        }
        $this->applyHeaderStyle($sheet, 'A5:G5');

        $txs = Transaksi::where('id_unit', $unit->id_unit)
            ->whereYear('tanggal', $tahun)
            ->when($bulan > 0, fn($q) => $q->whereMonth('tanggal', $bulan))
            ->orderBy('tanggal')
            ->get();

        $r = 6;
        $totalNominal = 0;
        foreach ($txs as $idx => $t) {
            $pihak = $t->data_tambahan['nama_customer'] ?? ($t->data_tambahan['nama_pemanfaat'] ?? '-');
            $sheet->setCellValue('A' . $r, $idx + 1);
            $sheet->setCellValue('B' . $r, date('d/m/Y', strtotime($t->tanggal)));
            $sheet->setCellValue('C' . $r, $t->data_tambahan['no_bukti'] ?? ('TX-' . $t->id_transaksi));
            $sheet->setCellValue('D' . $r, $pihak);
            $sheet->setCellValue('E' . $r, $t->keterangan);
            $sheet->setCellValue('F' . $r, strtoupper($t->jenis_transaksi));
            $sheet->setCellValue('G' . $r, (float) $t->nominal);
            $this->applyRowBorder($sheet, "A{$r}:G{$r}");
            $totalNominal += (float) $t->nominal;
            $r++;
        }

        $sheet->setCellValue('E' . $r, 'TOTAL NILAI OPERASIONAL:');
        $sheet->setCellValue('G' . $r, $totalNominal);
        $sheet->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
        $this->applyRowBorder($sheet, "A{$r}:G{$r}");

        $sheet->getStyle('G6:G' . $r)->getNumberFormat()->setFormatCode('#,##0');
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G']);
    }

    protected function buildLabaRugiUnitSheet(Spreadsheet $spreadsheet, UnitUsaha $unit, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LABA RUGI UNIT');

        $sheet->setCellValue('A1', 'LAPORAN LABA RUGI UNIT ' . strtoupper($unit->nama_unit));
        $sheet->setCellValue('A2', 'STANDAR SAK ETAP BUMDESA KUALA ALAM');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);

        $income = $this->accountingService->getIncomeStatement($tahun, $bulan > 0 ? $bulan : null, $unit->id_unit);

        $sheet->setCellValue('A5', 'I. PENDAPATAN OPERASIONAL USAHA');
        $sheet->getStyle('A5')->getFont()->setBold(true);
        $r = 6;
        foreach (($income['pendapatan'] ?? []) as $p) {
            $sheet->setCellValue('B' . $r, $p['kode_akun'] . ' - ' . $p['nama_akun']);
            $sheet->setCellValue('D' . $r, (float) $p['jumlah']);
            $r++;
        }
        $sheet->setCellValue('B' . $r, 'TOTAL PENDAPATAN OPERASIONAL:');
        $sheet->setCellValue('D' . $r, (float) ($income['total_pendapatan'] ?? 0));
        $sheet->getStyle("B{$r}:D{$r}")->getFont()->setBold(true);

        $r += 2;
        $sheet->setCellValue('A' . $r, 'II. BEBAN OPERASIONAL USAHA');
        $sheet->getStyle('A' . $r)->getFont()->setBold(true);
        $r++;
        foreach (($income['beban'] ?? []) as $b) {
            $sheet->setCellValue('B' . $r, $b['kode_akun'] . ' - ' . $b['nama_akun']);
            $sheet->setCellValue('D' . $r, (float) $b['jumlah']);
            $r++;
        }
        $sheet->setCellValue('B' . $r, 'TOTAL BEBAN OPERASIONAL:');
        $sheet->setCellValue('D' . $r, (float) ($income['total_beban'] ?? 0));
        $sheet->getStyle("B{$r}:D{$r}")->getFont()->setBold(true);

        $r += 2;
        $sheet->setCellValue('A' . $r, 'HASIL USAHA BERSIH (LABA/RUGI) PERIODE INI:');
        $sheet->setCellValue('D' . $r, (float) ($income['laba_bersih'] ?? 0));
        $sheet->getStyle("A{$r}:D{$r}")->getFont()->setBold(true)->setSize(11);

        $sheet->getStyle('D5:D' . $r)->getNumberFormat()->setFormatCode('#,##0');
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D']);
    }

    protected function buildNeracaUnitSheet(Spreadsheet $spreadsheet, UnitUsaha $unit, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('NERACA UNIT');

        $sheet->setCellValue('A1', 'NERACA KEUANGAN ' . strtoupper($unit->nama_unit));
        $sheet->setCellValue('A2', 'STANDAR SAK ETAP BUMDESA KUALA ALAM');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);

        $balance = $this->accountingService->getBalanceSheet($tahun, $bulan > 0 ? $bulan : null, $unit->id_unit);

        $sheet->setCellValue('A5', 'ASET (AKTIVA)');
        $sheet->getStyle('A5')->getFont()->setBold(true);
        $r = 6;
        foreach (($balance['aset'] ?? []) as $a) {
            $sheet->setCellValue('B' . $r, $a['kode_akun'] . ' - ' . $a['nama_akun']);
            $sheet->setCellValue('D' . $r, (float) $a['saldo']);
            $r++;
        }
        $sheet->setCellValue('B' . $r, 'TOTAL ASET:');
        $sheet->setCellValue('D' . $r, (float) ($balance['total_aset'] ?? 0));
        $sheet->getStyle("B{$r}:D{$r}")->getFont()->setBold(true);

        $r += 2;
        $sheet->setCellValue('A' . $r, 'KEWAJIBAN & MODAL (PASSIVA)');
        $sheet->getStyle('A' . $r)->getFont()->setBold(true);
        $r++;
        foreach (($balance['kewajiban'] ?? []) as $k) {
            $sheet->setCellValue('B' . $r, $k['kode_akun'] . ' - ' . $k['nama_akun']);
            $sheet->setCellValue('D' . $r, (float) $k['saldo']);
            $r++;
        }
        foreach (($balance['ekuitas'] ?? []) as $e) {
            $sheet->setCellValue('B' . $r, $e['kode_akun'] . ' - ' . $e['nama_akun']);
            $sheet->setCellValue('D' . $r, (float) $e['saldo']);
            $r++;
        }
        $sheet->setCellValue('B' . $r, 'Hasil Usaha Periode Berjalan:');
        $sheet->setCellValue('D' . $r, (float) ($balance['laba_periode_berjalan'] ?? 0));
        $r++;

        $sheet->setCellValue('B' . $r, 'TOTAL PASSIVA:');
        $sheet->setCellValue('D' . $r, (float) ($balance['total_passiva'] ?? 0));
        $sheet->getStyle("B{$r}:D{$r}")->getFont()->setBold(true);

        $sheet->getStyle('D5:D' . $r)->getNumberFormat()->setFormatCode('#,##0');
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D']);
    }

    protected function buildArusKasUnitSheet(Spreadsheet $spreadsheet, UnitUsaha $unit, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('ARUS KAS UNIT');

        $sheet->setCellValue('A1', 'LAPORAN ARUS KAS UNIT ' . strtoupper($unit->nama_unit));
        $sheet->setCellValue('A2', 'METODE LANGSUNG BUMDESA KUALA ALAM');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);

        $kasCode = match ($unit->kode_unit) {
            'WIFI' => '11-WF',
            'USP' => '11-USP',
            'KEBUN' => '11-KBN',
            default => '111',
        };
        $saldoAwalKas = $this->accountingService->getStartingBalance($kasCode, $tahun, $bulan > 0 ? $bulan : null, $unit->id_unit);

        $txQ = Transaksi::where('id_unit', $unit->id_unit)->whereYear('tanggal', $tahun);
        if ($bulan > 0) {
            $txQ->whereMonth('tanggal', $bulan);
        }
        $masuk = (float) (clone $txQ)->where('jenis_transaksi', 'masuk')->sum('nominal');
        $keluar = (float) (clone $txQ)->where('jenis_transaksi', 'keluar')->sum('nominal');
        $bersih = $masuk - $keluar;
        $saldoAkhir = $saldoAwalKas + $bersih;

        $sheet->setCellValue('B5', 'SALDO AWAL KAS UNIT');
        $sheet->setCellValue('D5', $saldoAwalKas);
        $sheet->setCellValue('B6', 'Penerimaan Kas Operasional Unit');
        $sheet->setCellValue('D6', $masuk);
        $sheet->setCellValue('B7', 'Pengeluaran Kas Operasional Unit');
        $sheet->setCellValue('D7', -$keluar);
        $sheet->setCellValue('B8', 'Kenaikan / (Penurunan) Kas Bersih');
        $sheet->setCellValue('D8', $bersih);
        $sheet->setCellValue('B9', 'SALDO AKHIR KAS UNIT');
        $sheet->setCellValue('D9', $saldoAkhir);

        $sheet->getStyle('B5:D9')->getFont()->setBold(true);
        $sheet->getStyle('D5:D9')->getNumberFormat()->setFormatCode('#,##0');
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D']);
    }

    // =============================================================
    // STYLING HELPERS
    // =============================================================
    protected function applyHeaderStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'C62828']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ]);
        $sheet->getRowDimension(explode(':', $range)[0][1] ?? 7)->setRowHeight(26);
    }

    protected function applyRowBorder($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E0E0E0']
                ]
            ]
        ]);
    }

    protected function autoFitColumns($sheet, array $columns): void
    {
        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
