<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Transaksi;
use App\Models\UnitUsaha;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    public function units()
    {
        $units = UnitUsaha::all();
        return response()->json([
            'status' => 'success',
            'data' => $units,
        ]);
    }

    public function accounts(Request $request)
    {
        $query = ChartOfAccount::query();

        if ($request->has('kategori')) {
            $query->where('kategori', 'like', '%' . $request->kategori . '%');
        }

        $user = $request->user();
        $unitId = $request->query('id_unit') ?? ($user && $user->role === 'bendahara_unit' ? $user->id_unit : null);

        if ($unitId) {
            $query->where(function ($q) use ($unitId) {
                $q->where('id_unit', $unitId)
                  ->orWhereNull('id_unit');
            });
        }

        $accounts = $query->orderBy('kode_akun', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $accounts,
        ]);
    }

    /**
     * Menyediakan data master resmi dari database untuk form input pencatatan kas.
     */
    public function formData(Request $request)
    {
        $user = $request->user();
        $unitId = $request->query('id_unit');

        if (!$unitId && $user && $user->role === 'bendahara_unit') {
            $unitId = $user->id_unit;
        }

        $unit = null;
        if ($unitId) {
            $unit = UnitUsaha::find($unitId);
        } elseif ($request->has('kode_unit')) {
            $unit = UnitUsaha::where('kode_unit', strtoupper($request->kode_unit))->first();
        }

        if (!$unit) {
            $unit = UnitUsaha::where('kode_unit', '!=', 'PUSAT')->first() ?? UnitUsaha::first();
        }

        // 1. Akun COA dari database
        $accounts = ChartOfAccount::where(function ($q) use ($unit) {
            $q->where('id_unit', $unit->id_unit)
              ->orWhereNull('id_unit');
        })->orderBy('kode_akun', 'asc')->get();

        // Pisahkan kategori kas masuk (Pendapatan & Kewajiban/Titipan) dan kas keluar (Beban & Aset/Pengeluaran)
        $incomeAccounts = $accounts->filter(function ($a) {
            $kat = strtolower($a->kategori ?? '');
            return str_contains($kat, 'pendapatan') || str_contains($kat, 'kewajiban') || str_contains($kat, 'ekuitas');
        })->values();

        $expenseAccounts = $accounts->filter(function ($a) {
            $kat = strtolower($a->kategori ?? '');
            return str_contains($kat, 'beban') || str_contains($kat, 'aset') || str_contains($kat, 'biaya');
        })->values();

        // 2. Data Pelanggan / Pemanfaat / Komoditas dari tabel master_entri_units di DB
        $savedMasters = \App\Models\MasterEntriUnit::where('id_unit', $unit->id_unit)
            ->where('is_active', true)
            ->orderBy('id_master', 'asc')
            ->get();

        $masterEntries = [];
        $seen = [];

        foreach ($savedMasters as $sm) {
            $seen[$sm->nama] = true;
            $meta = $sm->metadata ?? [];

            if ($unit->kode_unit === 'WIFI') {
                $masterEntries[] = [
                    'id' => $sm->id_master,
                    'kode' => $sm->kode_referensi ?? 'WF-' . str_pad($sm->id_master, 2, '0', STR_PAD_LEFT),
                    'nama' => $sm->nama,
                    'dusun' => $sm->kategori_sub ?? 'Kuala Alam',
                    'paket' => $meta['paket'] ?? '3 MBps',
                    'nominal' => (float) $sm->nominal_standar,
                    'biaya_jasa' => (float) ($meta['biaya_jasa'] ?? ($sm->nominal_standar - 7000)),
                    'safety_peralatan' => (float) ($sm->nominal_tambahan ?: 7000),
                    'no_hp' => $meta['no_hp'] ?? '-',
                    'status' => 'Aktif',
                ];
            } elseif ($unit->kode_unit === 'USP') {
                $masterEntries[] = [
                    'id' => $sm->id_master,
                    'kode' => $sm->kode_referensi ?? 'SPPK-' . str_pad($sm->id_master, 3, '0', STR_PAD_LEFT),
                    'nama' => $sm->nama,
                    'usaha' => $sm->kategori_sub ?? 'Usaha Warga',
                    'pokok' => (float) $sm->nominal_standar,
                    'bunga' => (float) $sm->nominal_tambahan,
                    'total' => (float) ($sm->nominal_standar + $sm->nominal_tambahan),
                    'no_hp' => $meta['no_hp'] ?? '-',
                    'status' => 'Aktif',
                ];
            } elseif ($unit->kode_unit === 'KEBUN') {
                $masterEntries[] = [
                    'id' => $sm->id_master,
                    'kode' => $sm->kode_referensi ?? 'KBN-' . str_pad($sm->id_master, 2, '0', STR_PAD_LEFT),
                    'nama' => $sm->nama,
                    'kategori' => $sm->kategori_sub ?? 'Hasil Panen',
                    'harga' => (float) $sm->nominal_standar,
                    'satuan' => $meta['satuan'] ?? 'Buah',
                    'status' => 'Aktif',
                ];
            } else {
                $masterEntries[] = [
                    'id' => $sm->id_master,
                    'kode' => $sm->kode_referensi ?? '-',
                    'nama' => $sm->nama,
                    'kategori' => $sm->kategori_sub ?? 'Umum',
                    'nominal' => (float) $sm->nominal_standar,
                    'status' => 'Aktif',
                ];
            }
        }

        // 3. Ekstrak data riil dari riwayat transaksi jika belum ada di master
        $recentTx = Transaksi::where('id_unit', $unit->id_unit)
            ->where('jenis_transaksi', 'masuk')
            ->whereNotNull('data_tambahan')
            ->orderBy('id_transaksi', 'desc')
            ->take(50)
            ->get();

        foreach ($recentTx as $tx) {
            $m = $tx->data_tambahan;
            if (!is_array($m)) continue;

            $nama = trim($m['nama_customer'] ?? ($m['nama_pemanfaat'] ?? ($m['pihak_terkait'] ?? '')));
            if (!empty($nama) && !isset($seen[$nama])) {
                $seen[$nama] = true;
                if ($unit->kode_unit === 'WIFI') {
                    $masterEntries[] = [
                        'id' => $tx->id_transaksi,
                        'kode' => $m['no_customer'] ?? ('WF-' . str_pad(count($seen), 2, '0', STR_PAD_LEFT)),
                        'nama' => $nama,
                        'dusun' => $m['dusun'] ?? 'Kuala Alam',
                        'paket' => $m['paket'] ?? '3 MBps',
                        'nominal' => (float) $tx->nominal,
                        'biaya_jasa' => (float) ($m['biaya_jasa'] ?? ($tx->nominal - 7000)),
                        'safety_peralatan' => (float) ($m['safety_peralatan'] ?? 7000),
                        'no_hp' => $m['no_hp'] ?? '-',
                        'status' => 'Aktif',
                    ];
                } elseif ($unit->kode_unit === 'USP') {
                    $masterEntries[] = [
                        'id' => $tx->id_transaksi,
                        'kode' => $m['no_sppk'] ?? ('SPPK-' . str_pad(count($seen), 3, '0', STR_PAD_LEFT)),
                        'nama' => $nama,
                        'usaha' => $m['jenis_usaha'] ?? 'Usaha Warga',
                        'pokok' => (float) ($m['angsuran_pokok'] ?? 500000),
                        'bunga' => (float) ($m['nominal_bunga'] ?? 10000),
                        'total' => (float) $tx->nominal,
                        'no_hp' => $m['no_hp'] ?? '-',
                        'status' => 'Aktif',
                    ];
                }
            }
        }

        // 4. Katalog Paket WiFi Resmi
        $wifiPackages = [
            ['name' => '1 MBps', 'total' => 100000, 'jasa' => 93000, 'safety' => 7000, 'nlpp' => '67J'],
            ['name' => '2 MBps', 'total' => 150000, 'jasa' => 143000, 'safety' => 7000, 'nlpp' => '67J'],
            ['name' => '3 MBps', 'total' => 200000, 'jasa' => 168000, 'safety' => 7000, 'nlpp' => '105J'],
            ['name' => '5 MBps', 'total' => 250000, 'jasa' => 243000, 'safety' => 7000, 'nlpp' => '120J'],
            ['name' => '25 MBps', 'total' => 1300000, 'jasa' =>  1298000 , 'safety' => 2000, 'nlpp' => '135J'],
        ];

        return response()->json([
            'status' => 'success',
            'data' => [
                'unit' => [
                    'id_unit' => $unit->id_unit,
                    'kode_unit' => $unit->kode_unit,
                    'nama_unit' => $unit->nama_unit,
                    'jenis_unit' => $unit->jenis_unit,
                ],
                'accounts' => $accounts,
                'income_accounts' => $incomeAccounts,
                'expense_accounts' => $expenseAccounts,
                'master_entries' => $masterEntries,
                'wifi_packages' => $wifiPackages,
            ],
        ]);
    }

    public function summaryDashboard(Request $request)
    {
        $user = $request->user();
        $unitId = ($user->role === 'bendahara_unit') ? $user->id_unit : ($request->query('id_unit') ?? $request->query('unit_id'));

        $tahun = (int) ($request->query('tahun', date('Y')));
        $bulan = (int) ($request->query('bulan', date('n')));

        $txQuery = Transaksi::whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan);

        if ($unitId) {
            $txQuery->where('id_unit', $unitId);
        }

        $approvedTxs = (clone $txQuery)->where('status', 'disetujui')->get();
        $totalMasuk = $approvedTxs->where('jenis_transaksi', 'masuk')->sum('nominal');
        $totalKeluar = $approvedTxs->where('jenis_transaksi', 'keluar')->sum('nominal');
        $surplusDefisit = $totalMasuk - $totalKeluar;

        $pendingCount = (clone $txQuery)->where('status', 'menunggu')->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'periode' => ['tahun' => $tahun, 'bulan' => $bulan],
                'id_unit' => $unitId,
                'total_penerimaan' => (float) $totalMasuk,
                'total_pengeluaran' => (float) $totalKeluar,
                'surplus_defisit' => (float) $surplusDefisit,
                'total_transaksi_approved' => $approvedTxs->count(),
                'pending_validasi_count' => $pendingCount,
            ],
        ]);
    }

    /**
     * Menambahkan entri master baru (peminjam USP, komoditas Kebun, pelanggan WiFi).
     */
    public function storeEntry(Request $request)
    {
        $user = $request->user();
        $unitId = $request->input('id_unit');

        if (!$unitId && $user && $user->role === 'bendahara_unit') {
            $unitId = $user->id_unit;
        }

        $request->validate([
            'nama' => 'required|string|max:150',
            'jenis_entri' => 'required|string|max:50',
            'kode_referensi' => 'nullable|string|max:50',
            'kategori_sub' => 'nullable|string|max:100',
            'nominal_standar' => 'nullable|numeric|gte:0',
            'nominal_tambahan' => 'nullable|numeric|gte:0',
        ]);

        $unit = UnitUsaha::findOrFail($unitId ?? 1);

        $metadata = [];
        if ($unit->kode_unit === 'USP') {
            $metadata['jenis_usaha'] = $request->input('jenis_usaha', $request->input('kategori_sub', 'Usaha Warga'));
            $metadata['no_hp'] = $request->input('no_hp', '-');
        } elseif ($unit->kode_unit === 'KEBUN') {
            $metadata['satuan'] = $request->input('satuan', 'Buah');
            $metadata['kategori'] = $request->input('kategori_sub', 'Hasil Panen');
        } elseif ($unit->kode_unit === 'WIFI') {
            $metadata['paket'] = $request->input('paket', '3 MBps');
            $metadata['no_hp'] = $request->input('no_hp', '-');
        }

        $kodeRef = $request->kode_referensi;
        if (empty($kodeRef)) {
            $lastId = \App\Models\MasterEntriUnit::where('id_unit', $unit->id_unit)->max('id_master') ?? 0;
            $nextNum = $lastId + 1;
            if ($unit->kode_unit === 'USP') {
                $kodeRef = 'SPPK-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            } elseif ($unit->kode_unit === 'KEBUN') {
                $kodeRef = 'KBN-' . str_pad($nextNum, 2, '0', STR_PAD_LEFT);
            } else {
                $kodeRef = 'WF-' . str_pad($nextNum, 2, '0', STR_PAD_LEFT);
            }
        }

        $master = \App\Models\MasterEntriUnit::create([
            'id_unit' => $unit->id_unit,
            'jenis_entri' => $request->jenis_entri,
            'kode_referensi' => $kodeRef,
            'nama' => $request->nama,
            'kategori_sub' => $request->kategori_sub ?? ($unit->kode_unit === 'USP' ? 'Usaha Warga' : ($unit->kode_unit === 'KEBUN' ? 'Hasil Panen' : 'Kuala Alam')),
            'nominal_standar' => (float) ($request->nominal_standar ?? 0),
            'nominal_tambahan' => (float) ($request->nominal_tambahan ?? 0),
            'metadata' => $metadata,
            'is_active' => true,
        ]);

        $formattedItem = [
            'id' => $master->id_master,
            'kode' => $master->kode_referensi,
            'nama' => $master->nama,
            'dusun' => $master->kategori_sub,
            'paket' => $metadata['paket'] ?? '3 MBps',
            'nominal' => (float) $master->nominal_standar,
            'biaya_jasa' => (float) ($master->nominal_standar - 7000),
            'safety_peralatan' => (float) ($master->nominal_tambahan ?: 7000),
            'usaha' => $metadata['jenis_usaha'] ?? $master->kategori_sub,
            'pokok' => (float) $master->nominal_standar,
            'bunga' => (float) $master->nominal_tambahan,
            'total' => (float) ($master->nominal_standar + $master->nominal_tambahan),
            'satuan' => $metadata['satuan'] ?? 'Buah',
            'kategori' => $master->kategori_sub,
            'harga' => (float) $master->nominal_standar,
            'status' => 'Aktif',
        ];

        return response()->json([
            'status' => 'success',
            'message' => 'Data baru berhasil ditambahkan ke daftar induk resmi.',
            'data' => $formattedItem,
        ]);
    }
}
