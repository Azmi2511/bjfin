<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LaporanKeuangan;
use App\Models\Transaksi;
use App\Models\UnitUsaha;
use App\Services\AccountingService;
use App\Services\ApprovalService;
use App\Services\KonverterKecamatan;
use App\Services\UnitReportService;
use Illuminate\Http\Request;
use RealRashid\SweetAlert\Facades\Alert;

class ReportController extends Controller
{
    protected AccountingService $accounting;
    protected ApprovalService $approval;
    protected KonverterKecamatan $konverter;
    protected UnitReportService $unitReport;

    public function __construct(
        AccountingService $accounting,
        ApprovalService $approval,
        KonverterKecamatan $konverter,
        UnitReportService $unitReport
    ) {
        $this->accounting = $accounting;
        $this->approval = $approval;
        $this->konverter = $konverter;
        $this->unitReport = $unitReport;
    }

    /**
     * Tampilan Laporan Keuangan SAK ETAP Terkonsolidasi atau Per Unit Usaha.
     */
    public function index(Request $request)
    {
        $availableYears = Transaksi::selectRaw('DISTINCT YEAR(tanggal) as thn')
            ->orderByDesc('thn')
            ->pluck('thn')
            ->toArray();

        if (empty($availableYears)) {
            $availableYears = [2025, 2024, 2023];
        }

        $tahun = (int) $request->query('tahun', $availableYears[0]);
        $bulanQuery = $request->query('bulan');
        $bulan = ($bulanQuery === null || $bulanQuery === 'all' || $bulanQuery === '0' || $bulanQuery === '') 
            ? null 
            : (int) $bulanQuery;

        $units = UnitUsaha::orderBy('id_unit')->get();
        $unitIdQuery = $request->query('id_unit');
        $unitId = ($unitIdQuery !== null && $unitIdQuery !== 'all' && $unitIdQuery !== '' && $unitIdQuery !== '0') 
            ? (int) $unitIdQuery 
            : null;

        $selectedUnit = $unitId ? UnitUsaha::find($unitId) : null;

        $income = $this->accounting->getIncomeStatement($tahun, $bulan, $unitId);
        $balance = $this->accounting->getBalanceSheet($tahun, $bulan, $unitId);
        $journal = $this->accounting->getGeneralJournal($tahun, $bulan, $unitId);
        $ledger = $this->accounting->getGeneralLedger($tahun, $bulan, $unitId);
        $trialBalance = $this->accounting->getTrialBalance($tahun, $bulan, $unitId);

        $report = $this->approval->prepareReportDraft($tahun, $bulan ?? 0)->load('director');

        // Hitung Saldo Awal dan Arus Kas Riil (Metode Langsung SAK ETAP)
        $txReportQuery = Transaksi::whereYear('tanggal', $tahun)->where('status', 'disetujui');
        if ($bulan !== null) {
            $txReportQuery->whereMonth('tanggal', $bulan);
        }
        if ($unitId !== null) {
            $txReportQuery->where('id_unit', $unitId);
        }

        $cashFlowMasuk = (float) (clone $txReportQuery)->where('jenis_transaksi', 'masuk')->sum('nominal');
        $cashFlowKeluar = (float) (clone $txReportQuery)->where('jenis_transaksi', 'keluar')->sum('nominal');

        $saldoAwalKas = $this->accounting->getStartingCashBalance($tahun, $bulan, $unitId);
        $saldoAwalBank = $this->accounting->getStartingBankBalance($tahun, $bulan, $unitId);
        $totalSaldoAwal = $saldoAwalKas + $saldoAwalBank;

        $kenaikanBersih = $cashFlowMasuk - $cashFlowKeluar;
        $totalSaldoAkhir = $totalSaldoAwal + $kenaikanBersih;

        $cashFlow = [
            'saldo_awal_kas' => $saldoAwalKas,
            'saldo_awal_bank' => $saldoAwalBank,
            'saldo_awal' => $totalSaldoAwal,
            'arus_masuk' => $cashFlowMasuk,
            'arus_keluar' => $cashFlowKeluar,
            'bersih' => $kenaikanBersih,
            'saldo_akhir' => $totalSaldoAkhir,
        ];

        return view('reports', compact('tahun', 'bulan', 'unitId', 'selectedUnit', 'units', 'availableYears', 'income', 'balance', 'journal', 'ledger', 'trialBalance', 'report', 'cashFlow'));
    }

    /**
     * Unduh Laporan Keuangan Multi-sheet Excel (Pusat BUMDesa 18 Sheet atau Unit Usaha Spesifik).
     */
    public function downloadExcel(Request $request)
    {
        $availableYears = Transaksi::selectRaw('DISTINCT YEAR(tanggal) as thn')
            ->orderByDesc('thn')
            ->pluck('thn')
            ->toArray();

        $defaultYear = !empty($availableYears) ? $availableYears[0] : 2025;
        $tahun = (int) $request->query('tahun', $defaultYear);
        $bulanQuery = $request->query('bulan');
        $bulan = ($bulanQuery === null || $bulanQuery === 'all' || $bulanQuery === '0' || $bulanQuery === '') ? 0 : (int) $bulanQuery;

        $unitIdQuery = $request->query('id_unit');
        $unitId = ($unitIdQuery !== null && $unitIdQuery !== 'all' && $unitIdQuery !== '' && $unitIdQuery !== '0')
            ? (int) $unitIdQuery
            : null;

        $unit = $unitId ? UnitUsaha::find($unitId) : null;

        // Jika unit usaha dipilih dan bukan Pusat BUMDesa, unduh format pembukuan multi-sheet unit usaha
        if ($unit && $unit->kode_unit !== 'PUSAT') {
            $filePath = $this->unitReport->exportUnitToFile($unit, $tahun, $bulan);
            $cleanCode = strtolower(str_replace(' ', '_', $unit->kode_unit));
            $fileName = ($bulan > 0)
                ? sprintf('Laporan_Unit_%s_%04d_%02d.xlsx', strtoupper($cleanCode), $tahun, $bulan)
                : sprintf('Laporan_Unit_%s_%04d_Tahunan.xlsx', strtoupper($cleanCode), $tahun);

            Alert::success(__('Laporan Siap Diunduh'), __('Berkas Excel format resmi pembukuan unit usaha berhasil disiapkan.'));

            return response()->download($filePath, $fileName);
        }

        // Default: Pusat BUMDesa (18 Sheet Resmi Standar Pemerintah Kecamatan Bengkalis)
        $filePath = $this->konverter->exportToFile($tahun, $bulan);
        $fileName = ($bulan > 0)
            ? sprintf('Laporan_BUMDes_Kuala_Alam_%04d_%02d.xlsx', $tahun, $bulan)
            : sprintf('Laporan_BUMDes_Kuala_Alam_%04d_Tahunan.xlsx', $tahun);

        Alert::success(__('Laporan Siap Diunduh'), __('Berkas Excel format resmi pemerintah berhasil disiapkan.'));

        return response()->download($filePath, $fileName);
    }

    /**
     * Ajukan Laporan Keuangan ke Direktur BUMDesa untuk Otorisasi.
     */
    public function submitReport(Request $request, int $id, ApprovalService $approvalService)
    {
        try {
            $report = $approvalService->submitReportForReview($id);
            Alert::success('Laporan Diajukan', 'Laporan keuangan periode ' . $report->periode_bulan . '/' . $report->periode_tahun . ' telah diajukan ke Direktur.');
            return redirect()->back()->with('success', 'Laporan berhasil diajukan untuk ditinjau Direktur.');
        } catch (\Throwable $e) {
            Alert::error('Gagal Mengajukan', $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Pengesahan & Penguncian Digital SHA-256 Laporan Keuangan oleh Direktur BUMDesa.
     */
    public function approveReport(Request $request, int $id, ApprovalService $approvalService)
    {
        try {
            $user = auth()->user();
            $report = $approvalService->approveReport($id, $user->id, $request->input('catatan', 'Disahkan oleh Direktur BUMDesa Kuala Alam.'));
            Alert::success('Laporan Disahkan Digital', 'Laporan keuangan telah dikunci permanen dengan tanda tangan digital SHA-256.');
            return redirect()->back()->with('success', 'Laporan berhasil disahkan secara digital!');
        } catch (\Throwable $e) {
            Alert::error('Gagal Mengesahkan', $e->getMessage());
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Verifikasi Keaslian Hash Digital SHA-256 Laporan Keuangan.
     */
    public function verifyReport(Request $request, int $id, ApprovalService $approvalService)
    {
        $result = $approvalService->verifyReportSignature($id);
        if ($result['is_valid']) {
            Alert::success('Integritas Valid', $result['message']);
        } else {
            Alert::warning('Verifikasi Digital', $result['message']);
        }
        return redirect()->back();
    }
}

