<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\MasterEntriUnit;
use App\Models\UnitUsaha;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use RealRashid\SweetAlert\Facades\Alert;

class MasterDataController extends Controller
{
    /**
     * Halaman terpadu Kelola Data Master BUMDes (COA, Unit Usaha, Pengguna, & Entri Unit).
     */
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'coa');
        $units = UnitUsaha::orderBy('id_unit')->get();
        $accounts = ChartOfAccount::with('unit')->orderBy('kode_akun')->get();
        $users = User::with('unit')->orderBy('id')->get();
        $masterEntries = MasterEntriUnit::with('unit')->orderByDesc('id_master')->get();

        return view('master.index', compact('tab', 'units', 'accounts', 'users', 'masterEntries'));
    }

    // ---- 1. CHART OF ACCOUNTS (COA SAK ETAP) ----

    public function storeCoa(Request $request)
    {
        $data = $request->validate([
            'kode_akun' => 'required|string|max:20|unique:chart_of_accounts,kode_akun',
            'nama_akun' => 'required|string|max:150',
            'kategori' => ['required', Rule::in(['Aset', 'Aset Lancar', 'Aset Tetap', 'Kewajiban', 'Ekuitas', 'Pendapatan', 'Beban'])],
            'tipe_saldo_normal' => ['required', Rule::in(['Debit', 'Kredit'])],
            'id_unit' => 'nullable|exists:units,id_unit',
        ]);

        ChartOfAccount::create($data);
        Alert::success('Akun Ditambahkan', 'Kode akun ' . $data['kode_akun'] . ' berhasil ditambahkan ke Bagan Akun.');

        return redirect()->route('master.index', ['tab' => 'coa']);
    }

    public function destroyCoa(string $kode)
    {
        $coa = ChartOfAccount::findOrFail($kode);
        if ($coa->transactions()->exists() || $coa->journalDetails()->exists()) {
            Alert::error('Tidak Dapat Dihapus', 'Akun ini sudah digunakan dalam transaksi atau jurnal.');
            return redirect()->route('master.index', ['tab' => 'coa']);
        }

        $coa->delete();
        Alert::info('Akun Dihapus', 'Kode akun ' . $kode . ' berhasil dihapus.');
        return redirect()->route('master.index', ['tab' => 'coa']);
    }

    // ---- 2. UNIT USAHA ----

    public function storeUnit(Request $request)
    {
        $data = $request->validate([
            'kode_unit' => 'required|string|max:20|unique:units,kode_unit',
            'nama_unit' => 'required|string|max:120',
            'jenis_unit' => 'required|string|max:60',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $data['kode_unit'] = strtoupper(trim($data['kode_unit']));
        UnitUsaha::create($data);
        Alert::success('Unit Ditambahkan', 'Unit usaha ' . $data['nama_unit'] . ' berhasil ditambahkan.');

        return redirect()->route('master.index', ['tab' => 'units']);
    }

    public function destroyUnit(int $id)
    {
        $unit = UnitUsaha::findOrFail($id);
        if ($unit->transactions()->exists() || $unit->users()->exists()) {
            Alert::error('Tidak Dapat Dihapus', 'Unit usaha masih memiliki pengguna atau transaksi.');
            return redirect()->route('master.index', ['tab' => 'units']);
        }

        $unit->delete();
        Alert::info('Unit Dihapus', 'Unit usaha berhasil dihapus.');
        return redirect()->route('master.index', ['tab' => 'units']);
    }

    // ---- 3. AKUN PENGGUNA (RBAC) ----

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(['bendahara_unit', 'bendahara_umum', 'direktur'])],
            'id_unit' => 'nullable|exists:units,id_unit',
        ]);

        User::create([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'id_unit' => $data['role'] === 'bendahara_unit' ? $data['id_unit'] : ($data['id_unit'] ?? 1),
        ]);

        Alert::success('Pengguna Ditambahkan', 'Akun ' . $data['nama'] . ' berhasil dibuat.');
        return redirect()->route('master.index', ['tab' => 'users']);
    }

    public function destroyUser(int $id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            Alert::error('Tidak Diizinkan', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            return redirect()->route('master.index', ['tab' => 'users']);
        }
        if ($user->transactions()->exists()) {
            Alert::error('Tidak Dapat Dihapus', 'Pengguna ini memiliki riwayat transaksi.');
            return redirect()->route('master.index', ['tab' => 'users']);
        }

        $user->delete();
        Alert::info('Pengguna Dihapus', 'Akun pengguna berhasil dihapus.');
        return redirect()->route('master.index', ['tab' => 'users']);
    }

    // ---- 4. MASTER ENTRI UNIT (PELANGGAN WIFI, PEMINJAM USP, KOMODITAS KEBUN) ----

    public function storeEntry(Request $request)
    {
        $data = $request->validate([
            'id_unit' => 'required|exists:units,id_unit',
            'jenis_entri' => 'required|string|max:50',
            'kode_referensi' => 'nullable|string|max:50',
            'nama' => 'required|string|max:150',
            'kategori_sub' => 'nullable|string|max:100',
            'nominal_standar' => 'required|numeric|min:0',
            'nominal_tambahan' => 'nullable|numeric|min:0',
            'paket' => 'nullable|string|max:50',
            'no_hp' => 'nullable|string|max:30',
        ]);

        $meta = array_filter([
            'paket' => $data['paket'] ?? null,
            'no_hp' => $data['no_hp'] ?? null,
        ]);

        MasterEntriUnit::create([
            'id_unit' => $data['id_unit'],
            'jenis_entri' => $data['jenis_entri'],
            'kode_referensi' => $data['kode_referensi'] ?? null,
            'nama' => $data['nama'],
            'kategori_sub' => $data['kategori_sub'] ?? null,
            'nominal_standar' => $data['nominal_standar'],
            'nominal_tambahan' => $data['nominal_tambahan'] ?? 0,
            'metadata' => !empty($meta) ? $meta : null,
            'is_active' => true,
        ]);

        Alert::success('Entri Master Ditambahkan', $data['nama'] . ' berhasil ditambahkan dan langsung tersedia di aplikasi mobile.');
        return redirect()->route('master.index', ['tab' => 'entries']);
    }

    public function destroyEntry(int $id)
    {
        MasterEntriUnit::findOrFail($id)->delete();
        Alert::info('Entri Dihapus', 'Entri master unit berhasil dihapus.');
        return redirect()->route('master.index', ['tab' => 'entries']);
    }
}
