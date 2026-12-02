<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Models\LaporanKeuangan;
use Illuminate\Http\Request;
use Carbon\Carbon;

class NotificationController extends Controller
{
    /**
     * Get list of real notifications based on authenticated user's role and unit.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = [];
 
        if ($user->role === 'bendahara_unit') {
            // Notifications for Unit Treasurer:
            // 1. Transactions submitted by or in their unit
            $transactions = Transaksi::with(['unit', 'coa', 'user'])
                ->where('id_unit', $user->id_unit)
                ->orderBy('updated_at', 'desc')
                ->limit(30)
                ->get();

            foreach ($transactions as $t) {
                $status = $t->status;
                $formattedNominal = 'Rp ' . number_format((float) $t->nominal, 0, ',', '.');
                $isMasuk = $t->jenis_transaksi === 'masuk';
                $jenisText = $isMasuk ? 'Penerimaan Kas' : 'Pengeluaran Kas';

                $title = '';
                $body = '';
                $type = 'info';

                if ($status === 'disetujui') {
                    $title = "Transaksi {$jenisText} Disetujui";
                    $body = "Pencatatan '{$t->keterangan}' senilai {$formattedNominal} telah divalidasi dan dibukukan oleh Bendahara Umum.";
                    $type = 'approved';
                } elseif ($status === 'ditolak') {
                    $title = "Transaksi {$jenisText} Ditolak";
                    $catatan = $t->catatan_validasi ?: 'Perlu perbaikan bukti atau akun transaksi.';
                    $body = "Pencatatan '{$t->keterangan}' senilai {$formattedNominal} ditolak. Catatan: {$catatan}";
                    $type = 'rejected';
                } else {
                    $title = "Pencatatan Baru Menunggu Validasi";
                    $body = "Pencatatan '{$t->keterangan}' senilai {$formattedNominal} berada dalam antrean verifikasi Bendahara Umum.";
                    $type = 'pending';
                }

                $timeAgo = $this->formatTimeAgo($t->updated_at ?? $t->created_at);

                $notifications[] = [
                    'id' => 'tx_' . $t->id_transaksi . '_' . $status,
                    'title' => $title,
                    'body' => $body,
                    'type' => $type,
                    'created_at' => ($t->updated_at ?? $t->created_at)?->toIso8601String(),
                    'time' => $timeAgo,
                    'transaction_id' => $t->id_transaksi,
                    'entry' => [
                        'id_transaksi' => $t->id_transaksi,
                        'tanggal' => $t->tanggal ? (is_string($t->tanggal) ? $t->tanggal : $t->tanggal->format('Y-m-d')) : '',
                        'keterangan' => $t->keterangan,
                        'kode_akun' => $t->kode_akun,
                        'nama_akun' => $t->coa?->nama_akun ?? '',
                        'masuk' => $isMasuk ? (float) $t->nominal : 0.0,
                        'keluar' => !$isMasuk ? (float) $t->nominal : 0.0,
                        'saldo' => (float) $t->nominal,
                        'status' => $t->status,
                        'catatan_validasi' => $t->catatan_validasi,
                        'bukti_transaksi' => $t->bukti_transaksi,
                    ],
                ];
            }

            // System reminder for monthly closing if there are pending items
            $pendingCount = Transaksi::where('id_unit', $user->id_unit)->where('status', 'menunggu')->count();
            if ($pendingCount > 0) {
                $currentMonthName = Carbon::now()->locale('id')->translatedFormat('F Y');
                $notifications[] = [
                    'id' => 'system_pending_reminder_' . date('Y_m'),
                    'title' => 'Pengingat Antrean Validasi',
                    'body' => "Terdapat {$pendingCount} pencatatan transaksi kas unit Anda yang sedang menunggu verifikasi Bendahara Umum untuk periode {$currentMonthName}.",
                    'type' => 'info',
                    'created_at' => Carbon::now()->startOfDay()->toIso8601String(),
                    'time' => 'Hari ini',
                    'transaction_id' => null,
                    'entry' => null,
                ];
            }
        } elseif ($user->role === 'bendahara_umum') {
            // Notifications for General Treasurer:
            // 1. Pending transactions from all units waiting for review
            $pendingList = Transaksi::with(['unit', 'coa', 'user'])
                ->where('status', 'menunggu')
                ->orderBy('created_at', 'desc')
                ->limit(20)
                ->get();

            foreach ($pendingList as $t) {
                $unitName = $t->unit?->nama_unit ?? 'Unit Usaha';
                $formattedNominal = 'Rp ' . number_format((float) $t->nominal, 0, ',', '.');
                $isMasuk = $t->jenis_transaksi === 'masuk';

                $notifications[] = [
                    'id' => 'tx_pending_' . $t->id_transaksi,
                    'title' => "Verifikasi Transaksi {$unitName}",
                    'body' => "Pencatatan kas baru '{$t->keterangan}' senilai {$formattedNominal} memerlukan validasi Anda.",
                    'type' => 'pending',
                    'created_at' => $t->created_at?->toIso8601String(),
                    'time' => $this->formatTimeAgo($t->created_at),
                    'transaction_id' => $t->id_transaksi,
                    'entry' => [
                        'id_transaksi' => $t->id_transaksi,
                        'tanggal' => $t->tanggal ? (is_string($t->tanggal) ? $t->tanggal : $t->tanggal->format('Y-m-d')) : '',
                        'keterangan' => $t->keterangan,
                        'kode_akun' => $t->kode_akun,
                        'nama_akun' => $t->coa?->nama_akun ?? '',
                        'masuk' => $isMasuk ? (float) $t->nominal : 0.0,
                        'keluar' => !$isMasuk ? (float) $t->nominal : 0.0,
                        'saldo' => (float) $t->nominal,
                        'status' => $t->status,
                        'catatan_validasi' => $t->catatan_validasi,
                        'bukti_transaksi' => $t->bukti_transaksi,
                    ],
                ];
            }

            // Recently validated / processed transactions
            $recentProcessed = Transaksi::with(['unit', 'coa'])
                ->whereIn('status', ['disetujui', 'ditolak'])
                ->orderBy('updated_at', 'desc')
                ->limit(15)
                ->get();

            foreach ($recentProcessed as $t) {
                $unitName = $t->unit?->nama_unit ?? 'Unit Usaha';
                $formattedNominal = 'Rp ' . number_format((float) $t->nominal, 0, ',', '.');
                $isApproved = $t->status === 'disetujui';

                $notifications[] = [
                    'id' => 'tx_processed_' . $t->id_transaksi,
                    'title' => $isApproved ? "Transaksi {$unitName} Telah Divalidasi" : "Transaksi {$unitName} Telah Ditolak",
                    'body' => "'{$t->keterangan}' ({$formattedNominal}) - Status: " . ucfirst($t->status),
                    'type' => $isApproved ? 'approved' : 'rejected',
                    'created_at' => $t->updated_at?->toIso8601String(),
                    'time' => $this->formatTimeAgo($t->updated_at),
                    'transaction_id' => $t->id_transaksi,
                    'entry' => [
                        'id_transaksi' => $t->id_transaksi,
                        'tanggal' => $t->tanggal ? (is_string($t->tanggal) ? $t->tanggal : $t->tanggal->format('Y-m-d')) : '',
                        'keterangan' => $t->keterangan,
                        'kode_akun' => $t->kode_akun,
                        'nama_akun' => $t->coa?->nama_akun ?? '',
                        'masuk' => $t->jenis_transaksi === 'masuk' ? (float) $t->nominal : 0.0,
                        'keluar' => $t->jenis_transaksi === 'keluar' ? (float) $t->nominal : 0.0,
                        'saldo' => (float) $t->nominal,
                        'status' => $t->status,
                        'catatan_validasi' => $t->catatan_validasi,
                        'bukti_transaksi' => $t->bukti_transaksi,
                    ],
                ];
            }
        } else {
            // Director / other roles
            $reports = LaporanKeuangan::orderBy('updated_at', 'desc')->limit(10)->get();
            foreach ($reports as $rep) {
                $status = $rep->status_approval;
                $notifications[] = [
                    'id' => 'rep_' . $rep->id_laporan . '_' . $status,
                    'title' => "Laporan Keuangan {$rep->periode_bulan}/{$rep->periode_tahun}",
                    'body' => "Status dokumen laporan SAK ETAP saat ini: " . ucfirst($status),
                    'type' => $status === 'disahkan' ? 'approved' : 'pending',
                    'created_at' => $rep->updated_at?->toIso8601String(),
                    'time' => $this->formatTimeAgo($rep->updated_at),
                    'transaction_id' => null,
                    'entry' => null,
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => $notifications,
            'total' => count($notifications),
        ]);
    }

    private function formatTimeAgo($datetime): string
    {
        if (!$datetime) {
            return 'Baru saja';
        }

        $carbon = $datetime instanceof Carbon ? $datetime : Carbon::parse($datetime);
        $diffMinutes = (int) $carbon->diffInMinutes(Carbon::now());

        if ($diffMinutes < 1) {
            return 'Baru saja';
        } elseif ($diffMinutes < 60) {
            return "{$diffMinutes} menit yang lalu";
        }

        $diffHours = (int) $carbon->diffInHours(Carbon::now());
        if ($diffHours < 24) {
            return "{$diffHours} jam yang lalu";
        }

        $diffDays = (int) $carbon->diffInDays(Carbon::now());
        if ($diffDays === 1) {
            return 'Kemarin';
        } elseif ($diffDays < 7) {
            return "{$diffDays} hari yang lalu";
        }

        return $carbon->locale('id')->translatedFormat('d M Y');
    }
}
