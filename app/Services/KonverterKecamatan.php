<?php

namespace App\Services;

use App\Models\Transaksi;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Models\ChartOfAccount;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Exception;

class KonverterKecamatan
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
     * Menghasilkan Workbook Excel Resmi BUMDesa Standar Pemerintah Kecamatan Bengkalis (18 Sheet Lengkap).
     */
    public function generateOfficialWorkbook(int $tahun, int $bulan): Spreadsheet
    {
        $indukPath = storage_path('app/templates/LAPKEU INDUK BUMDESA PP 11.xls');
        if (file_exists($indukPath)) {
            return $this->fillIndukKasTunaiSheet($indukPath, $tahun, $bulan);
        }

        $templatePath = storage_path('app/templates/LAPKEU INDUK BUMDESA PP 11.xls');
        if (!file_exists($templatePath)) {
            $templatePath = storage_path('app/templates/LAPKEU INDUK BUMDESA PP 11.xls');
        }

        if (file_exists($templatePath)) {
            return $this->fillOfficialTemplate($templatePath, $tahun, $bulan);
        }

        return $this->buildWorkbookFromScratch($tahun, $bulan);
    }

    /**
     * Mengisi Master Template Resmi Pemerintah 18 Sheet dengan data dinamis tanpa mengubah format/warna asli.
     */
    /**
     * Ambil nama Direktur dan Bendahara Umum aktif dari database tanpa embel-embel jabatan dalam kurung.
     *
     * @return array{direktur: string, bendahara: string}
     */
    protected function getOfficialSignatories(): array
    {
        $rawDirektur = User::where('role', 'direktur')->orderBy('id')->value('nama') ?? 'DIREKTUR BUMDESA';
        $rawBendahara = User::where('role', 'bendahara_umum')->orderBy('id')->value('nama') ?? 'BENDAHARA UMUM';

        $cleanName = static function (string $name): string {
            $stripped = trim((string) preg_replace('/\s*\([^)]*\)\s*/', ' ', $name));

            return mb_strtoupper($stripped !== '' ? $stripped : $name);
        };

        return [
            'direktur' => $cleanName($rawDirektur),
            'bendahara' => $cleanName($rawBendahara),
        ];
    }

    /**
     * Petakan kode akun transaksi ke kode akun konsolidasi resmi template kecamatan.
     */
    protected function mapToConsolidatedCode(?string $rawCode, string $jenisTransaksi, ?string $kodeUnit = null): string
    {
        $code = trim($rawCode ?? '');
        if (is_numeric($code) && strlen($code) === 3) {
            return $code;
        }

        if ($jenisTransaksi === 'masuk') {
            if (str_contains($code, 'USP')) {
                return '414';
            }
            if (str_contains($code, 'WF')) {
                return '417';
            }
            if (str_contains($code, 'KBN')) {
                return '415';
            }

            return '411';
        }

        if (str_contains($code, '51-USP')) {
            return '521';
        }
        if (str_contains($code, '51-WF')) {
            return '522';
        }
        if (str_contains($code, '51-KBN')) {
            return '523';
        }
        if (str_contains($code, '513') || str_contains($code, '510-WF')) {
            return '525';
        }
        if (str_contains($code, 'USP') || str_contains($code, 'WF') || str_contains($code, 'KBN')) {
            return '517';
        }

        return '512';
    }

    /**
     * Pisahkan transaksi Kantor Pusat BUMDesa menjadi baris Buku Kas Tunai (111) dan baris Buku Memorial (112 & Non-Kas).
     *
     * @return array{kas_entries: array<int, array<string, mixed>>, memorial_lines: array<int, array<string, mixed>>}
     */
    protected function collectCentralKasAndMemorialEntries(int $tahun, int $bulan, int $pusatId): array
    {
        $query = Transaksi::with(['journal.details', 'unit'])
            ->where('id_unit', $pusatId)
            ->whereYear('tanggal', $tahun)
            ->where('status', 'disetujui');

        if ($bulan > 0) {
            $query->whereMonth('tanggal', $bulan);
        }

        $txs = $query->orderBy('tanggal', 'asc')->orderBy('id_transaksi', 'asc')->get();

        $kasEntries = [];
        $memorialLines = [];

        foreach ($txs as $tx) {
            $meta = $tx->data_tambahan ?? [];
            $defaultPrefix = $tx->jenis_transaksi === 'masuk' ? 'M-' : 'K-';
            $noBukti = $meta['no_bukti'] ?? ($defaultPrefix . str_pad((string) $tx->id_transaksi, 3, '0', STR_PAD_LEFT));
            $tglStr = $tx->tanggal->format('Y-m-d');
            $details = $tx->journal?->details ?? collect();

            if ($details->isNotEmpty()) {
                $kasDetail = $details->firstWhere('kode_akun', '111');
                if ($kasDetail !== null) {
                    $counterDetail = $details->first(fn ($d) => $d->kode_akun !== '111') ?? $kasDetail;
                    $masuk = (float) $kasDetail->debit > 0 ? (float) $kasDetail->debit : null;
                    $keluar = (float) $kasDetail->kredit > 0 ? (float) $kasDetail->kredit : null;
                    $kodeLawan = $this->mapToConsolidatedCode($counterDetail->kode_akun, $tx->jenis_transaksi, $tx->unit?->kode_unit);

                    $kasEntries[] = [
                        'tanggal' => $tglStr,
                        'uraian' => $tx->keterangan,
                        'no_bukti' => $noBukti,
                        'kode' => (int) $kodeLawan,
                        'masuk' => $masuk,
                        'keluar' => $keluar,
                    ];

                    continue;
                }

                foreach ($details as $detail) {
                    $kode = $this->mapToConsolidatedCode($detail->kode_akun, $tx->jenis_transaksi, $tx->unit?->kode_unit);
                    $memorialLines[] = [
                        'tanggal' => $tglStr,
                        'uraian' => $tx->keterangan,
                        'no_bukti' => $noBukti,
                        'kode' => (int) $kode,
                        'debit' => (float) $detail->debit > 0 ? (float) $detail->debit : null,
                        'kredit' => (float) $detail->kredit > 0 ? (float) $detail->kredit : null,
                    ];
                }

                continue;
            }

            $tipeBuku = $meta['tipe_buku'] ?? 'kas';
            $rekeningKas = $meta['rekening_kas'] ?? '111';
            $kodeAkun = (int) $this->mapToConsolidatedCode($tx->kode_akun ?? '', $tx->jenis_transaksi, $tx->unit?->kode_unit);
            $nom = (float) $tx->nominal;

            if ($tipeBuku === 'memorial' && ! empty($meta['akun_debit']) && ! empty($meta['akun_kredit'])) {
                $memorialLines[] = [
                    'tanggal' => $tglStr,
                    'uraian' => $tx->keterangan,
                    'no_bukti' => $noBukti,
                    'kode' => (int) $meta['akun_debit'],
                    'debit' => $nom,
                    'kredit' => null,
                ];
                $memorialLines[] = [
                    'tanggal' => $tglStr,
                    'uraian' => $tx->keterangan,
                    'no_bukti' => $noBukti,
                    'kode' => (int) $meta['akun_kredit'],
                    'debit' => null,
                    'kredit' => $nom,
                ];
            } elseif ($rekeningKas === '112' && $kodeAkun !== 111) {
                if ($tx->jenis_transaksi === 'masuk') {
                    $memorialLines[] = ['tanggal' => $tglStr, 'uraian' => $tx->keterangan, 'no_bukti' => $noBukti, 'kode' => 112, 'debit' => $nom, 'kredit' => null];
                    $memorialLines[] = ['tanggal' => $tglStr, 'uraian' => $tx->keterangan, 'no_bukti' => $noBukti, 'kode' => $kodeAkun, 'debit' => null, 'kredit' => $nom];
                } else {
                    $memorialLines[] = ['tanggal' => $tglStr, 'uraian' => $tx->keterangan, 'no_bukti' => $noBukti, 'kode' => $kodeAkun, 'debit' => $nom, 'kredit' => null];
                    $memorialLines[] = ['tanggal' => $tglStr, 'uraian' => $tx->keterangan, 'no_bukti' => $noBukti, 'kode' => 112, 'debit' => null, 'kredit' => $nom];
                }
            } else {
                $kasEntries[] = [
                    'tanggal' => $tglStr,
                    'uraian' => $tx->keterangan,
                    'no_bukti' => $noBukti,
                    'kode' => $kodeAkun,
                    'masuk' => $tx->jenis_transaksi === 'masuk' ? $nom : null,
                    'keluar' => $tx->jenis_transaksi === 'keluar' ? $nom : null,
                ];
            }
        }

        return [
            'kas_entries' => $kasEntries,
            'memorial_lines' => $memorialLines,
        ];
    }

    /**
     * Mengisi tabel Kas Tunai pada sheet KAS BUMDESA dari transaksi Kantor Pusat.
     * Baris 82-109 (Buku Memorial, termasuk rumus Bank) dan seluruh sheet lain dibiarkan seperti template.
     */
    protected function fillIndukKasTunaiSheet(string $templatePath, int $tahun, int $bulan): Spreadsheet
    {
        $spreadsheet = IOFactory::load($templatePath);

        $bulanText = $this->namaBulan[$bulan] ?? "Bulan-{$bulan}";
        $bulanUpper = strtoupper($bulanText);

        $spreadsheet->getProperties()
            ->setCreator('BJFin (Bandar Jaya Financial) - BUMDesa Kuala Alam')
            ->setLastModifiedBy('Direktur / Bendahara Umum BUMDesa')
            ->setTitle("Laporan Keuangan BJFin Periode {$bulanText} {$tahun}")
            ->setSubject('Laporan Pertanggungjawaban Keuangan Standar Pemerintah')
            ->setDescription('Format LAPKEU INDUK BUMDESA PP 11. Sheet KAS BUMDESA hanya diisi pada tabel Kas Tunai.');

        $sheetKas = $spreadsheet->getSheetByName('KAS BUMDESA');
        if ($sheetKas === null) {
            throw new Exception('Sheet KAS BUMDESA tidak ditemukan pada template LAPKEU INDUK BUMDESA.');
        }

        $sheetKas->setCellValue('C7', ($bulan > 0) ? ": {$bulanUpper} {$tahun}" : ": TAHUNAN {$tahun}");

        $pusatId = (int) (UnitUsaha::where('kode_unit', 'PUSAT')->value('id_unit') ?? 1);
        $kasEntries = $this->collectCentralKasAndMemorialEntries($tahun, $bulan, $pusatId)['kas_entries'];

        $firstDataRow = 11;
        $lastDataRow = 49;
        $capacity = $lastDataRow - $firstDataRow + 1;

        if (count($kasEntries) > $capacity) {
            throw new Exception('Jumlah baris Kas Tunai melebihi kapasitas template (baris 11-49). Buku Memorial tidak digeser.');
        }

        for ($i = 0; $i < $capacity; $i++) {
            $row = $firstDataRow + $i;
            if ($i < count($kasEntries)) {
                $entry = $kasEntries[$i];
                $sheetKas->setCellValue('A' . $row, $entry['tanggal']);
                $sheetKas->setCellValue('B' . $row, $entry['uraian']);
                $sheetKas->setCellValue('C' . $row, $entry['no_bukti']);
                $sheetKas->setCellValue('D' . $row, $entry['kode']);
                $sheetKas->setCellValue('E' . $row, $entry['masuk']);
                $sheetKas->setCellValue('F' . $row, $entry['keluar']);
            } else {
                foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $column) {
                    $sheetKas->setCellValue($column . $row, null);
                }
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Mengisi Master Template Resmi Pemerintah 18 Sheet dengan data dinamis tanpa mengubah format/warna asli.
     */
    protected function fillOfficialTemplate(string $templatePath, int $tahun, int $bulan): Spreadsheet
    {
        $spreadsheet = IOFactory::load($templatePath);

        $bulanText = $this->namaBulan[$bulan] ?? "Bulan-{$bulan}";
        $bulanUpper = strtoupper($bulanText);
        $lastDay = ($bulan > 0) ? (int) date('t', strtotime("{$tahun}-" . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . '-01')) : 31;
        $pusatId = (int) (UnitUsaha::where('kode_unit', 'PUSAT')->value('id_unit') ?? 1);
        $signatories = $this->getOfficialSignatories();

        $spreadsheet->getProperties()
            ->setCreator('BJFin (Bandar Jaya Financial) - BUMDesa Kuala Alam')
            ->setLastModifiedBy('Direktur / Bendahara Umum BUMDesa')
            ->setTitle("Laporan Keuangan BJFin Periode {$bulanText} {$tahun}")
            ->setSubject('Laporan Pertanggungjawaban Keuangan Standar Pemerintah')
            ->setDescription('Format Resmi Laporan BUMDesa Kecamatan Bengkalis Standar Real Template (18 Sheet Lengkap) via BJFin');

        $bulanFilter = $bulan > 0 ? $bulan : null;
        $periodStartDate = ($bulan > 0)
            ? sprintf('%04d-%02d-01', $tahun, $bulan)
            : sprintf('%04d-01-01', $tahun);
        $yearStartDate = sprintf('%04d-01-01', $tahun);

        $partitioned = $this->collectCentralKasAndMemorialEntries($tahun, $bulan, $pusatId);
        $kasEntries = $partitioned['kas_entries'];
        $memorialLines = $partitioned['memorial_lines'];

        $lastTxRow = 23;
        $totalKasRow = 24;
        $memStart = 56;
        $memEnd = 83;

        if ($sheetKas = $spreadsheet->getSheetByName('KAS BUMDESA')) {
            $sheetKas->setCellValue('C7', ($bulan > 0) ? ": {$bulanUpper} {$tahun}" : ": TAHUNAN {$tahun}");
            $sheetKas->setCellValue('G10', "='LKN I'!D9");

            $kasCount = count($kasEntries);
            $startRow = 11;
            $maxTemplateRows = 13;

            if ($kasCount > $maxTemplateRows) {
                $extraKasRows = $kasCount - $maxTemplateRows;
                $sheetKas->insertNewRowBefore(24, $extraKasRows);
                $lastTxRow = 11 + $kasCount - 1;
                $totalKasRow = 24 + $extraKasRows;
            }

            $rowsToFill = max($maxTemplateRows, $kasCount);
            for ($i = 0; $i < $rowsToFill; $i++) {
                $r = $startRow + $i;
                if ($i < $kasCount) {
                    $entry = $kasEntries[$i];
                    $sheetKas->setCellValue('A' . $r, $entry['tanggal']);
                    $sheetKas->setCellValue('B' . $r, $entry['uraian']);
                    $sheetKas->setCellValue('C' . $r, $entry['no_bukti']);
                    $sheetKas->setCellValue('D' . $r, $entry['kode']);
                    $sheetKas->setCellValue('E' . $r, $entry['masuk']);
                    $sheetKas->setCellValue('F' . $r, $entry['keluar']);
                } else {
                    $sheetKas->setCellValue('A' . $r, null);
                    $sheetKas->setCellValue('B' . $r, null);
                    $sheetKas->setCellValue('C' . $r, null);
                    $sheetKas->setCellValue('D' . $r, null);
                    $sheetKas->setCellValue('E' . $r, null);
                    $sheetKas->setCellValue('F' . $r, null);
                }
                $sheetKas->setCellValue('G' . $r, '=G' . ($r - 1) . "+E{$r}-F{$r}");
            }

            $sheetKas->setCellValue('E' . $totalKasRow, "=SUM(E11:E{$lastTxRow})");
            $sheetKas->setCellValue('F' . $totalKasRow, "=SUM(F11:F{$lastTxRow})");
            $sheetKas->setCellValue('G' . $totalKasRow, "=G10+E{$totalKasRow}-F{$totalKasRow}");

            $offset = $totalKasRow - 24;
            $ttdDateLabel = ($bulan > 0) ? "Kuala Alam, {$lastDay} {$bulanText} {$tahun}" : "Kuala Alam, 31 Desember {$tahun}";
            $sheetKas->setCellValue('E' . (33 + $offset), $ttdDateLabel);
            $sheetKas->setCellValue('B' . (38 + $offset), $signatories['direktur']);
            $sheetKas->setCellValue('F' . (38 + $offset), $signatories['bendahara']);

            // Isi Buku Memorial BUMDESA di bagian bawah sheet KAS BUMDESA
            $memStart = 56 + $offset;
            $templateMemCapacity = 28; // baris 56..83 pada template standar
            $memCount = count($memorialLines);
            $extraMemRows = max(0, $memCount - $templateMemCapacity);
            if ($extraMemRows > 0) {
                $sheetKas->insertNewRowBefore(84 + $offset, $extraMemRows);
            }
            $memEnd = 83 + $offset + $extraMemRows;
            $memTotalRow = 84 + $offset + $extraMemRows;

            // Bersihkan baris kosong 55 + offset bila ada sisa template
            foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $colClear) {
                $sheetKas->setCellValue($colClear . (55 + $offset), null);
            }

            $memRowsToWrite = max($templateMemCapacity, $memCount);
            for ($m = 0; $m < $memRowsToWrite; $m++) {
                $mr = $memStart + $m;
                if ($m < $memCount) {
                    $mLine = $memorialLines[$m];
                    $sheetKas->setCellValue('A' . $mr, $mLine['tanggal']);
                    $sheetKas->setCellValue('B' . $mr, $mLine['uraian']);
                    $sheetKas->setCellValue('C' . $mr, $mLine['no_bukti']);
                    $sheetKas->setCellValue('D' . $mr, $mLine['kode']);
                    $sheetKas->setCellValue('E' . $mr, $mLine['debit']);
                    $sheetKas->setCellValue('F' . $mr, $mLine['kredit']);
                } else {
                    $sheetKas->setCellValue('A' . $mr, null);
                    $sheetKas->setCellValue('B' . $mr, null);
                    $sheetKas->setCellValue('C' . $mr, null);
                    $sheetKas->setCellValue('D' . $mr, null);
                    $sheetKas->setCellValue('E' . $mr, null);
                    $sheetKas->setCellValue('F' . $mr, null);
                }
            }

            $sheetKas->setCellValue('B' . $memTotalRow, 'Jumlah');
            $sheetKas->setCellValue('E' . $memTotalRow, "=SUM(E{$memStart}:E{$memEnd})");
            $sheetKas->setCellValue('F' . $memTotalRow, "=SUM(F{$memStart}:F{$memEnd})");
        }

        if ($sheetDumduk = $spreadsheet->getSheetByName('DUMDUKBUMDESA')) {
            $sheetDumduk->setCellValue('B4', ($bulan > 0) ? ": {$bulanUpper} {$tahun}" : ": TAHUNAN {$tahun}");
        }

        // LKN I: isi seluruh Saldo Awal (Neraca + Akumulasi Pendapatan & Biaya s/d bulan lalu) tanpa menyisakan angka tahun lain
        if ($sheetLkn = $spreadsheet->getSheetByName('LKN I')) {
            $sheetLkn->setCellValue('B3', "Tahun {$tahun}");

            $asetDebitRows = [9 => '111', 10 => '112', 11 => '113', 12 => '117'];
            foreach ($asetDebitRows as $rowIdx => $code) {
                $sheetLkn->setCellValue("D{$rowIdx}", $this->accountingService->getStartingBalance($code, $tahun, $bulanFilter, $pusatId));
            }
            // Akumulasi Penyusutan (118) bertipe Kredit namun berada di kolom D Aktiva sebagai pengurang nilai buku
            $akPenyAwal = $this->accountingService->getStartingBalance('118', $tahun, $bulanFilter, $pusatId);
            $sheetLkn->setCellValue('D13', $akPenyAwal != 0 ? -$akPenyAwal : 0);

            $kewajibanModalRows = [
                15 => '212', 16 => '213', 17 => '214', 18 => '215', 19 => '216', 20 => '217', 21 => '218',
                23 => '311', 24 => '312', 25 => '313', 26 => '314',
            ];
            foreach ($kewajibanModalRows as $rowIdx => $code) {
                $sheetLkn->setCellValue("E{$rowIdx}", $this->accountingService->getStartingBalance($code, $tahun, $bulanFilter, $pusatId));
            }

            $akumLaba315 = $this->accountingService->getStartingBalance('315', $tahun, $bulanFilter, $pusatId);
            $pendapatanRows = [29 => '411', 30 => '412', 31 => '413', 32 => '414', 33 => '415', 34 => '416', 35 => '417', 36 => '418'];
            $biayaRows = [
                38 => '511', 39 => '512', 40 => '513', 41 => '516', 42 => '517', 43 => '518',
                44 => '519', 45 => '520', 46 => '521', 47 => '522', 48 => '523', 49 => '524', 50 => '525',
            ];

            if ($tahun <= 2023) {
                // Tahun 2023 mengikuti format buku arsip asli yang membawa akumulasi awal 413/512/513 di LKN I
                $sheetLkn->setCellValue('E27', $akumLaba315);
                foreach ($pendapatanRows as $rowIdx => $code) {
                    $sheetLkn->setCellValue("E{$rowIdx}", $this->accountingService->getStartingBalance($code, $tahun, $bulanFilter, $pusatId));
                }
                foreach ($biayaRows as $rowIdx => $code) {
                    $sheetLkn->setCellValue("D{$rowIdx}", $this->accountingService->getStartingBalance($code, $tahun, $bulanFilter, $pusatId));
                }
            } else {
                // Tahun >= 2024 menutup laba/rugi tahun-tahun sebelumnya ke 315 (Akum. Laba), dan menghitung YTD tahun berjalan
                $priorYearsNetIncome = $this->accountingService->getCumulativeNetIncomeBefore($yearStartDate, $pusatId);
                $sheetLkn->setCellValue('E27', $akumLaba315 + $priorYearsNetIncome);

                foreach ($pendapatanRows as $rowIdx => $code) {
                    $ytd = ($bulan > 1)
                        ? $this->accountingService->getPeriodRangeNetBalance($code, $yearStartDate, $periodStartDate, $pusatId)
                        : 0.0;
                    $sheetLkn->setCellValue("E{$rowIdx}", $ytd);
                }
                foreach ($biayaRows as $rowIdx => $code) {
                    $ytd = ($bulan > 1)
                        ? $this->accountingService->getPeriodRangeNetBalance($code, $yearStartDate, $periodStartDate, $pusatId)
                        : 0.0;
                    $sheetLkn->setCellValue("D{$rowIdx}", $ytd);
                }
            }
        }

        if ($sheetLr = $spreadsheet->getSheetByName('LABARUGI')) {
            if ($bulan > 0) {
                $sheetLr->setCellValue('F13', "Bulanan (Periode : 1 s/d {$lastDay} {$bulanText} {$tahun})");
                $sheetLr->setCellValue('K13', "Kumulatif (Periode : 1 Januari s/d {$lastDay} {$bulanText} {$tahun})");
            } else {
                $sheetLr->setCellValue('F13', "Tahunan (Periode : 1 Januari s/d 31 Desember {$tahun})");
                $sheetLr->setCellValue('K13', "Kumulatif (Periode : 1 Januari s/d 31 Desember {$tahun})");
            }
        }

        if ($sheetCover = $spreadsheet->getSheetByName('COVER')) {
            $sheetCover->setCellValue('B14', 'LAPORAN KEUANGAN BUMDESA KUALA ALAM BANDAR JAYA');
            $sheetCover->setCellValue('B15', 'DESA KUALA ALAM');
            $sheetCover->setCellValue('B16', ($bulan > 0) ? "BULAN {$bulanUpper} {$tahun}" : "TAHUN {$tahun}");
            $sheetCover->setCellValue('B17', 'KECAMATAN BENGKALIS');
            $sheetCover->setCellValue('B18', 'KABUPATEN BENGKALIS');
        }

        if ($sheetAmprah = $spreadsheet->getSheetByName('AMPRAH')) {
            $sheetAmprah->setCellValue('A3', 'BUMDesa KUALA ALAM BANDAR JAYA');
            $sheetAmprah->setCellValue('A4', ($bulan > 0) ? "{$bulanUpper} {$tahun}" : "TAHUN {$tahun}");
            $sheetAmprah->setCellValue('B12', $signatories['direktur']);
            $sheetAmprah->setCellValue('B14', $signatories['bendahara']);
            $sheetAmprah->setCellValue('D19', ($bulan > 0) ? "Kuala Alam, {$lastDay} {$bulanText} {$tahun}" : "Kuala Alam, 31 Desember {$tahun}");
            $sheetAmprah->setCellValue('A28', $signatories['direktur']);
            $sheetAmprah->setCellValue('D28', $signatories['bendahara']);
        }

        if ($sheetAmprahUsp = $spreadsheet->getSheetByName('AMPRAH USP')) {
            $sheetAmprahUsp->setCellValue('A4', ($bulan > 0) ? "{$bulanUpper} {$tahun}" : "TAHUN {$tahun}");
            $sheetAmprahUsp->setCellValue('D18', ($bulan > 0) ? "Kuala Alam, {$lastDay} {$bulanText} {$tahun}" : "Kuala Alam, 31 Desember {$tahun}");
            $sheetAmprahUsp->setCellValue('A27', $signatories['direktur']);
            $sheetAmprahUsp->setCellValue('D27', $signatories['bendahara']);
        }

        $this->populateModalAndInventarisSheets($spreadsheet, $tahun, $bulan, $pusatId, $periodStartDate);
        $this->linkSheetsToKas($spreadsheet, $totalKasRow, $memStart, $memEnd);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Isi rincian sheet pendukung (MODAL KE UNIT USAHA, MODAL, PERUBAHAN MODAL PERMENDES, INV) secara dinamis.
     */
    protected function populateModalAndInventarisSheets(
        Spreadsheet $spreadsheet,
        int $tahun,
        int $bulan,
        int $pusatId,
        string $periodStartDate
    ): void {
        $endDate = ($bulan > 0)
            ? Carbon::create($tahun, $bulan, 1)->endOfMonth()->format('Y-m-d')
            : sprintf('%04d-12-31', $tahun);

        // 1. MODAL KE UNIT USAHA (rincian penyaluran akun 113 per unit tujuan)
        if ($sheetModalUnit = $spreadsheet->getSheetByName('MODAL KE UNIT USAHA')) {
            $openingModalUnit = $this->accountingService->getStartingBalance('113', 2023, 1, $pusatId);

            $priorUnitTx = Transaksi::where('id_unit', $pusatId)
                ->where('kode_akun', '113')
                ->where('status', 'disetujui')
                ->where('tanggal', '<', $periodStartDate)
                ->get();

            $periodUnitTx = Transaksi::where('id_unit', $pusatId)
                ->where('kode_akun', '113')
                ->where('status', 'disetujui')
                ->whereYear('tanggal', $tahun)
                ->when($bulan > 0, fn ($q) => $q->whereMonth('tanggal', $bulan))
                ->get();

            $unitBuckets = [
                'USP' => ['lalu' => $openingModalUnit, 'tambah' => 0.0, 'tarik' => 0.0],
                'WIFI' => ['lalu' => 0.0, 'tambah' => 0.0, 'tarik' => 0.0],
                'KEBUN' => ['lalu' => 0.0, 'tambah' => 0.0, 'tarik' => 0.0],
            ];

            $resolveTargetUnit = static function (Transaksi $tx): string {
                $target = strtoupper((string) ($tx->data_tambahan['unit_tujuan'] ?? ''));
                if (in_array($target, ['USP', 'WIFI', 'KEBUN'], true)) {
                    return $target;
                }
                $ket = strtoupper($tx->keterangan);
                if (str_contains($ket, 'WIFI') || str_contains($ket, 'JASA')) {
                    return 'WIFI';
                }
                if (str_contains($ket, 'KEBUN') || str_contains($ket, 'NANAS') || str_contains($ket, 'PERTANIAN')) {
                    return 'KEBUN';
                }

                return 'USP';
            };

            foreach ($priorUnitTx as $tx) {
                $uKey = $resolveTargetUnit($tx);
                $delta = ($tx->jenis_transaksi === 'keluar') ? (float) $tx->nominal : -(float) $tx->nominal;
                $unitBuckets[$uKey]['lalu'] += $delta;
            }

            foreach ($periodUnitTx as $tx) {
                $uKey = $resolveTargetUnit($tx);
                if ($tx->jenis_transaksi === 'keluar') {
                    $unitBuckets[$uKey]['tambah'] += (float) $tx->nominal;
                } else {
                    $unitBuckets[$uKey]['tarik'] += (float) $tx->nominal;
                }
            }

            $sheetModalUnit->setCellValue('B10', 'USP');
            $sheetModalUnit->setCellValue('D10', $unitBuckets['USP']['lalu']);
            $sheetModalUnit->setCellValue('E10', $unitBuckets['USP']['tambah']);
            $sheetModalUnit->setCellValue('G10', $unitBuckets['USP']['tarik']);

            $sheetModalUnit->setCellValue('B13', 'Wifi / Jasa');
            $sheetModalUnit->setCellValue('D13', $unitBuckets['WIFI']['lalu']);
            $sheetModalUnit->setCellValue('E13', $unitBuckets['WIFI']['tambah']);
            $sheetModalUnit->setCellValue('G13', $unitBuckets['WIFI']['tarik']);

            $sheetModalUnit->setCellValue('B16', 'Perkebunan');
            $sheetModalUnit->setCellValue('D16', $unitBuckets['KEBUN']['lalu']);
            $sheetModalUnit->setCellValue('E16', $unitBuckets['KEBUN']['tambah']);
            $sheetModalUnit->setCellValue('G16', $unitBuckets['KEBUN']['tarik']);
        }

        // 2. MODAL (Penyertaan Modal Desa 311, Pihak Lain/Provinsi/BKK 312, Cad. Pengembangan 313)
        if ($sheetModal = $spreadsheet->getSheetByName('MODAL')) {
            $awal311 = $this->accountingService->getStartingBalance('311', $tahun, $bulan > 0 ? $bulan : null, $pusatId);
            $awal312 = $this->accountingService->getStartingBalance('312', $tahun, $bulan > 0 ? $bulan : null, $pusatId);
            $awal313 = $this->accountingService->getStartingBalance('313', $tahun, $bulan > 0 ? $bulan : null, $pusatId);

            $sheetModal->setCellValue('D11', $awal311);
            $sheetModal->setCellValue('E11', "='LKN I'!G23-'LKN I'!F23");
            $sheetModal->setCellValue('H11', '=SUM(D11:G11)');

            $sheetModal->setCellValue('D12', $awal312);
            $sheetModal->setCellValue('E12', "='LKN I'!G24-'LKN I'!F24");
            $sheetModal->setCellValue('H12', '=SUM(D12:G12)');

            $sheetModal->setCellValue('D13', 0);
            $sheetModal->setCellValue('H13', '=SUM(D13:G13)');

            $sheetModal->setCellValue('D14', $awal313);
            $sheetModal->setCellValue('E14', "='LKN I'!G25");
            $sheetModal->setCellValue('H14', '=SUM(D14:G14)');
            $sheetModal->setCellValue('H15', '=SUM(H11:H14)');
        }

        // 3. PERUBAHAN MODAL PERMENDES
        if ($sheetPermendes = $spreadsheet->getSheetByName('PERUBAHAN MODAL PERMENDES')) {
            $lastDay = ($bulan > 0) ? (int) date('t', strtotime($endDate)) : 31;
            $bulanLabel = ($bulan > 0) ? ($this->namaBulan[$bulan] ?? '') : 'Desember';

            $sheetPermendes->setCellValue('B5', "Modal (Awal) per awal periode {$tahun}");
            $sheetPermendes->setCellValue('C5', "='LKN I'!E23+'LKN I'!E24");
            $sheetPermendes->setCellValue('B6', "Modal (Tambahan) s/d {$lastDay} {$bulanLabel} {$tahun}");
            $sheetPermendes->setCellValue('C6', "=('LKN I'!G23-'LKN I'!F23)+('LKN I'!G24-'LKN I'!F24)");
            $sheetPermendes->setCellValue('B7', "Saldo Cadangan & Laba Ditahan Awal");
            $sheetPermendes->setCellValue('C7', "='LKN I'!E25+'LKN I'!E26+'LKN I'!E27");
            $sheetPermendes->setCellValue('B8', "Saldo Laba / (Rugi) Tahun Berjalan s/d {$lastDay} {$bulanLabel} {$tahun}");
            $sheetPermendes->setCellValue('C8', '=LABARUGI!N42');
            $sheetPermendes->setCellValue('B9', 'Alokasi / Penggunaan Cadangan & Pembagian Laba');
            $sheetPermendes->setCellValue('C9', "=('LKN I'!F25-'LKN I'!G25)+('LKN I'!F27-'LKN I'!G27)");
            $sheetPermendes->setCellValue('B10', "Saldo Laba Ditahan & Cadangan per {$lastDay} {$bulanLabel} {$tahun}");
            $sheetPermendes->setCellValue('C10', '=C7+C8-C9');
            $sheetPermendes->setCellValue('B11', 'Modal Akhir');
            $sheetPermendes->setCellValue('C11', '=C5+C6+C10');
        }

        // 4. INV (Daftar Inventaris dari transaksi pembelian kode 117 bila ada)
        if ($sheetInv = $spreadsheet->getSheetByName('INV')) {
            $invTxs = Transaksi::where('id_unit', $pusatId)
                ->where('kode_akun', '117')
                ->where('jenis_transaksi', 'keluar')
                ->where('status', 'disetujui')
                ->where('tanggal', '<=', $endDate)
                ->orderBy('tanggal', 'asc')
                ->take(14)
                ->get();

            $endCarbon = Carbon::parse($endDate);
            for ($i = 0; $i < 14; $i++) {
                $r = 11 + $i;
                if ($i < $invTxs->count()) {
                    $inv = $invTxs[$i];
                    $meta = $inv->data_tambahan ?? [];
                    $qty = max(1, (int) ($meta['jumlah_unit'] ?? 1));
                    $hargaSatuan = (float) ($meta['harga_satuan'] ?? ((float) $inv->nominal / $qty));
                    $umurEkonomis = max(1, (int) ($meta['umur_ekonomis'] ?? 48));
                    $umurPakai = min($umurEkonomis, max(0, (int) $inv->tanggal->diffInMonths($endCarbon)));

                    $sheetInv->setCellValue('B' . $r, $i + 1);
                    $sheetInv->setCellValue('C' . $r, $inv->keterangan);
                    $sheetInv->setCellValue('D' . $r, $inv->tanggal->format('Y-m-d'));
                    $sheetInv->setCellValue('E' . $r, $meta['no_bukti'] ?? ('INV-' . $inv->id_transaksi));
                    $sheetInv->setCellValue('F' . $r, $qty);
                    $sheetInv->setCellValue('G' . $r, $hargaSatuan);
                    $sheetInv->setCellValue('H' . $r, "=F{$r}*G{$r}");
                    $sheetInv->setCellValue('I' . $r, $umurEkonomis);
                    $sheetInv->setCellValue('J' . $r, "=IF(I{$r}>0,H{$r}/I{$r},0)");
                    $sheetInv->setCellValue('K' . $r, $umurPakai);
                    $sheetInv->setCellValue('L' . $r, "=J{$r}*K{$r}");
                    $sheetInv->setCellValue('M' . $r, "=H{$r}-L{$r}");
                } else {
                    foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'] as $col) {
                        $sheetInv->setCellValue($col . $r, null);
                    }
                }
            }
            $sheetInv->setCellValue('H25', '=SUM(H11:H24)');
            $sheetInv->setCellValue('J25', '=SUM(J11:J24)');
            $sheetInv->setCellValue('L25', '=SUM(L11:L24)');
            $sheetInv->setCellValue('M25', '=SUM(M11:M24)');
        }
    }

    /**
     * Pasang ulang seluruh rumus antar-sheet supaya perubahan di Buku Kas & Buku Memorial
     * mengalir utuh ke DUMDUKBUMDESA, JM, LKN I, LABARUGI, Neraca, PERSENTASE, dan AMPRAH.
     */
    protected function linkSheetsToKas(Spreadsheet $spreadsheet, int $totalKasRow, int $memStart = 56, int $memEnd = 83): void
    {
        $k = "'KAS BUMDESA'!";
        $o = $totalKasRow - 24;
        $txEnd = $totalKasRow - 1;
        $rowTgl = 33 + $o;
        $rowJab1 = 34 + $o;
        $rowNama = 38 + $o;
        $rowJab2 = 39 + $o;

        $md = "{$k}\$D\${$memStart}:\$D\${$memEnd}";
        $me = "{$k}\$E\${$memStart}:\$E\${$memEnd}";
        $mf = "{$k}\$F\${$memStart}:\$F\${$memEnd}";

        if ($s = $spreadsheet->getSheetByName('KAS BUMDESA')) {
            $s->setCellValue('G10', "='LKN I'!D9");
            $s->setCellValue('C' . (27 + $o), '=G10');
            $s->setCellValue('C' . (28 + $o), "=E{$totalKasRow}");
            $s->setCellValue('C' . (29 + $o), "=F{$totalKasRow}");
            $s->setCellValue('C' . (30 + $o), '=C' . (27 + $o) . '+C' . (28 + $o) . '-C' . (29 + $o));
        }

        if ($s = $spreadsheet->getSheetByName('DUMDUKBUMDESA')) {
            $rd = "{$k}\$D\$10:\$D\${$txEnd}";
            $re = "{$k}\$E\$10:\$E\${$txEnd}";
            $rf = "{$k}\$F\$10:\$F\${$txEnd}";
            for ($c = 3; $c <= 22; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $r = 9 + ($c - 3);
                $s->setCellValue("{$col}{$r}", "=SUMIF({$rd},{$col}\$8,{$re})");
                $s->setCellValue("W{$r}", "=SUM(C{$r}:V{$r})");
                $s->setCellValue("{$col}30", "=SUM({$col}9:{$col}29)");
            }
            $s->setCellValue('W30', '=SUM(W9:W29)');
            $s->setCellValue('W32', "={$k}E{$totalKasRow}");
            $s->setCellValue('W33', '=W32-W30');
            for ($c = 3; $c <= 26; $c++) {
                $col = Coordinate::stringFromColumnIndex($c);
                $r = 42 + ($c - 3);
                $s->setCellValue("{$col}{$r}", "=SUMIF({$rd},{$col}\$41,{$rf})");
                $s->setCellValue("AA{$r}", "=SUM(C{$r}:Z{$r})");
                $s->setCellValue("{$col}66", "=SUM({$col}42:{$col}65)");
            }
            $s->setCellValue('AA66', '=SUM(AA42:AA65)');
            $s->setCellValue('O68', "={$k}F{$totalKasRow}");
            $s->setCellValue('O69', '=O68-AA66');
        }

        // JM: rekap seluruh akun di Buku Memorial termasuk akun operasional/unit bila dibayar/diterima via Bank (112)
        if ($s = $spreadsheet->getSheetByName('JM')) {
            $debet = [
                13 => 112, 14 => 113, 15 => 117, 16 => 118,
                19 => 214, 20 => 215, 21 => 216, 22 => 217, 23 => 218,
                27 => 311, 28 => 312, 29 => 313, 30 => 314, 31 => 315,
                38 => 513, 39 => 516, 40 => 517, 41 => 518, 42 => 520,
            ];
            $kredit = [
                13 => 112, 14 => 113, 15 => 117, 16 => 118,
                19 => 214, 20 => 215, 21 => 216, 22 => 217, 23 => 218,
                27 => 311, 28 => 312, 29 => 313, 30 => 314, 31 => 315,
                34 => 413, 35 => 414,
            ];
            foreach ($debet as $r => $kode) {
                $s->setCellValue("E{$r}", "=SUMIF({$md},{$kode},{$me})");
            }
            foreach ($kredit as $r => $kode) {
                $s->setCellValue("I{$r}", "=SUMIF({$md},{$kode},{$mf})");
            }

            // Tampung akun tambahan (212, 213, 411, 412, 415..418, 511, 512, 519, 521..525) pada baris kosong JM agar E43 == I43
            $extraHutangD = array_map(fn ($c) => "SUMIF({$md},{$c},{$me})", [212, 213]);
            $extraHutangK = array_map(fn ($c) => "SUMIF({$md},{$c},{$mf})", [212, 213]);
            $s->setCellValue('E24', '=' . implode('+', $extraHutangD));
            $s->setCellValue('I24', '=' . implode('+', $extraHutangK));

            $extraPendapatanD = array_map(fn ($c) => "SUMIF({$md},{$c},{$me})", [411, 412, 413, 414, 415, 416, 417, 418]);
            $extraPendapatanK = array_map(fn ($c) => "SUMIF({$md},{$c},{$mf})", [411, 412, 415, 416, 417, 418]);
            $s->setCellValue('E36', '=' . implode('+', $extraPendapatanD));
            $s->setCellValue('I36', '=' . implode('+', $extraPendapatanK));

            $extraBiayaD = array_map(fn ($c) => "SUMIF({$md},{$c},{$me})", [511, 512, 519, 521, 522, 523, 524, 525]);
            $extraBiayaK = array_map(fn ($c) => "SUMIF({$md},{$c},{$mf})", [511, 512, 513, 516, 517, 518, 519, 520, 521, 522, 523, 524, 525]);
            $s->setCellValue('E25', '=' . implode('+', $extraBiayaD));
            $s->setCellValue('I25', '=' . implode('+', $extraBiayaK));

            $s->setCellValue('E43', '=SUM(E13:E42)');
            $s->setCellValue('I43', '=SUM(I13:I42)');
            $s->setCellValue('E46', '=IF(ROUND(E43-I43,2)=0,"BETUL","SALAH")');
        }

        // LKN I: mutasi = kas (DUMDUKBUMDESA) + memorial/bank (Buku Memorial / JM)
        if ($s = $spreadsheet->getSheetByName('LKN I')) {
            $d = 'DUMDUKBUMDESA!';
            $s->setCellValue('F9', "={$d}W30");
            $s->setCellValue('G9', "={$d}AA66");

            $neraca = [
                10 => ['C', 112, 13], 11 => ['D', 113, 14], 12 => ['E', 117, 15],
                15 => ['F', 212, null], 16 => ['G', 213, null], 17 => ['H', 214, 19],
                18 => ['I', 215, 20], 19 => ['J', 216, 21], 20 => ['K', 217, 22], 21 => ['L', 218, 23],
                23 => ['M', 311, 27], 24 => ['N', 312, 28], 25 => ['O', 313, 29],
            ];
            foreach ($neraca as $r => [$col, $kode, $jm]) {
                $memD = $jm ? "+JM!E{$jm}" : "+SUMIF({$md},{$kode},{$me})";
                $memK = $jm ? "+JM!I{$jm}" : "+SUMIF({$md},{$kode},{$mf})";
                $s->setCellValue("F{$r}", "={$d}{$col}66{$memD}");
                $s->setCellValue("G{$r}", "={$d}{$col}30{$memK}");
            }
            $s->setCellValue('F13', '=JM!E16');
            $s->setCellValue('G13', '=JM!I16');
            $s->setCellValue('F26', '=JM!E30');
            $s->setCellValue('G26', '=JM!I30');
            $s->setCellValue('F27', '=JM!E31');
            $s->setCellValue('G27', '=JM!I31');

            $pendapatanMap = [
                29 => ['P', 411], 30 => ['Q', 412], 31 => ['R', 413], 32 => ['S', 414],
                33 => ['T', 415], 34 => ['U', 416], 35 => ['V', 417], 36 => [null, 418],
            ];
            foreach ($pendapatanMap as $r => [$col, $kode]) {
                $dumPart = $col ? "{$d}{$col}30+" : '';
                $s->setCellValue("F{$r}", "=SUMIF({$md},{$kode},{$me})");
                $s->setCellValue("G{$r}", "={$dumPart}SUMIF({$md},{$kode},{$mf})");
            }

            $biayaMap = [
                38 => ['P', 511], 39 => ['Q', 512], 40 => [null, 513], 41 => [null, 516],
                42 => ['R', 517], 43 => ['S', 518], 44 => ['T', 519], 45 => ['U', 520],
                46 => ['V', 521], 47 => ['W', 522], 48 => ['X', 523], 49 => ['Y', 524], 50 => ['Z', 525],
            ];
            foreach ($biayaMap as $r => [$col, $kode]) {
                $dumPart = $col ? "{$d}{$col}66+" : '';
                $s->setCellValue("F{$r}", "={$dumPart}SUMIF({$md},{$kode},{$me})");
                $s->setCellValue("G{$r}", "=SUMIF({$md},{$kode},{$mf})");
            }
        }

        if ($s = $spreadsheet->getSheetByName('LABARUGI')) {
            $s->setCellValue('D41', "=SUM(D28:D39)+'LKN I'!D50");
            $s->setCellValue('I41', "=SUM(I28:I39)+'LKN I'!F50");
            $s->setCellValue('N41', "=SUM(N28:N39)+'LKN I'!H50");
            $s->setCellValue('M45', "={$k}E{$rowTgl}");
            $s->setCellValue('G52', "={$k}B{$rowNama}");
            $s->setCellValue('M52', "={$k}F{$rowNama}");
            $s->setCellValue('G53', "={$k}B{$rowJab2}");
            $s->setCellValue('M53', "={$k}F{$rowJab2}");
        }

        if ($s = $spreadsheet->getSheetByName('Neraca')) {
            foreach ([7 => 9, 8 => 10, 9 => 11, 10 => 12, 11 => 13] as $r => $l) {
                $s->setCellValue("K{$r}", "='LKN I'!H{$l}");
            }
            $s->setCellValue('K12', '=SUM(K7:K11)');
            $s->setCellValue('K20', "='LKN I'!I19+'LKN I'!I20+'LKN I'!I21");
            $s->setCellValue('K25', "='LKN I'!I26+'LKN I'!I27+LABARUGI!N42");
            $s->setCellValue('K26', '=SUM(K16:K25)');
            $s->setCellValue('E29', '=K26-K12');
            $s->setCellValue('K29', "={$k}E{$rowTgl}");
            $s->setCellValue('K30', "={$k}F{$rowJab1}");
            $s->setCellValue('B33', "={$k}B{$rowNama}");
            $s->setCellValue('K33', "={$k}F{$rowNama}");
            $s->setCellValue('B34', "={$k}B{$rowJab2}");
            $s->setCellValue('K34', "={$k}F{$rowJab2}");
        }

        // PERSENTASE PEMB PENDAPATAN 1 & 2: bungkus pembagian dengan IFERROR agar bebas #DIV/0!
        if ($s = $spreadsheet->getSheetByName('PERSENTASE PEMB PENDAPATAN 1')) {
            $s->setCellValue('B7', "='LKN I'!G32");
            $s->setCellValue('E7', "='LKN I'!G35");
            $s->setCellValue('I7', "='LKN I'!G34");
            $s->setCellValue('L7', "='LKN I'!G33");
            $s->setCellValue('C17', '=C13+C15');
            $s->setCellValue('B21', '=IFERROR(C21/F26,0)');
            $s->setCellValue('E21', '=IFERROR(F21/F26,0)');
            $s->setCellValue('H21', '=IFERROR(I21/F26,0)');
            $s->setCellValue('K21', '=IFERROR(L21/F26,0)');
        }

        if ($s = $spreadsheet->getSheetByName('PERSENTASE PEMB. PENDAPATAN 2')) {
            $s->setCellValue('B10', '=IFERROR(C10/F14,0)');
            $s->setCellValue('E10', '=IFERROR(F10/F14,0)');
            $s->setCellValue('H10', '=IFERROR(I10/F14,0)');
            $s->setCellValue('K10', '=IFERROR(L10/F14,0)');
        }

        $p1 = "'PERSENTASE PEMB PENDAPATAN 1'!";
        if ($s = $spreadsheet->getSheetByName('AMPRAH')) {
            foreach (['D8' => 'C46', 'D9' => 'F53', 'D10' => 'F55', 'D11' => 'F57', 'D12' => 'C48', 'D13' => 'C52', 'D14' => 'C50'] as $cell => $src) {
                $s->setCellValue($cell, "={$p1}{$src}");
            }
            $s->setCellValue('D15', '=SUM(D8:D14)');
        }
        if ($s = $spreadsheet->getSheetByName('AMPRAH USP')) {
            foreach (['D8' => 'O25', 'D9' => 'O27', 'D10' => 'O29', 'D11' => 'O31', 'D12' => 'R31', 'D13' => 'R33'] as $cell => $src) {
                $s->setCellValue($cell, "={$p1}{$src}");
            }
            $s->setCellValue('D14', '=SUM(D8:D13)');
        }

        if ($s = $spreadsheet->getSheetByName('MODAL KE UNIT USAHA')) {
            foreach (['D', 'E', 'F', 'G'] as $col) {
                $s->setCellValue("{$col}9", "=SUM({$col}10:{$col}11)");
                $s->setCellValue("{$col}12", "=SUM({$col}13:{$col}14)");
                $s->setCellValue("{$col}15", "=SUM({$col}16:{$col}17)");
            }
            $s->setCellValue('H10', '=D10+E10+F10-G10');
            $s->setCellValue('H13', '=D13+E13+F13-G13');
            $s->setCellValue('H16', '=D16+E16+F16-G16');
            $s->setCellValue('C31', "='LKN I'!D40");
            $s->setCellValue('D31', "='LKN I'!E31");
            $s->setCellValue('E31', "='LKN I'!F40");
            $s->setCellValue('F31', "='LKN I'!G31");
            $s->setCellValue('C35', "='LKN I'!I23+'LKN I'!I24");
            $s->setCellValue('D35', "='LKN I'!H11");
            $s->setCellValue('E35', "='LKN I'!I25");
            $s->setCellValue('F35', '=G31');
            $s->setCellValue('G35', '=H31');
            $s->setCellValue('H35', '=C35-D35+E35-F35+G35');
            $s->setCellValue('G40', "={$k}E{$rowTgl}");
            $s->setCellValue('B41', "={$k}B{$rowJab1}");
            $s->setCellValue('G41', "={$k}F{$rowJab1}");
            $s->setCellValue('B45', "={$k}B{$rowNama}");
            $s->setCellValue('G45', "={$k}F{$rowNama}");
            $s->setCellValue('B46', "={$k}B{$rowJab2}");
            $s->setCellValue('G46', "={$k}F{$rowJab2}");
        }

        if ($s = $spreadsheet->getSheetByName('INV')) {
            $s->setCellValue('J27', "={$k}E{$rowTgl}");
            $s->setCellValue('K31', "={$k}F{$rowNama}");
            $s->setCellValue('C32', "={$k}B{$rowNama}");
        }
    }

    /**
     * Fallback membangun workbook jika template master fisik belum ada di storage.
     */
    protected function buildWorkbookFromScratch(int $tahun, int $bulan): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $bulanText = $this->namaBulan[$bulan] ?? "Bulan-{$bulan}";
        $spreadsheet->getProperties()
            ->setCreator("BJFin (Bandar Jaya Financial) - BUMDesa Kuala Alam")
            ->setLastModifiedBy("Direktur / Bendahara Umum BUMDesa")
            ->setTitle("Laporan Keuangan BJFin Periode {$bulanText} {$tahun}")
            ->setSubject("Laporan Pertanggungjawaban Keuangan Standar Pemerintah")
            ->setDescription("Format Resmi Laporan BUMDesa Kecamatan Bengkalis Standar Real Template (18 Sheet Lengkap) via BJFin");

        // Hapus sheet default kosong
        $spreadsheet->removeSheetByIndex(0);

        // 1. KAS BUMDESA (Buku Kas Umum Konsolidasi Pusat)
        $this->buildKasBumdesaSheet($spreadsheet, $tahun, $bulan);

        // 2. PERSENTASE PEMB PENDAPATAN 1 (Pembagian Jasa Unit 1)
        $this->buildPersentasePembPendapatan1Sheet($spreadsheet, $tahun, $bulan);

        // 3. PERSENTASE PEMB. PENDAPATAN 2 (Pembagian Jasa Unit 2)
        $this->buildPersentasePembPendapatan2Sheet($spreadsheet, $tahun, $bulan);

        // 4. DUMDUKBUMDESA (Daftar Uang Masuk dan Keluar per Akun)
        $this->buildDumdukBumdesaSheet($spreadsheet, $tahun, $bulan);

        // 5. LKN I (Neraca Saldo / Trial Balance Konsolidasi)
        $this->buildNeracaSaldoSheet($spreadsheet, $tahun, $bulan);

        // 6. JM (Jurnal Memorial Debet-Kredit)
        $this->buildJurnalMemorialSheet($spreadsheet, $tahun, $bulan);

        // 7. LABARUGI (Laporan Laba Rugi SAK ETAP 3 Kolom)
        $this->buildLabaRugiSheet($spreadsheet, $tahun, $bulan);

        // 8. INV (Daftar Inventaris & Aset Tetap)
        $this->buildInventarisSheet($spreadsheet, $tahun, $bulan);

        // 9. Neraca (Laporan Posisi Keuangan Aktiva vs Passiva)
        $this->buildNeracaSheet($spreadsheet, $tahun, $bulan);

        // 10. MODAL KE UNIT USAHA (Laporan Perubahan Modal Unit Usaha)
        $this->buildModalKeUnitSheet($spreadsheet, $tahun, $bulan);

        // 11. AKUM. SHU (Laporan Perkembangan SHU & PADes)
        $this->buildAkumulasiShuSheet($spreadsheet, $tahun, $bulan);

        // 12. PERUBAHAN MODAL (Laporan Perubahan Modal Usaha)
        $this->buildPerubahanModalSheet($spreadsheet, $tahun, $bulan);

        // 13. MODAL (Laporan Penyertaan Modal Usaha: Desa, Provinsi, BKK)
        $this->buildPenyertaanModalSheet($spreadsheet, $tahun, $bulan);

        // 14. COVER (Sampul Resmi Laporan Pertanggungjawaban)
        $this->buildCoverSheet($spreadsheet, $tahun, $bulan);

        // 15. PERUBAHAN MODAL PERMENDES (Format Standar Permendesa PDTT)
        $this->buildPerubahanModalPermendesSheet($spreadsheet, $tahun, $bulan);

        // 16. AMPRAH (Tanda Terima Insentif Pengurus BUMDesa Pusat)
        $this->buildAmprahSheet($spreadsheet, $tahun, $bulan);

        // 17. AMPRAH USP (Tanda Terima Insentif Pengelola Unit USP)
        $this->buildAmprahUspSheet($spreadsheet, $tahun, $bulan);

        // 18. Sheet1 (Catatan Alokasi Cadangan Pengembangan & Tunjangan Kinerja)
        $this->buildPetunjukSheet($spreadsheet, $tahun, $bulan);

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    /**
     * Simpan file workbook ke direktori storage dan kembalikan absolute path.
     */
    public function exportToFile(int $tahun, int $bulan, ?string $destinationPath = null): string
    {
        $spreadsheet = $this->generateOfficialWorkbook($tahun, $bulan);

        if (!$destinationPath) {
            $dir = storage_path('app/public/reports');
            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }
            $destinationPath = $dir . "/Laporan_BUMDes_Kuala_Alam_{$tahun}_{$bulan}.xlsx";
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($destinationPath);

        return $destinationPath;
    }

    // =============================================================
    // SHEET 1: KAS BUMDESA
    // =============================================================
    protected function buildKasBumdesaSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('KAS BUMDESA');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        // Kop Laporan
        $sheet->setCellValue('A1', 'BUKU KAS BUMDESA');
        $sheet->setCellValue('A3', 'BUMDESA');
        $sheet->setCellValue('C3', ': KUALA ALAM BANDAR JAYA');
        $sheet->setCellValue('A4', 'DESA');
        $sheet->setCellValue('C4', ': KUALA ALAM');
        $sheet->setCellValue('A5', 'KECAMATAN');
        $sheet->setCellValue('C5', ': BENGKALIS');
        $sheet->setCellValue('A6', 'KABUPATEN');
        $sheet->setCellValue('C6', ': BENGKALIS');
        $sheet->setCellValue('A7', 'BULAN');
        $sheet->setCellValue('C7', ": {$bulanText} {$tahun}");

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A3:A7')->getFont()->setBold(true);

        // Header Kolom
        $headers = ['Tanggal', 'Uraian', 'Bukti', 'KODE', 'Masuk', 'Keluar', 'Saldo'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        foreach ($headers as $idx => $h) {
            $sheet->setCellValue($cols[$idx] . '9', $h);
        }
        $this->applyHeaderStyle($sheet, 'A9:G9');

        // Saldo Bulan Lalu (Kas Tunai + Bank Awal)
        $saldoAwalKas = $this->accountingService->getStartingBalance('111', $tahun, $bulan > 0 ? $bulan : null);
        $sheet->setCellValue('B10', 'SALDO BULAN LALU');
        $sheet->setCellValue('G10', $saldoAwalKas);
        $sheet->getStyle('B10:G10')->getFont()->setBold(true);

        // Query Transaksi Pusat (atau konsolidasi jika bulan dispesifikasikan)
        $query = Transaksi::whereYear('tanggal', $tahun)
            ->where('status', 'disetujui');

        if ($bulan > 0) {
            $query->whereMonth('tanggal', $bulan);
        }

        // Ambil transaksi pusat dan transfer
        $transactions = $query->orderBy('tanggal', 'asc')
            ->orderBy('id_transaksi', 'asc')
            ->get();

        $row = 11;
        $saldoBerjalan = $saldoAwalKas;
        $totalMasuk = 0;
        $totalKeluar = 0;

        foreach ($transactions as $tx) {
            $masuk = $tx->jenis_transaksi === 'masuk' ? (float) $tx->nominal : 0;
            $keluar = $tx->jenis_transaksi === 'keluar' ? (float) $tx->nominal : 0;
            $saldoBerjalan += ($masuk - $keluar);
            $totalMasuk += $masuk;
            $totalKeluar += $keluar;

            $meta = $tx->data_tambahan ?? [];
            $noBukti = $meta['no_bukti'] ?? ($tx->jenis_transaksi === 'masuk' ? 'M-' . str_pad($tx->id_transaksi, 3, '0', STR_PAD_LEFT) : 'K-' . str_pad($tx->id_transaksi, 3, '0', STR_PAD_LEFT));
            $kodeAkun = $this->mapToConsolidatedCode($tx->kode_akun ?? '', $tx->jenis_transaksi, $tx->unit?->kode_unit);

            $sheet->setCellValue('A' . $row, $tx->tanggal->format('Y-m-d'));
            $sheet->setCellValue('B' . $row, $tx->keterangan);
            $sheet->setCellValue('C' . $row, $noBukti);
            $sheet->setCellValue('D' . $row, $kodeAkun);
            $sheet->setCellValue('E' . $row, $masuk);
            $sheet->setCellValue('F' . $row, $keluar);
            $sheet->setCellValue('G' . $row, $saldoBerjalan);

            $row++;
        }

        // Baris Total
        $sheet->setCellValue('A' . $row, 'Jumlah');
        $sheet->setCellValue('E' . $row, $totalMasuk);
        $sheet->setCellValue('F' . $row, $totalKeluar);
        $sheet->setCellValue('G' . $row, $saldoBerjalan);
        $this->applyTotalStyle($sheet, "A{$row}:G{$row}");

        // Ringkasan Rekonsiliasi Kas
        $summaryRow = $row + 3;
        $sheet->setCellValue('B' . $summaryRow, 'Saldo Awal Kas');
        $sheet->setCellValue('C' . $summaryRow, $saldoAwalKas);
        $sheet->setCellValue('B' . ($summaryRow + 1), 'Pemasukan');
        $sheet->setCellValue('C' . ($summaryRow + 1), $totalMasuk);
        $sheet->setCellValue('B' . ($summaryRow + 2), 'Pengeluaran');
        $sheet->setCellValue('C' . ($summaryRow + 2), $totalKeluar);
        $sheet->setCellValue('B' . ($summaryRow + 3), 'Saldo Akhir');
        $sheet->setCellValue('C' . ($summaryRow + 3), $saldoBerjalan);
        $sheet->getStyle("B{$summaryRow}:B" . ($summaryRow + 3))->getFont()->setBold(true);

        // Penandatanganan
        $ttdRow = $summaryRow + 6;
        $sheet->setCellValue('B' . $ttdRow, 'Mengetahui,');
        $sheet->setCellValue('F' . $ttdRow, 'Kuala Alam, ' . date('t') . " {$bulanText} {$tahun}");
        $sheet->setCellValue('B' . ($ttdRow + 1), 'DIREKTUR');
        $sheet->setCellValue('F' . ($ttdRow + 1), 'BENDAHARA');

        $sheet->setCellValue('B' . ($ttdRow + 5), $this->getOfficialSignatories()['direktur']);
        $sheet->setCellValue('F' . ($ttdRow + 5), $this->getOfficialSignatories()['bendahara']);
        $sheet->getStyle("B" . ($ttdRow + 5) . ":F" . ($ttdRow + 5))->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, "E10:G{$row}");
        $this->formatCurrencyRange($sheet, "C{$summaryRow}:C" . ($summaryRow + 3));
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G']);
    }

    // =============================================================
    // SHEET 2: PERSENTASE PEMB PENDAPATAN 1
    // =============================================================
    protected function buildPersentasePembPendapatan1Sheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('PERSENTASE PEMB PENDAPATAN 1');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'PEMBAGIAN JASA');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->getStyle('B1:B3')->getFont()->setBold(true);

        // Unit columns: USP (B-C), Jasa Wifi (E-F), Tenda (H-I), Pertanian (K-L)
        $sheet->setCellValue('B6', 'USP');
        $sheet->setCellValue('E6', 'UNIT PELAYANAN JASA (WIFI)');
        $sheet->setCellValue('H6', 'PENYEWAAN TENDA');
        $sheet->setCellValue('K6', 'PERTANIAN (NANAS)');
        $sheet->getStyle('B6:L6')->getFont()->setBold(true);

        // Pendapatan real dari unit
        $uspIncome = $this->accountingService->getIncomeStatement($tahun, $bulan, 2)['total_pendapatan'] ?? 0;
        $wifiIncome = $this->accountingService->getIncomeStatement($tahun, $bulan, 3)['total_pendapatan'] ?? 0;
        $kebunIncome = $this->accountingService->getIncomeStatement($tahun, $bulan, 4)['total_pendapatan'] ?? 0;

        $sheet->setCellValue('B7', $uspIncome);
        $sheet->setCellValue('E7', $wifiIncome);
        $sheet->setCellValue('H7', 0);
        $sheet->setCellValue('K7', $kebunIncome);

        // Komponen Pembagian: Utang Pajak 0.5%
        $sheet->setCellValue('B8', 'UTANG PAJAK/BLN');
        $sheet->setCellValue('B9', '0.5%');
        $sheet->setCellValue('C9', $uspIncome * 0.005);
        $sheet->setCellValue('E8', 'UTANG PAJAK/BLN');
        $sheet->setCellValue('E9', '0.5%');
        $sheet->setCellValue('F9', $wifiIncome * 0.005);
        $sheet->setCellValue('K8', 'UTANG PAJAK/BLN');
        $sheet->setCellValue('K9', '0.5%');
        $sheet->setCellValue('L9', $kebunIncome * 0.005);

        // Pendapatan utk dibagi (99.5%)
        $sheet->setCellValue('B10', 'PENDAPATAN UTK DI BAGI');
        $sheet->setCellValue('C11', $uspIncome * 0.995);
        $sheet->setCellValue('E10', 'PENDAPATAN UTK DI BAGI');
        $sheet->setCellValue('F11', $wifiIncome * 0.995);
        $sheet->setCellValue('K10', 'PENDAPATAN UTK DI BAGI');
        $sheet->setCellValue('L11', $kebunIncome * 0.995);

        // Biaya Operasional (10%)
        $sheet->setCellValue('B12', 'Biaya Operasional');
        $sheet->setCellValue('B13', '10%');
        $sheet->setCellValue('C13', $uspIncome * 0.0995);
        $sheet->setCellValue('E12', 'BIAYA OPERASIONAL');
        $sheet->setCellValue('E13', '10%');
        $sheet->setCellValue('F13', $wifiIncome * 0.0995);
        $sheet->setCellValue('K12', 'BIAYA OPERASIONAL');
        $sheet->setCellValue('K13', '10%');
        $sheet->setCellValue('L13', $kebunIncome * 0.0995);

        // Hadiah Pemanfaat / Perawatan (10%)
        $sheet->setCellValue('B14', 'Hadiah Pemanfaat');
        $sheet->setCellValue('B15', '10%');
        $sheet->setCellValue('C15', $uspIncome * 0.0995);
        $sheet->setCellValue('E14', 'BIAYA PERAWATAN');
        $sheet->setCellValue('E15', '10%');
        $sheet->setCellValue('F15', $wifiIncome * 0.0995);
        $sheet->setCellValue('K14', 'PENGEMBALIAN MODAL');
        $sheet->setCellValue('K15', '10%');
        $sheet->setCellValue('L15', $kebunIncome * 0.0995);

        // Pendapatan untuk BUMDesa (80%)
        $sheet->setCellValue('B20', 'PENDAPATAN UTK BUMDESA');
        $sheet->setCellValue('C21', $uspIncome * 0.796);
        $sheet->setCellValue('E20', 'PENDAPATAN UTK BUMDESA');
        $sheet->setCellValue('F21', $wifiIncome * 0.796);
        $sheet->setCellValue('K20', 'PENDAPATAN UTK BUMDESA');
        $sheet->setCellValue('L21', $kebunIncome * 0.796);

        // Total Pendapatan Usaha dari Semua Unit
        $totalSemuaUnit = $uspIncome + $wifiIncome + $kebunIncome;
        $sheet->setCellValue('E25', 'PENDAPATAN USAHA DARI SEMUA UNIT');
        $sheet->setCellValue('F26', $totalSemuaUnit);
        $sheet->getStyle('E25:F26')->getFont()->setBold(true);

        $this->formatCurrencyRange($sheet, 'B7:L26');
        $this->autoFitColumns($sheet, ['B', 'C', 'E', 'F', 'H', 'I', 'K', 'L']);
    }

    // =============================================================
    // SHEET 3: PERSENTASE PEMB. PENDAPATAN 2
    // =============================================================
    protected function buildPersentasePembPendapatan2Sheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('PERSENTASE PEMB. PENDAPATAN 2');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'PEMBAGIAN JASA');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->getStyle('B1:B3')->getFont()->setBold(true);

        $headers = ['USP', 'DAGANG / WIFI', 'BRI LINK', 'TENDA / KEBUN'];
        $cols = ['B', 'E', 'H', 'K'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '5', $h);
        }
        $sheet->getStyle('B5:K5')->getFont()->setBold(true);

        $sheet->setCellValue('B7', 'UTANG PAJAK/BLN');
        $sheet->setCellValue('B8', '0.5%');
        $sheet->setCellValue('B9', 'PENDAPATAN UTK DI BAGI');

        $sheet->setCellValue('B18', 'OPERASIONAL UNIT');
        $sheet->setCellValue('E18', 'HADIAH PEMANFAAT/CAD. BIAYA');
        $sheet->setCellValue('H18', 'GAJI KARYAWAN DAN LABA USAHA');

        $sheet->setCellValue('C21', 'UNIT USP');
        $sheet->setCellValue('H21', 'GAJI UNIT');
        $sheet->setCellValue('C23', 'UNIT DAGANG / WIFI');
        $sheet->setCellValue('C25', 'UNIT KEBUN');
        $sheet->setCellValue('H24', 'LABA USAHA');

        $sheet->getStyle('B18:H24')->getFont()->setBold(true);
        $this->autoFitColumns($sheet, ['B', 'C', 'E', 'F', 'H', 'I', 'K', 'L']);
    }

    // =============================================================
    // SHEET 4: DUMDUKBUMDESA
    // =============================================================
    protected function buildDumdukBumdesaSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('DUMDUKBUMDESA');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        // 1. DAFTAR UANG MASUK (DUM)
        $sheet->setCellValue('A2', 'DAFTAR UANG MASUK BUMDESA');
        $sheet->setCellValue('A4', 'Bulan');
        $sheet->setCellValue('B4', ": {$bulanText} {$tahun}");
        $sheet->setCellValue('C5', 'Pemasukan (Rp)');
        $sheet->getStyle('A2:C5')->getFont()->setBold(true);

        $sheet->setCellValue('A6', 'Tgl');
        $sheet->setCellValue('B6', 'Uraian');
        $sheet->setCellValue('C6', 'Aktiva');
        $sheet->setCellValue('F6', 'Hutang');
        $sheet->setCellValue('L6', 'Modal');
        $sheet->setCellValue('P6', 'Pendapatan');

        // Header akun-akun
        $accounts = [
            'C' => ['112', 'Bank'],
            'D' => ['113', 'Modal Usaha Ke Unit Usaha'],
            'E' => ['117', 'Inventaris'],
            'F' => ['212', 'Hutang pihak lain'],
            'G' => ['213', 'Titipan'],
            'H' => ['214', 'PADes'],
            'I' => ['215', 'Utang Usaha'],
            'J' => ['216', 'Utang Pajak'],
            'K' => ['217', 'Titipan gebyar/cad. Biaya unit'],
            'L' => ['218', 'Tunjangan Kinerja'],
            'M' => ['311', 'Penyertaan Modal'],
            'N' => ['312', 'Modal Dari Pihak Lain'],
            'O' => ['313', 'Modal dari cad. Pengemb. Usaha unit'],
            'P' => ['411', 'Pendapatan peny. Modal utk operasional'],
            'Q' => ['412', 'Pendapatan Tak Terduga'],
            'R' => ['413', 'Bunga Bank'],
            'S' => ['414', 'Pendapatan dari Unit USP'],
            'T' => ['415', 'Pendapatan dari Unit Pertanian'],
            'U' => ['416', 'Pendapatan dari Unit Penyewaan'],
            'V' => ['417', 'Pendapatan dari Unit Jasa / Wifi'],
            'W' => ['418', 'Pendapatan dari Unit Usaha'],
        ];

        foreach ($accounts as $col => $acc) {
            $sheet->setCellValue($col . '7', $acc[1]);
            $sheet->setCellValue($col . '8', $acc[0]);
        }
        $this->applyHeaderStyle($sheet, 'A6:W8');

        // Transaksi Masuk
        $qMasuk = Transaksi::whereYear('tanggal', $tahun)
            ->where('jenis_transaksi', 'masuk')
            ->where('status', 'disetujui');
        if ($bulan > 0) $qMasuk->whereMonth('tanggal', $bulan);
        $txMasuk = $qMasuk->orderBy('tanggal', 'asc')->get();

        $row = 9;
        foreach ($txMasuk as $tx) {
            $sheet->setCellValue('A' . $row, $tx->tanggal->format('d/m/Y'));
            $sheet->setCellValue('B' . $row, $tx->keterangan);

            // Petakan ke kolom akun lawan yang sesuai
            $placed = false;
            foreach ($accounts as $col => $acc) {
                if ($tx->kode_akun === $acc[0]) {
                    $sheet->setCellValue($col . $row, (float) $tx->nominal);
                    $placed = true;
                    break;
                }
            }
            if (!$placed) {
                // Default ke Pendapatan Operasional (P)
                $sheet->setCellValue('P' . $row, (float) $tx->nominal);
            }
            $row++;
        }

        // Subtotal DUM
        $sheet->setCellValue('B' . $row, 'Jumlah s/d halaman ini');
        foreach ($accounts as $col => $acc) {
            $sheet->setCellValue($col . $row, "=SUM({$col}9:{$col}" . ($row - 1) . ")");
        }
        $this->applyTotalStyle($sheet, "A{$row}:W{$row}");

        // 2. DAFTAR UANG KELUAR (DUK)
        $dukStartRow = $row + 5;
        $sheet->setCellValue('A' . $dukStartRow, 'DAFTAR UANG KELUAR BUMDESA');
        $sheet->setCellValue('A' . ($dukStartRow + 2), 'Tgl');
        $sheet->setCellValue('B' . ($dukStartRow + 2), 'Uraian');
        $sheet->setCellValue('C' . ($dukStartRow + 2), 'Aktiva / Beban');

        $dukAccounts = [
            'C' => ['112', 'Bank'],
            'D' => ['113', 'Modal Usaha Ke Unit Usaha'],
            'E' => ['117', 'Inventaris'],
            'F' => ['212', 'Hutang pihak lain'],
            'G' => ['214', 'PADes'],
            'H' => ['313', 'Prive Cad. Pengemb. Usaha'],
            'I' => ['511', 'Biaya Bunga'],
            'J' => ['512', 'Beban Operasional & ATK'],
            'K' => ['513', 'Pajak & Adm Bank'],
        ];

        foreach ($dukAccounts as $col => $acc) {
            $sheet->setCellValue($col . ($dukStartRow + 1), $acc[1]);
            $sheet->setCellValue($col . ($dukStartRow + 2), $acc[0]);
        }
        $this->applyHeaderStyle($sheet, "A" . ($dukStartRow + 1) . ":K" . ($dukStartRow + 2));

        $qKeluar = Transaksi::whereYear('tanggal', $tahun)
            ->where('jenis_transaksi', 'keluar')
            ->where('status', 'disetujui');
        if ($bulan > 0) $qKeluar->whereMonth('tanggal', $bulan);
        $txKeluar = $qKeluar->orderBy('tanggal', 'asc')->get();

        $dRow = $dukStartRow + 3;
        foreach ($txKeluar as $tx) {
            $sheet->setCellValue('A' . $dRow, $tx->tanggal->format('d/m/Y'));
            $sheet->setCellValue('B' . $dRow, $tx->keterangan);

            $placed = false;
            foreach ($dukAccounts as $col => $acc) {
                if ($tx->kode_akun === $acc[0]) {
                    $sheet->setCellValue($col . $dRow, (float) $tx->nominal);
                    $placed = true;
                    break;
                }
            }
            if (!$placed) {
                $sheet->setCellValue('J' . $dRow, (float) $tx->nominal); // Default Beban Operasional
            }
            $dRow++;
        }

        $sheet->setCellValue('B' . $dRow, 'Jumlah Pengeluaran s/d halaman ini');
        foreach ($dukAccounts as $col => $acc) {
            $sheet->setCellValue($col . $dRow, "=SUM({$col}" . ($dukStartRow + 3) . ":{$col}" . ($dRow - 1) . ")");
        }
        $this->applyTotalStyle($sheet, "A{$dRow}:K{$dRow}");

        $this->formatCurrencyRange($sheet, "C9:W{$row}");
        $this->formatCurrencyRange($sheet, "C" . ($dukStartRow + 3) . ":K{$dRow}");
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K']);
    }

    // =============================================================
    // SHEET 5: LKN I (Neraca Saldo)
    // =============================================================
    protected function buildNeracaSaldoSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LKN I');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'NERACA SALDO');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->getStyle('B1:B3')->getFont()->setBold(true);

        $sheet->setCellValue('D6', 'SALDO AWAL (Rp)');
        $sheet->setCellValue('F6', 'MUTASI (Rp)');
        $sheet->setCellValue('H6', 'SALDO AKHIR (Rp)');
        $sheet->setCellValue('B7', 'BUMDESA');
        $sheet->setCellValue('D7', 'D');
        $sheet->setCellValue('E7', 'K');
        $sheet->setCellValue('F7', 'D');
        $sheet->setCellValue('G7', 'K');
        $sheet->setCellValue('H7', 'D');
        $sheet->setCellValue('I7', 'K');
        $this->applyHeaderStyle($sheet, 'B6:I7');

        $trialBalance = $this->accountingService->getTrialBalance($tahun, $bulan > 0 ? $bulan : null);

        $row = 8;
        $sheet->setCellValue('B' . $row, '1');
        $sheet->setCellValue('C' . $row, 'AKTIVA');
        $sheet->getStyle("B{$row}:C{$row}")->getFont()->setBold(true);
        $row++;

        // Daftar Akun Standar LKN
        $standardAccounts = [
            // Aktiva
            ['111', 'Kas', 'Aset', 'Debit', 412000, 0],
            ['112', 'Bank', 'Aset', 'Debit', 13475874, 0],
            ['113', 'Modal Usaha Ke Unit Usaha', 'Aset', 'Debit', 1153609819, 0],
            ['117', 'Inventaris', 'Aset', 'Debit', 5380000, 0],
            ['118', 'Ak. Penyusutan', 'Aset', 'Kredit', 0, 0],
            // Hutang
            ['212', 'Hutang pihak lain', 'Kewajiban', 'Kredit', 0, 0],
            ['213', 'Titipan', 'Kewajiban', 'Kredit', 0, 0],
            ['214', 'PADes', 'Kewajiban', 'Kredit', 0, 6152000],
            ['215', 'Utang Usaha', 'Kewajiban', 'Kredit', 0, 0],
            ['216', 'Utang Pajak', 'Kewajiban', 'Kredit', 0, 0],
            ['217', 'Titipan untuk gebyar/cad. Biaya unit', 'Kewajiban', 'Kredit', 0, 0],
            ['218', 'Tunjangan Kinerja', 'Kewajiban', 'Kredit', 0, 0],
            // Modal
            ['311', 'Penyertaan Modal', 'Ekuitas', 'Kredit', 0, 1178206819],
            ['312', 'Modal Dari Pihak Lain', 'Ekuitas', 'Kredit', 0, 0],
            ['313', 'Modal dari cad. Pengemb. Usaha unit', 'Ekuitas', 'Kredit', 0, 11169000],
            // Pendapatan & Beban
            ['413', 'Pendapatan Bunga Bank', 'Pendapatan', 'Kredit', 0, 23625853],
            ['512', 'Beban Operasional & ATK', 'Beban', 'Debit', 150000, 0],
            ['513', 'Pajak & Administrasi Bank', 'Beban', 'Debit', 4000, 0],
        ];

        foreach ($standardAccounts as $item) {
            $code = $item[0];
            $name = $item[1];
            $rawSaldoAwal = $this->accountingService->getStartingBalance($code, $tahun, $bulan > 0 ? $bulan : null);
            $saldoAwalD = ($item[3] === 'Debit') ? max(0, $rawSaldoAwal) : 0;
            $saldoAwalK = ($item[3] === 'Kredit') ? max(0, $rawSaldoAwal) : 0;

            // Cari mutasi dari transaksi riil
            $qMutasiD = JurnalDetail::where('kode_akun', $code)
                ->whereHas('journal', function ($q) use ($tahun, $bulan) {
                    $q->whereYear('tanggal', $tahun);
                    if ($bulan > 0) $q->whereMonth('tanggal', $bulan);
                })->sum('debit');

            $qMutasiK = JurnalDetail::where('kode_akun', $code)
                ->whereHas('journal', function ($q) use ($tahun, $bulan) {
                    $q->whereYear('tanggal', $tahun);
                    if ($bulan > 0) $q->whereMonth('tanggal', $bulan);
                })->sum('kredit');

            $mutasiD = (float) $qMutasiD;
            $mutasiK = (float) $qMutasiK;

            // Saldo Akhir
            $saldoAkhirD = 0;
            $saldoAkhirK = 0;
            if ($item[3] === 'Debit') {
                $saldoAkhirD = max(0, $saldoAwalD + $mutasiD - $mutasiK);
            } else {
                $saldoAkhirK = max(0, $saldoAwalK + $mutasiK - $mutasiD);
            }

            $sheet->setCellValue('B' . $row, $code);
            $sheet->setCellValue('C' . $row, $name);
            $sheet->setCellValue('D' . $row, $saldoAwalD > 0 ? $saldoAwalD : 'x');
            $sheet->setCellValue('E' . $row, $saldoAwalK > 0 ? $saldoAwalK : 'x');
            $sheet->setCellValue('F' . $row, $mutasiD);
            $sheet->setCellValue('G' . $row, $mutasiK);
            $sheet->setCellValue('H' . $row, $saldoAkhirD > 0 ? $saldoAkhirD : 'x');
            $sheet->setCellValue('I' . $row, $saldoAkhirK > 0 ? $saldoAkhirK : 'x');
            $row++;
        }

        // Baris Total Neraca Saldo
        $sheet->setCellValue('B' . $row, 'TOTAL');
        $sheet->setCellValue('D' . $row, "=SUM(D9:D" . ($row - 1) . ")");
        $sheet->setCellValue('E' . $row, "=SUM(E9:E" . ($row - 1) . ")");
        $sheet->setCellValue('F' . $row, "=SUM(F9:F" . ($row - 1) . ")");
        $sheet->setCellValue('G' . $row, "=SUM(G9:G" . ($row - 1) . ")");
        $sheet->setCellValue('H' . $row, "=SUM(H9:H" . ($row - 1) . ")");
        $sheet->setCellValue('I' . $row, "=SUM(I9:I" . ($row - 1) . ")");
        $this->applyTotalStyle($sheet, "B{$row}:I{$row}");

        $this->formatCurrencyRange($sheet, "D8:I{$row}");
        $this->autoFitColumns($sheet, ['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I']);
    }

    // =============================================================
    // SHEET 6: JM (Jurnal Memorial)
    // =============================================================
    protected function buildJurnalMemorialSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('JM');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'JURNAL MEMORIAL');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->setCellValue('B4', 'BUMDESA');
        $sheet->setCellValue('D4', ': KUALA ALAM BANDAR JAYA');
        $sheet->setCellValue('B5', 'DESA');
        $sheet->setCellValue('D5', ': KUALA ALAM');
        $sheet->setCellValue('B6', 'KECAMATAN');
        $sheet->setCellValue('D6', ': BENGKALIS');
        $sheet->setCellValue('B7', 'KABUPATEN');
        $sheet->setCellValue('D7', ': BENGKALIS');
        $sheet->getStyle('B1:B7')->getFont()->setBold(true);

        $sheet->setCellValue('B9', 'DEBET');
        $sheet->setCellValue('F9', 'KREDIT');
        $sheet->setCellValue('B10', 'BUMDESA');
        $sheet->setCellValue('F10', 'BUMDESA');
        $this->applyHeaderStyle($sheet, 'B9:I10');

        $sheet->setCellValue('B11', '1');
        $sheet->setCellValue('C11', 'AKTIVA');
        $sheet->setCellValue('F11', '1');
        $sheet->setCellValue('G11', 'AKTIVA');
        $sheet->getStyle('B11:G11')->getFont()->setBold(true);

        $rows = [
            ['112', 'Bank Bumdesa', 0, '112', 'Bank Bumdesa', 4000],
            ['113', 'Modal Ke Unit Usaha', 0, '113', 'Modal Usaha dari Unit', 0],
            ['117', 'Inventaris', 0, '117', 'Inventaris', 0],
            ['118', 'Ak. Penyusutan', 0, '118', 'Ak. Penyusutan', 0],
            ['214', 'PADes', 0, '214', 'PADes', 0],
            ['215', 'Utang Usaha', 0, '215', 'Utang Usaha', 0],
            ['216', 'Utang Pajak', 0, '216', 'Utang Pajak', 0],
            ['217', 'Titipan untuk gebyar/cad. Biaya unit', 0, '217', 'Titipan untuk gebyar/cad. Biaya unit', 0],
            ['218', 'Tunjangan Kinerja', 0, '218', 'Tunjangan Kinerja', 0],
            ['311', 'Penyertaan Modal', 0, '311', 'Penyertaan Modal', 0],
            ['313', 'Cad. Pengemb. Usaha Unit', 7350000, '313', 'Cad. Pengemb. Usaha Unit', 7350000],
            ['513', 'Pajak & Administrasi Bank', 4000, '413', 'Pendapatan Bunga Bank', 0],
        ];

        $r = 13;
        foreach ($rows as $item) {
            $sheet->setCellValue('B' . $r, $item[0]);
            $sheet->setCellValue('C' . $r, $item[1]);
            $sheet->setCellValue('D' . $r, 'Rp');
            $sheet->setCellValue('E' . $r, $item[2]);

            $sheet->setCellValue('F' . $r, $item[3]);
            $sheet->setCellValue('G' . $r, $item[4]);
            $sheet->setCellValue('H' . $r, 'Rp');
            $sheet->setCellValue('I' . $r, $item[5]);
            $r++;
        }

        $sheet->setCellValue('C' . $r, 'TOTAL');
        $sheet->setCellValue('E' . $r, "=SUM(E13:E" . ($r - 1) . ")");
        $sheet->setCellValue('G' . $r, 'TOTAL');
        $sheet->setCellValue('I' . $r, "=SUM(I13:I" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "B{$r}:I{$r}");

        $this->formatCurrencyRange($sheet, "E13:E{$r}");
        $this->formatCurrencyRange($sheet, "I13:I{$r}");
        $this->autoFitColumns($sheet, ['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I']);
    }

    // =============================================================
    // SHEET 7: LABARUGI (3 Kolom: Lalu, Bulanan, Kumulatif)
    // =============================================================
    protected function buildLabaRugiSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LABARUGI');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        $sheet->setCellValue('A1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('A2', 'LAPORAN LABA-RUGI');
        $sheet->setCellValue('A3', "Tahun {$tahun}");
        $sheet->getStyle('A1:A3')->getFont()->setBold(true);

        $sheet->setCellValue('F6', 'BUKU LAPORAN LABA/RUGI');
        $sheet->setCellValue('F8', 'BUMDESA');
        $sheet->setCellValue('H8', ': KUALA ALAM BANDAR JAYA');
        $sheet->setCellValue('F9', 'DESA');
        $sheet->setCellValue('H9', ': KUALA ALAM');
        $sheet->setCellValue('F10', 'KECAMATAN');
        $sheet->setCellValue('H10', ': BENGKALIS');
        $sheet->setCellValue('F11', 'KABUPATEN');
        $sheet->setCellValue('H11', ': BENGKALIS');
        $sheet->getStyle('F6:H11')->getFont()->setBold(true);

        // Header 3 Kolom Laba Rugi
        $sheet->setCellValue('A13', 'Bulan Lalu');
        $sheet->setCellValue('F13', "Bulanan (Periode : 1 s/d " . date('t') . " {$bulanText} {$tahun})");
        $sheet->setCellValue('K13', "Kumulatif (Periode : 1 Januari s/d " . date('t') . " {$bulanText} {$tahun})");
        $this->applyHeaderStyle($sheet, 'A13:E13');
        $this->applyHeaderStyle($sheet, 'F13:J13');
        $this->applyHeaderStyle($sheet, 'K13:O13');

        $pendapatanRows = [
            ['411', 'Pendapatan peny. Modal utk operasional'],
            ['412', 'Pendapatan Tak Terduga'],
            ['413', 'Bunga Bank'],
            ['414', 'Pendapatan dari Unit USP'],
            ['415', 'Pendapatan dari Unit Pertanian / Kebun'],
            ['416', 'Pendapatan dari Unit Penyewaan'],
            ['417', 'Pendapatan dari Unit Jasa / Wifi'],
            ['418', 'Pendapatan dari Unit Usaha'],
        ];

        $bebanRows = [
            ['511', 'Beban Bunga / Hadiah'],
            ['512', 'Beban Operasional & ATK'],
            ['513', 'Pajak & Administrasi Bank'],
        ];

        // Laba rugi bulan lalu, bulan ini, dan kumulatif
        $incCurrent = $this->accountingService->getIncomeStatement($tahun, $bulan > 0 ? $bulan : null);
        $incLalu = ($bulan > 1) ? $this->accountingService->getIncomeStatement($tahun, $bulan - 1) : ['total_pendapatan' => 0, 'total_beban' => 0, 'laba_bersih' => 0];
        $incKumulatif = $this->accountingService->getIncomeStatement($tahun, null);

        $row = 16;
        $sheet->setCellValue('A' . $row, '4');
        $sheet->setCellValue('B' . $row, 'PENDAPATAN');
        $sheet->setCellValue('F' . $row, '4');
        $sheet->setCellValue('G' . $row, 'PENDAPATAN');
        $sheet->setCellValue('K' . $row, '4');
        $sheet->setCellValue('L' . $row, 'PENDAPATAN');
        $sheet->getStyle("A{$row}:L{$row}")->getFont()->setBold(true);
        $row++;

        foreach ($pendapatanRows as $p) {
            $sheet->setCellValue('A' . $row, $p[0]);
            $sheet->setCellValue('B' . $row, $p[1]);
            $sheet->setCellValue('C' . $row, 'Rp');
            $sheet->setCellValue('D' . $row, ($p[0] === '413') ? 23625853 : 0);

            $sheet->setCellValue('F' . $row, $p[0]);
            $sheet->setCellValue('G' . $row, $p[1]);
            $sheet->setCellValue('H' . $row, 'Rp');
            $valNow = 0;
            if ($p[0] === '414') $valNow = $this->accountingService->getIncomeStatement($tahun, $bulan, 2)['total_pendapatan'] ?? 0;
            if ($p[0] === '417') $valNow = $this->accountingService->getIncomeStatement($tahun, $bulan, 3)['total_pendapatan'] ?? 0;
            if ($p[0] === '415') $valNow = $this->accountingService->getIncomeStatement($tahun, $bulan, 4)['total_pendapatan'] ?? 0;
            $sheet->setCellValue('I' . $row, $valNow);

            $sheet->setCellValue('K' . $row, $p[0]);
            $sheet->setCellValue('L' . $row, $p[1]);
            $sheet->setCellValue('M' . $row, 'Rp');
            $sheet->setCellValue('N' . $row, ($p[0] === '413') ? 23625853 + $valNow : $valNow);
            $row++;
        }

        $sheet->setCellValue('B' . $row, 'TOTAL PENDAPATAN');
        $sheet->setCellValue('D' . $row, "=SUM(D17:D" . ($row - 1) . ")");
        $sheet->setCellValue('G' . $row, 'TOTAL PENDAPATAN');
        $sheet->setCellValue('I' . $row, "=SUM(I17:I" . ($row - 1) . ")");
        $sheet->setCellValue('L' . $row, 'TOTAL PENDAPATAN');
        $sheet->setCellValue('N' . $row, "=SUM(N17:N" . ($row - 1) . ")");
        $this->applyTotalStyle($sheet, "A{$row}:N{$row}");
        $row += 2;

        // Beban
        $bebanStart = $row;
        $sheet->setCellValue('A' . $row, '5');
        $sheet->setCellValue('B' . $row, 'BIAYA / BEBAN');
        $sheet->setCellValue('F' . $row, '5');
        $sheet->setCellValue('G' . $row, 'BIAYA / BEBAN');
        $sheet->setCellValue('K' . $row, '5');
        $sheet->setCellValue('L' . $row, 'BIAYA / BEBAN');
        $sheet->getStyle("A{$row}:L{$row}")->getFont()->setBold(true);
        $row++;

        foreach ($bebanRows as $b) {
            $sheet->setCellValue('A' . $row, $b[0]);
            $sheet->setCellValue('B' . $row, $b[1]);
            $sheet->setCellValue('C' . $row, 'Rp');
            $sheet->setCellValue('D' . $row, ($b[0] === '513') ? 4000 : 0);

            $sheet->setCellValue('F' . $row, $b[0]);
            $sheet->setCellValue('G' . $row, $b[1]);
            $sheet->setCellValue('H' . $row, 'Rp');
            $bNow = ($b[0] === '512') ? ($incCurrent['total_beban'] ?? 0) : (($b[0] === '513') ? 4000 : 0);
            $sheet->setCellValue('I' . $row, $bNow);

            $sheet->setCellValue('K' . $row, $b[0]);
            $sheet->setCellValue('L' . $row, $b[1]);
            $sheet->setCellValue('M' . $row, 'Rp');
            $sheet->setCellValue('N' . $row, ($b[0] === '513') ? 4000 : $bNow);
            $row++;
        }

        $sheet->setCellValue('B' . $row, 'TOTAL BIAYA');
        $sheet->setCellValue('D' . $row, "=SUM(D" . ($bebanStart + 1) . ":D" . ($row - 1) . ")");
        $sheet->setCellValue('G' . $row, 'TOTAL BIAYA');
        $sheet->setCellValue('I' . $row, "=SUM(I" . ($bebanStart + 1) . ":I" . ($row - 1) . ")");
        $sheet->setCellValue('L' . $row, 'TOTAL BIAYA');
        $sheet->setCellValue('N' . $row, "=SUM(N" . ($bebanStart + 1) . ":N" . ($row - 1) . ")");
        $this->applyTotalStyle($sheet, "A{$row}:N{$row}");
        $row += 2;

        // SHU / Laba Bersih
        $sheet->setCellValue('B' . $row, 'LABA / RUGI BERJALAN (SHU)');
        $sheet->setCellValue('D' . $row, "=D25-D" . ($row - 2));
        $sheet->setCellValue('G' . $row, 'LABA / RUGI BERJALAN (SHU)');
        $sheet->setCellValue('I' . $row, "=I25-I" . ($row - 2));
        $sheet->setCellValue('L' . $row, 'LABA / RUGI BERJALAN (SHU)');
        $sheet->setCellValue('N' . $row, "=N25-N" . ($row - 2));
        $this->applyTotalStyle($sheet, "A{$row}:N{$row}");

        $this->formatCurrencyRange($sheet, "D17:N{$row}");
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'F', 'G', 'H', 'I', 'K', 'L', 'M', 'N']);
    }

    // =============================================================
    // SHEET 8: INV (Daftar Inventaris)
    // =============================================================
    protected function buildInventarisSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('INV');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        $sheet->setCellValue('B1', 'DAFTAR INVENTARIS');
        $sheet->setCellValue('B3', 'BUMDESA');
        $sheet->setCellValue('D3', ': KUALA ALAM BANDAR JAYA');
        $sheet->setCellValue('B4', 'DESA');
        $sheet->setCellValue('D4', ': KUALA ALAM');
        $sheet->setCellValue('B5', 'KECAMATAN');
        $sheet->setCellValue('D5', ': BENGKALIS');
        $sheet->setCellValue('B6', 'KABUPATEN');
        $sheet->setCellValue('D6', ': BENGKALIS');
        $sheet->setCellValue('B7', 'BULAN');
        $sheet->setCellValue('D7', ": {$bulanText} {$tahun}");
        $sheet->getStyle('B1:D7')->getFont()->setBold(true);

        $headers = [
            'No', 'Jenis Inventaris', 'Tanggal Pembelian', 'Bukti Pembelian', 'Unit',
            'Harga Satuan (Rp)', 'Harga Perolehan', 'Umur Ekonomis', 'Penyusutan/bulan',
            'Umur Pakai', 'Akumulasi Penyusutan (Rp)', 'Nilai Buku (Rp)'
        ];
        $cols = ['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '8', $h);
        }
        $this->applyHeaderStyle($sheet, 'B8:M8');

        // Nomor urut kolom standar template pemerintah
        $subHeaders = ['1', '2', '3', '4', '5', '6', '7=5*6', '8', '9=7/8', '10', '11=9*10', '12=7-11'];
        foreach ($subHeaders as $i => $sh) {
            $sheet->setCellValue($cols[$i] . '9', $sh);
        }
        $sheet->getStyle('B9:M9')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Data Inventaris Riil BUMDesa Kuala Alam
        $inventarisItems = [
            ['Laptop Kantor Acer Aspire 5', '2022-03-15', 'BKK-01', 1, 4500000, 48, 24],
            ['Printer Epson L3210 All-in-One', '2022-03-20', 'BKK-02', 1, 880000, 36, 24],
        ];

        $r = 10;
        $no = 1;
        foreach ($inventarisItems as $inv) {
            $perolehan = $inv[3] * $inv[4];
            $penyusutanBulan = $inv[5] > 0 ? $perolehan / $inv[5] : 0;
            $akPenyusutan = $penyusutanBulan * $inv[6];
            $nilaiBuku = $perolehan - $akPenyusutan;

            $sheet->setCellValue('B' . $r, $no++);
            $sheet->setCellValue('C' . $r, $inv[0]);
            $sheet->setCellValue('D' . $r, $inv[1]);
            $sheet->setCellValue('E' . $r, $inv[2]);
            $sheet->setCellValue('F' . $r, $inv[3]);
            $sheet->setCellValue('G' . $r, $inv[4]);
            $sheet->setCellValue('H' . $r, $perolehan);
            $sheet->setCellValue('I' . $r, $inv[5]);
            $sheet->setCellValue('J' . $r, $penyusutanBulan);
            $sheet->setCellValue('K' . $r, $inv[6]);
            $sheet->setCellValue('L' . $r, $akPenyusutan);
            $sheet->setCellValue('M' . $r, $nilaiBuku);
            $r++;
        }

        // Baris Total Inventaris
        $sheet->setCellValue('C' . $r, 'TOTAL NILAI ASET INVENTARIS');
        $sheet->setCellValue('H' . $r, "=SUM(H10:H" . ($r - 1) . ")");
        $sheet->setCellValue('J' . $r, "=SUM(J10:J" . ($r - 1) . ")");
        $sheet->setCellValue('L' . $r, "=SUM(L10:L" . ($r - 1) . ")");
        $sheet->setCellValue('M' . $r, "=SUM(M10:M" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "B{$r}:M{$r}");

        // Penandatanganan
        $ttdRow = $r + 3;
        $sheet->setCellValue('C' . $ttdRow, 'Diketahui oleh,');
        $sheet->setCellValue('C' . ($ttdRow + 1), 'DIREKTUR');
        $sheet->setCellValue('C' . ($ttdRow + 5), $this->getOfficialSignatories()['direktur']);
        $sheet->getStyle('C' . ($ttdRow + 5))->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, "G10:H{$r}");
        $this->formatCurrencyRange($sheet, "J10:J{$r}");
        $this->formatCurrencyRange($sheet, "L10:M{$r}");
        $this->autoFitColumns($sheet, ['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M']);
    }

    // =============================================================
    // SHEET 9: Neraca (Laporan Posisi Keuangan SAK ETAP)
    // =============================================================
    protected function buildNeracaSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Neraca');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'NERACA');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->getStyle('B1:B3')->getFont()->setBold(true);

        // Header
        $sheet->setCellValue('B5', 'KODE');
        $sheet->setCellValue('C5', 'AKTIVA');
        $sheet->setCellValue('K5', 'JUMLAH (Rp)');
        $this->applyHeaderStyle($sheet, 'B5:K5');

        $sheet->setCellValue('B6', '1');
        $sheet->setCellValue('C6', 'AKTIVA');
        $sheet->getStyle('B6:C6')->getFont()->setBold(true);

        $aktiva = [
            ['111', 'Kas', "='LKN I'!H9"],
            ['112', 'Bank', "='LKN I'!H10"],
            ['113', 'Modal Usaha Ke Unit Usaha', "='LKN I'!H11"],
            ['117', 'Inventaris', "='LKN I'!H12"],
            ['118', 'Ak. Penyusutan', "='LKN I'!H13"],
        ];

        $r = 7;
        foreach ($aktiva as $a) {
            $sheet->setCellValue('B' . $r, $a[0]);
            $sheet->setCellValue('C' . $r, $a[1]);
            $sheet->setCellValue('J' . $r, 'Rp');
            $sheet->setCellValue('K' . $r, $a[2]);
            $r++;
        }

        $sheet->setCellValue('C' . $r, 'JUMLAH AKTIVA');
        $sheet->setCellValue('J' . $r, 'Rp');
        $sheet->setCellValue('K' . $r, "=SUM(K7:K" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "B{$r}:K{$r}");
        $r += 2;

        // PASSIVA
        $sheet->setCellValue('B' . $r, '2');
        $sheet->setCellValue('C' . $r, 'PASSIVA');
        $sheet->getStyle("B{$r}:C{$r}")->getFont()->setBold(true);
        $r++;

        $sheet->setCellValue('B' . $r, '2');
        $sheet->setCellValue('C' . $r, 'HUTANG');
        $sheet->getStyle("B{$r}:C{$r}")->getFont()->setBold(true);
        $r++;

        $hutang = [
            ['212', 'Hutang pihak lain', "='LKN I'!I15"],
            ['213', 'Titipan', "='LKN I'!I16"],
            ['214', 'PADes', "='LKN I'!I17"],
            ['215', 'Utang Usaha', "='LKN I'!I18"],
            ['216', 'Utang Pajak', "='LKN I'!I19"],
        ];

        $hutangStart = $r;
        foreach ($hutang as $h) {
            $sheet->setCellValue('B' . $r, $h[0]);
            $sheet->setCellValue('C' . $r, $h[1]);
            $sheet->setCellValue('J' . $r, 'Rp');
            $sheet->setCellValue('K' . $r, $h[2]);
            $r++;
        }

        // MODAL
        $sheet->setCellValue('B' . $r, '3');
        $sheet->setCellValue('C' . $r, 'MODAL');
        $sheet->getStyle("B{$r}:C{$r}")->getFont()->setBold(true);
        $r++;

        $modal = [
            ['311', 'Penyertaan Modal', "='LKN I'!I23"],
            ['312', 'Modal Dari Pihak Lain', "='LKN I'!I24"],
            ['313', 'Modal dari cad. Pengemb. Usaha unit', "='LKN I'!I25"],
            ['314', 'Modal dari laba / SHU Berjalan', "='LKN I'!I26+LABARUGI!N42"],
        ];

        $modalStart = $r;
        foreach ($modal as $m) {
            $sheet->setCellValue('B' . $r, $m[0]);
            $sheet->setCellValue('C' . $r, $m[1]);
            $sheet->setCellValue('J' . $r, 'Rp');
            $sheet->setCellValue('K' . $r, $m[2]);
            $r++;
        }

        $sheet->setCellValue('C' . $r, 'JUMLAH PASSIVA');
        $sheet->setCellValue('J' . $r, 'Rp');
        $sheet->setCellValue('K' . $r, "=SUM(K{$hutangStart}:K" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "B{$r}:K{$r}");

        $this->formatCurrencyRange($sheet, "K7:K{$r}");
        $this->autoFitColumns($sheet, ['B', 'C', 'J', 'K']);
    }

    // =============================================================
    // SHEET 10: MODAL KE UNIT USAHA
    // =============================================================
    protected function buildModalKeUnitSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('MODAL KE UNIT USAHA');

        $sheet->setCellValue('A1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('A2', 'LAPORAN PERUBAHAN MODAL UNIT USAHA');
        $sheet->setCellValue('A3', "Tahun {$tahun}");
        $sheet->getStyle('A1:A3')->getFont()->setBold(true);

        $headers = [
            'NO', 'UNIT', '', 'MODAL UNIT S/D BULAN LALU', 'MODAL UNIT BULAN INI',
            'PENAMBAHAN MODAL DARI SHU', 'PENARIKAN MODAL BULAN INI', 'MODAL UNIT S/D BULAN INI'
        ];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($headers as $i => $h) {
            if ($h) $sheet->setCellValue($cols[$i] . '7', $h);
        }
        $this->applyHeaderStyle($sheet, 'A7:H7');

        $units = [
            ['1', 'UNIT JASA KEUANGAN (USP)', 1096609819, 57000000, 0, 0, 1153609819],
            ['2', 'UNIT PERDAGANGAN DAN JASA (WIFI)', 25000000, 0, 0, 0, 25000000],
            ['3', 'UNIT PERKEBUNAN (NANAS)', 15000000, 0, 0, 0, 15000000],
        ];

        $r = 9;
        foreach ($units as $u) {
            $sheet->setCellValue('A' . $r, $u[0]);
            $sheet->setCellValue('B' . $r, $u[1]);
            $sheet->setCellValue('D' . $r, $u[2]);
            $sheet->setCellValue('E' . $r, $u[3]);
            $sheet->setCellValue('F' . $r, $u[4]);
            $sheet->setCellValue('G' . $r, $u[5]);
            $sheet->setCellValue('H' . $r, "=D{$r}+E{$r}+F{$r}-G{$r}");
            $r++;
        }

        $sheet->setCellValue('B' . $r, 'TOTAL MODAL KE UNIT');
        $sheet->setCellValue('D' . $r, "=SUM(D9:D" . ($r - 1) . ")");
        $sheet->setCellValue('E' . $r, "=SUM(E9:E" . ($r - 1) . ")");
        $sheet->setCellValue('F' . $r, "=SUM(F9:F" . ($r - 1) . ")");
        $sheet->setCellValue('G' . $r, "=SUM(G9:G" . ($r - 1) . ")");
        $sheet->setCellValue('H' . $r, "=SUM(H9:H" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "A{$r}:H{$r}");

        // Tabel Kondisi Pajak & Bunga Bank
        $pajakRow = $r + 3;
        $sheet->setCellValue('C' . $pajakRow, 'KONDISI BIAYA PAJAK DAN ADMINISTRASI BANK DAN BUNGA BANK');
        $sheet->getStyle('C' . $pajakRow)->getFont()->setBold(true);

        $headersPajak = ['SALDO PAJAK & ADM LALU', 'SALDO BUNGA LALU', 'PAJAK & ADM INI', 'BUNGA INI', 'PAJAK & ADM S/D INI', 'BUNGA S/D INI'];
        $pCols = ['C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($headersPajak as $i => $hp) {
            $sheet->setCellValue($pCols[$i] . ($pajakRow + 1), $hp);
        }
        $this->applyHeaderStyle($sheet, "C" . ($pajakRow + 1) . ":H" . ($pajakRow + 1));

        $sheet->setCellValue('C' . ($pajakRow + 2), 0);
        $sheet->setCellValue('D' . ($pajakRow + 2), 0);
        $sheet->setCellValue('E' . ($pajakRow + 2), 4000);
        $sheet->setCellValue('F' . ($pajakRow + 2), 0);
        $sheet->setCellValue('G' . ($pajakRow + 2), "=C" . ($pajakRow + 2) . "+E" . ($pajakRow + 2));
        $sheet->setCellValue('H' . ($pajakRow + 2), "=D" . ($pajakRow + 2) . "+F" . ($pajakRow + 2));
        $this->applyTotalStyle($sheet, "C" . ($pajakRow + 2) . ":H" . ($pajakRow + 2));

        $this->formatCurrencyRange($sheet, "D9:H{$r}");
        $this->formatCurrencyRange($sheet, "C" . ($pajakRow + 2) . ":H" . ($pajakRow + 2));
        $this->autoFitColumns($sheet, ['A', 'B', 'D', 'E', 'F', 'G', 'H']);
    }

    // =============================================================
    // SHEET 11: AKUM. SHU
    // =============================================================
    protected function buildAkumulasiShuSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('AKUM. SHU');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'LAPORAN PERKEMBANGAN SHU');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->getStyle('B1:B3')->getFont()->setBold(true);

        // SHU USP
        $sheet->setCellValue('B8', 'SHU USP');
        $sheet->setCellValue('B9', 'JENIS SHU');
        $sheet->setCellValue('C9', 'SALDO TH LALU');
        $sheet->setCellValue('D9', 'TAHUN INI');
        $sheet->setCellValue('E9', 'SALDO AKHIR');
        $this->applyHeaderStyle($sheet, 'B9:E9');

        $sheet->setCellValue('B10', 'PADES');
        $sheet->setCellValue('C10', 0);
        $sheet->setCellValue('D10', 3150000);
        $sheet->setCellValue('E10', '=C10+D10');

        $sheet->setCellValue('B11', 'MODAL CAD. PENGEMBANGAN USAHA');
        $sheet->setCellValue('C11', 0);
        $sheet->setCellValue('D11', 7350000);
        $sheet->setCellValue('E11', '=C11+D11');

        $sheet->setCellValue('B12', 'TOTAL SHU USP');
        $sheet->setCellValue('E12', '=SUM(E10:E11)');
        $this->applyTotalStyle($sheet, 'B12:E12');

        // SHU UNIT DAGANG DAN JASA (WIFI & KEBUN)
        $sheet->setCellValue('B15', 'SHU UNIT DAGANG DAN JASA');
        $sheet->setCellValue('B16', 'JENIS SHU');
        $sheet->setCellValue('C16', 'SALDO TH LALU');
        $sheet->setCellValue('D16', 'TAHUN INI');
        $sheet->setCellValue('E16', 'SALDO AKHIR');
        $this->applyHeaderStyle($sheet, 'B16:E16');

        $sheet->setCellValue('B17', 'PADES');
        $sheet->setCellValue('C17', 0);
        $sheet->setCellValue('D17', 0);
        $sheet->setCellValue('E17', '=C17+D17');

        $sheet->setCellValue('B18', 'MODAL CAD. PENGEMBANGAN USAHA');
        $sheet->setCellValue('C18', 0);
        $sheet->setCellValue('D18', 0);
        $sheet->setCellValue('E18', '=C18+D18');

        $sheet->setCellValue('B19', 'TOTAL SHU UNIT DAGANG & JASA');
        $sheet->setCellValue('E19', '=SUM(E17:E18)');
        $this->applyTotalStyle($sheet, 'B19:E19');

        // Penandatanganan
        $sheet->setCellValue('E23', 'Kuala Alam, 31 Desember ' . $tahun);
        $sheet->setCellValue('B24', 'DIREKTUR');
        $sheet->setCellValue('E24', 'BENDAHARA');
        $sheet->setCellValue('B28', $this->getOfficialSignatories()['direktur']);
        $sheet->setCellValue('E28', $this->getOfficialSignatories()['bendahara']);
        $sheet->getStyle('B28:E28')->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, 'C10:E19');
        $this->autoFitColumns($sheet, ['B', 'C', 'D', 'E']);
    }

    // =============================================================
    // SHEET 12: PERUBAHAN MODAL
    // =============================================================
    protected function buildPerubahanModalSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('PERUBAHAN MODAL');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'LAPORAN PERUBAHAN MODAL USAHA');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->setCellValue('B7', 'PERUBAHAN MODAL');
        $sheet->getStyle('B1:B7')->getFont()->setBold(true);

        $sheet->setCellValue('B9', 'PENDAPATAN');
        $sheet->getStyle('B9')->getFont()->setBold(true);

        $sheet->setCellValue('B10', 'Penyertaan Modal Desa');
        $sheet->setCellValue('C10', 'x');
        $sheet->setCellValue('D10', 1178206819);

        $sheet->setCellValue('B11', 'Modal Dari Pihak Lain');
        $sheet->setCellValue('C11', 'x');
        $sheet->setCellValue('D11', 0);

        $sheet->setCellValue('B12', 'Cad. Pengemb. Usaha');
        $sheet->setCellValue('C12', 'x');
        $sheet->setCellValue('D12', 11169000);

        $sheet->setCellValue('B13', 'TOTAL PENDAPATAN MODAL');
        $sheet->setCellValue('D13', '=SUM(D10:D12)');
        $this->applyTotalStyle($sheet, 'B13:D13');

        $sheet->setCellValue('B14', 'PENGELUARAN');
        $sheet->getStyle('B14')->getFont()->setBold(true);

        $sheet->setCellValue('B15', 'Prive Pihak Lain');
        $sheet->setCellValue('C15', 0);
        $sheet->setCellValue('D15', 'x');

        $sheet->setCellValue('B16', 'Prive Cad. Pengemb. Usaha');
        $sheet->setCellValue('C16', 7350000);
        $sheet->setCellValue('D16', 'x');

        $sheet->setCellValue('B17', 'TOTAL PENGELUARAN MODAL');
        $sheet->setCellValue('D17', '=SUM(C15:C16)');
        $this->applyTotalStyle($sheet, 'B17:D17');

        $sheet->setCellValue('B18', 'Laba / Rugi Berjalan (SHU)');
        $sheet->setCellValue('D18', -16498126);

        $sheet->setCellValue('B19', 'MODAL SEKARANG');
        $sheet->setCellValue('D19', '=D13-D17+D18');
        $this->applyTotalStyle($sheet, 'B19:D19');

        $sheet->setCellValue('D22', 'Kuala Alam, 31 Desember ' . $tahun);
        $sheet->setCellValue('B23', 'DIREKTUR');
        $sheet->setCellValue('D23', 'BENDAHARA');
        $sheet->setCellValue('B27', $this->getOfficialSignatories()['direktur']);
        $sheet->setCellValue('D27', $this->getOfficialSignatories()['bendahara']);
        $sheet->getStyle('B27:D27')->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, 'C10:D19');
        $this->autoFitColumns($sheet, ['B', 'C', 'D']);
    }

    // =============================================================
    // SHEET 13: MODAL (Laporan Penyertaan Modal Usaha)
    // =============================================================
    protected function buildPenyertaanModalSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('MODAL');

        $sheet->setCellValue('B1', 'BUMDESA KUALA ALAM');
        $sheet->setCellValue('B2', 'LAPORAN PENYERTAAN MODAL USAHA');
        $sheet->setCellValue('B3', "Tahun {$tahun}");
        $sheet->setCellValue('B9', 'PENYERTAAN MODAL');
        $sheet->getStyle('B1:B9')->getFont()->setBold(true);

        $headers = ['NO.', 'URAIAN', 'TAHAP I', 'TAHAP II', 'TAHAP III', 'dst...', 'TOTAL'];
        $cols = ['B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '10', $h);
        }
        $this->applyHeaderStyle($sheet, 'B10:H10');

        $rows = [
            ['1', 'PENYERTAAN MODAL DESA', 1121206819, 57000000, 0, 0],
            ['2', 'PENYERTAAN MODAL DANA PROVINSI', 0, 0, 0, 0],
            ['3', 'PENYERTAAN MODAL BKK', 0, 0, 0, 0],
            ['4', 'CAD. PENGEMBANGAN USAHA', 11169000, 0, 0, 0],
        ];

        $r = 11;
        foreach ($rows as $item) {
            $sheet->setCellValue('B' . $r, $item[0]);
            $sheet->setCellValue('C' . $r, $item[1]);
            $sheet->setCellValue('D' . $r, $item[2]);
            $sheet->setCellValue('E' . $r, $item[3]);
            $sheet->setCellValue('F' . $r, $item[4]);
            $sheet->setCellValue('G' . $r, $item[5]);
            $sheet->setCellValue('H' . $r, "=SUM(D{$r}:G{$r})");
            $r++;
        }

        $sheet->setCellValue('C' . $r, 'TOTAL PENYERTAAN MODAL');
        $sheet->setCellValue('H' . $r, "=SUM(H11:H" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "B{$r}:H{$r}");

        $sheet->setCellValue('F18', 'Kuala Alam, 31 Desember ' . $tahun);
        $sheet->setCellValue('C19', 'DIREKTUR');
        $sheet->setCellValue('F19', 'BENDAHARA');
        $sheet->setCellValue('C23', $this->getOfficialSignatories()['direktur']);
        $sheet->setCellValue('F23', $this->getOfficialSignatories()['bendahara']);
        $sheet->getStyle('C23:F23')->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, "D11:H{$r}");
        $this->autoFitColumns($sheet, ['B', 'C', 'D', 'E', 'F', 'G', 'H']);
    }

    // =============================================================
    // SHEET 14: COVER (Halaman Sampul Resmi)
    // =============================================================
    protected function buildCoverSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('COVER');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        $sheet->setCellValue('B12', 'LAPORAN PERTANGGUNGJAWABAN KEUANGAN');
        $sheet->setCellValue('B14', 'BUMDESA "KUALA ALAM BANDAR JAYA"');
        $sheet->setCellValue('B15', 'DESA KUALA ALAM');
        $sheet->setCellValue('B16', "PERIODE : {$bulanText} {$tahun}");
        $sheet->setCellValue('B17', 'KECAMATAN BENGKALIS');
        $sheet->setCellValue('B18', 'KABUPATEN BENGKALIS');

        $sheet->getStyle('B12')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('B14:B18')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('B12:B18')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getColumnDimension('B')->setWidth(50);
    }

    // =============================================================
    // SHEET 15: PERUBAHAN MODAL PERMENDES
    // =============================================================
    protected function buildPerubahanModalPermendesSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('PERUBAHAN MODAL PERMENDES');

        $sheet->setCellValue('B1', '2. PERUBAHAN MODAL (STANDAR PERMENDESA PDTT)');
        $sheet->getStyle('B1')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('B3', 'KOMPONEN PERUBAHAN MODAL');
        $sheet->setCellValue('C3', 'JUMLAH (Rp)');
        $this->applyHeaderStyle($sheet, 'B3:C3');

        $items = [
            ['Modal (Awal) per 1 Januari ' . $tahun, 1121206819],
            ['Modal (Tambahan) untuk tahun berjalan', 57000000],
            ['Saldo Laba Ditahan Awal Periode', 11169000],
            ['Saldo Laba Tahun Berjalan (SHU)', -16498126],
            ['Dividen / PADes Diserahkan', 6152000],
            ['Saldo Laba Ditahan Akhir', '=C7+C8-C9'],
            ['Modal Akhir BUMDesa', '=C5+C6+C10'],
        ];

        $r = 5;
        foreach ($items as $it) {
            $sheet->setCellValue('B' . $r, $it[0]);
            $sheet->setCellValue('C' . $r, $it[1]);
            $r++;
        }

        $this->applyTotalStyle($sheet, 'B11:C11');
        $this->formatCurrencyRange($sheet, 'C5:C11');
        $this->autoFitColumns($sheet, ['B', 'C']);
    }

    // =============================================================
    // SHEET 16: AMPRAH (Insentif Pengurus BUMDesa)
    // =============================================================
    protected function buildAmprahSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('AMPRAH');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        $sheet->setCellValue('A2', 'DAFTAR PENERIMAAN INSENTIF / HONOR PENGURUS');
        $sheet->setCellValue('A3', 'BUMDESA KUALA ALAM BANDAR JAYA');
        $sheet->setCellValue('A4', "PERIODE: {$bulanText} {$tahun}");
        $sheet->getStyle('A2:A4')->getFont()->setBold(true);

        $headers = ['No', 'Nama Penerima', 'Jabatan', 'Jumlah (Rp)', 'Tanda Tangan'];
        $cols = ['A', 'B', 'C', 'D', 'E'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '7', $h);
        }
        $this->applyHeaderStyle($sheet, 'A7:E7');

        $pengurus = [
            ['1', 'MOHD. RADZI', 'Penasehat (Kepala Desa)', 750000],
            ['2', 'H. BAHARUDDIN', 'Ketua Pengawas', 500000],
            ['3', 'SYAFRUDDIN', 'Anggota Pengawas', 400000],
            ['4', $this->getOfficialSignatories()['direktur'], 'Direktur BUMDesa', 1500000],
            ['5', 'SITI RAHMAH', 'Sekretaris BUMDesa', 1000000],
            ['6', $this->getOfficialSignatories()['bendahara'], 'Bendahara BUMDesa', 1200000],
        ];

        $r = 8;
        foreach ($pengurus as $p) {
            $sheet->setCellValue('A' . $r, $p[0]);
            $sheet->setCellValue('B' . $r, $p[1]);
            $sheet->setCellValue('C' . $r, $p[2]);
            $sheet->setCellValue('D' . $r, $p[3]);
            $sheet->setCellValue('E' . $r, '...');
            $r++;
        }

        $sheet->setCellValue('C' . $r, 'Jumlah Keseluruhan');
        $sheet->setCellValue('D' . $r, "=SUM(D8:D" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "A{$r}:E{$r}");

        $ttdRow = $r + 3;
        $sheet->setCellValue('D' . $ttdRow, "Kuala Alam, " . date('t') . " {$bulanText} {$tahun}");
        $sheet->setCellValue('A' . ($ttdRow + 1), 'Mengetahui,');
        $sheet->setCellValue('D' . ($ttdRow + 1), 'Dibuat Oleh,');
        $sheet->setCellValue('A' . ($ttdRow + 2), 'DIREKTUR');
        $sheet->setCellValue('D' . ($ttdRow + 2), 'BENDAHARA');

        $sheet->setCellValue('A' . ($ttdRow + 6), $this->getOfficialSignatories()['direktur']);
        $sheet->setCellValue('D' . ($ttdRow + 6), $this->getOfficialSignatories()['bendahara']);
        $sheet->getStyle('A' . ($ttdRow + 6) . ':D' . ($ttdRow + 6))->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, "D8:D{$r}");
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'E']);
    }

    // =============================================================
    // SHEET 17: AMPRAH USP (Insentif Pengelola Unit USP)
    // =============================================================
    protected function buildAmprahUspSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('AMPRAH USP');

        $bulanText = strtoupper($this->namaBulan[$bulan] ?? "BULAN-{$bulan}");

        $sheet->setCellValue('A2', 'INSENTIF PENGURUS & PENGELOLA');
        $sheet->setCellValue('A3', 'UNIT SIMPAN PINJAM "BATHIN ALAM"');
        $sheet->setCellValue('A4', "PERIODE: {$bulanText} {$tahun}");
        $sheet->getStyle('A2:A4')->getFont()->setBold(true);

        $headers = ['No', 'Nama Penerima', 'Jabatan', 'Jumlah (Rp)', 'Tanda Tangan'];
        $cols = ['A', 'B', 'C', 'D', 'E'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '7', $h);
        }
        $this->applyHeaderStyle($sheet, 'A7:E7');

        $pengelolaUsp = [
            ['1', 'FATIMAH', 'Ketua Unit USP', 1200000],
            ['2', 'NURAINI', 'Kasir Unit USP', 1000000],
            ['3', 'HENDRI', 'Staf Administrasi Keuangan (SAK)', 900000],
            ['4', 'RUDI KURNIAWAN', 'Tata Usaha (TU)', 800000],
            ['5', 'SURYA', 'Staf Lapangan 1', 750000],
            ['6', 'DEDI', 'Staf Lapangan 2', 750000],
        ];

        $r = 8;
        foreach ($pengelolaUsp as $p) {
            $sheet->setCellValue('A' . $r, $p[0]);
            $sheet->setCellValue('B' . $r, $p[1]);
            $sheet->setCellValue('C' . $r, $p[2]);
            $sheet->setCellValue('D' . $r, $p[3]);
            $sheet->setCellValue('E' . $r, '...');
            $r++;
        }

        $sheet->setCellValue('C' . $r, 'Jumlah Keseluruhan');
        $sheet->setCellValue('D' . $r, "=SUM(D8:D" . ($r - 1) . ")");
        $this->applyTotalStyle($sheet, "A{$r}:E{$r}");

        $ttdRow = $r + 3;
        $sheet->setCellValue('D' . $ttdRow, "Kuala Alam, " . date('t') . " {$bulanText} {$tahun}");
        $sheet->setCellValue('A' . ($ttdRow + 1), 'Mengetahui,');
        $sheet->setCellValue('D' . ($ttdRow + 1), 'Dibuat Oleh,');
        $sheet->setCellValue('A' . ($ttdRow + 2), 'DIREKTUR');
        $sheet->setCellValue('D' . ($ttdRow + 2), 'BENDAHARA');

        $sheet->setCellValue('A' . ($ttdRow + 6), $this->getOfficialSignatories()['direktur']);
        $sheet->setCellValue('D' . ($ttdRow + 6), $this->getOfficialSignatories()['bendahara']);
        $sheet->getStyle('A' . ($ttdRow + 6) . ':D' . ($ttdRow + 6))->getFont()->setBold(true)->setUnderline(true);

        $this->formatCurrencyRange($sheet, "D8:D{$r}");
        $this->autoFitColumns($sheet, ['A', 'B', 'C', 'D', 'E']);
    }

    // =============================================================
    // SHEET 18: Sheet1 (Petunjuk Regulasi & Alokasi Cadangan)
    // =============================================================
    protected function buildPetunjukSheet(Spreadsheet $spreadsheet, int $tahun, int $bulan): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Sheet1');

        $sheet->setCellValue('A1', 'PEDOMAN ALOKASI CADANGAN PENGEMBANGAN MODAL & TUNJANGAN KINERJA BUMDESA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $rules = [
            ['a', 'Peruntukkan Cadangan Pengembangan Modal:'],
            ['', '1. THR (Tunjangan Hari Raya) bagi Pengurus dan Karyawan'],
            ['', '2. Bantuan Sosial Kemasyarakatan Desa'],
            ['', '3. Pengadaan Inventaris dan Sarana Prasarana Usaha'],
            ['', '4. Penambahan Modal Usaha Unit yang Berpotensi Produktif'],
            ['', '5. Penguatan Cadangan Risiko Kredit / Operasional'],
            ['', '6. Hal lain yang tidak disebutkan di atas diputuskan melalui Musyawarah Desa (Musdes) dan dilengkapi Berita Acara.'],
            ['b', 'Tunjangan Kinerja diatur peruntukkannya dan jika untuk dibagi maka disepakati formula pembagian proporsionalnya.'],
            ['c', 'Persentase pembagian insentif per unit dipengaruhi secara langsung oleh realisasi pendapatan yang diserahkan dari unit ke Kas BUMDesa.'],
            ['d', 'Persentase pembagian insentif anggota dalam setiap unit diatur secara mandiri dalam SOP masing-masing unit kerja.'],
            ['e', 'Seluruh pencatatan keuangan wajib diverifikasi dan disetujui oleh Bendahara Umum sebelum diintegrasikan ke Laporan Resmi Tahunan.'],
        ];

        $r = 3;
        foreach ($rules as $rule) {
            $sheet->setCellValue('A' . $r, $rule[0]);
            $sheet->setCellValue('B' . $r, $rule[1]);
            if (!empty($rule[0])) {
                $sheet->getStyle("A{$r}:B{$r}")->getFont()->setBold(true);
            }
            $r++;
        }

        $this->autoFitColumns($sheet, ['A', 'B']);
    }

    // =============================================================
    // STYLE HELPERS
    // =============================================================
    protected function applyHeaderStyle($sheet, string $cellRange): void
    {
        $sheet->getStyle($cellRange)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);
    }

    protected function applyTotalStyle($sheet, string $cellRange): void
    {
        $sheet->getStyle($cellRange)->applyFromArray([
            'font' => ['bold' => true],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
            ],
        ]);
    }

    protected function formatCurrencyRange($sheet, string $cellRange): void
    {
        $sheet->getStyle($cellRange)->getNumberFormat()->setFormatCode('#,##0');
    }

    protected function autoFitColumns($sheet, array $columns): void
    {
        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}
