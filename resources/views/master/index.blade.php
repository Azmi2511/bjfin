@extends('layouts.app')

@section('title', __('Kelola Data Master - BJFin BUMDesa Kuala Alam'))

@section('header_title', __('Kelola Data Master BUMDesa'))

@section('content')
<div class="space-y-6" x-data="{ activeTab: '{{ $tab }}' }">

    <!-- Hero Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#C62828] to-[#8B1515] p-5 sm:p-6 text-white shadow-md">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 p-1 bg-white rounded-full border-2 border-amber-400 shadow-sm flex items-center justify-center shrink-0 text-[#C62828]">
                    <i data-lucide="database" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold tracking-tight">{{ __('Manajemen Data Master Terpadu') }}</h2>
                    <p class="text-xs text-red-100 font-medium">
                        {{ __('Kelola Bagan Akun (COA SAK ETAP), Unit Usaha, Pengguna (RBAC), dan Master Entri Unit untuk aplikasi mobile.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
        <button @click="activeTab = 'coa'"
                :class="activeTab === 'coa' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828]' : 'bg-white text-slate-600 border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition shrink-0 flex items-center gap-1.5">
            <i data-lucide="book-marked" class="w-4 h-4"></i>
            <span>{{ __('Bagan Akun (COA)') }} ({{ $accounts->count() }})</span>
        </button>
        <button @click="activeTab = 'units'"
                :class="activeTab === 'units' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828]' : 'bg-white text-slate-600 border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition shrink-0 flex items-center gap-1.5">
            <i data-lucide="building-2" class="w-4 h-4"></i>
            <span>{{ __('Unit Usaha') }} ({{ $units->count() }})</span>
        </button>
        <button @click="activeTab = 'users'"
                :class="activeTab === 'users' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828]' : 'bg-white text-slate-600 border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition shrink-0 flex items-center gap-1.5">
            <i data-lucide="users" class="w-4 h-4"></i>
            <span>{{ __('Pengguna (RBAC)') }} ({{ $users->count() }})</span>
        </button>
        <button @click="activeTab = 'entries'"
                :class="activeTab === 'entries' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828]' : 'bg-white text-slate-600 border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition shrink-0 flex items-center gap-1.5">
            <i data-lucide="list-plus" class="w-4 h-4"></i>
            <span>{{ __('Master Entri Unit') }} ({{ $masterEntries->count() }})</span>
        </button>
    </div>

    <!-- TAB 1: COA -->
    <div x-show="activeTab === 'coa'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-[#E5E0D8] p-5 space-y-4 h-fit">
            <h3 class="text-sm font-bold text-slate-900">{{ __('Tambah Akun COA Baru') }}</h3>
            <form method="POST" action="{{ route('master.coa.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Kode Akun *') }}</label>
                    <input type="text" name="kode_akun" required placeholder="Contoh: 41-WF / 519"
                           class="w-full border border-[#E5E0D8] rounded-xl p-2.5 focus:ring-[#C62828] focus:border-[#C62828]">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Nama Akun *') }}</label>
                    <input type="text" name="nama_akun" required placeholder="Nama akun sesuai SAK ETAP"
                           class="w-full border border-[#E5E0D8] rounded-xl p-2.5 focus:ring-[#C62828] focus:border-[#C62828]">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Kategori Akun *') }}</label>
                    <select name="kategori" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        <option value="Aset">Aset</option>
                        <option value="Kewajiban">Kewajiban</option>
                        <option value="Ekuitas">Ekuitas</option>
                        <option value="Pendapatan">Pendapatan</option>
                        <option value="Beban">Beban</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Saldo Normal *') }}</label>
                    <select name="tipe_saldo_normal" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        <option value="Debit">Debit</option>
                        <option value="Kredit">Kredit</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Unit Usaha (Opsional)') }}</label>
                    <select name="id_unit" class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        <option value="">{{ __('Umum / Konsolidasi Pusat') }}</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id_unit }}">{{ $u->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-bold rounded-xl transition">
                    {{ __('Simpan Akun COA') }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E5E0D8] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FAF8F5] text-slate-600 font-semibold border-b border-[#E5E0D8]">
                        <tr>
                            <th class="py-3 px-4">{{ __('Kode') }}</th>
                            <th class="py-3 px-4">{{ __('Nama Akun') }}</th>
                            <th class="py-3 px-4">{{ __('Kategori') }}</th>
                            <th class="py-3 px-4">{{ __('Normal') }}</th>
                            <th class="py-3 px-4">{{ __('Unit') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($accounts as $a)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-4 font-mono font-bold text-[#C62828]">{{ $a->kode_akun }}</td>
                                <td class="py-2.5 px-4 font-medium text-slate-800">{{ $a->nama_akun }}</td>
                                <td class="py-2.5 px-4 text-slate-600">{{ $a->kategori }}</td>
                                <td class="py-2.5 px-4 font-mono">{{ $a->tipe_saldo_normal }}</td>
                                <td class="py-2.5 px-4 text-slate-500">{{ $a->unit?->kode_unit ?? 'UMUM' }}</td>
                                <td class="py-2.5 px-4 text-center">
                                    <form method="POST" action="{{ route('master.coa.destroy', $a->kode_akun) }}" onsubmit="return confirm('Hapus akun ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline font-semibold">{{ __('Hapus') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: UNIT USAHA -->
    <div x-show="activeTab === 'units'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-[#E5E0D8] p-5 space-y-4 h-fit">
            <h3 class="text-sm font-bold text-slate-900">{{ __('Tambah Unit Usaha') }}</h3>
            <form method="POST" action="{{ route('master.units.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Kode Unit *') }}</label>
                    <input type="text" name="kode_unit" required placeholder="Contoh: TENDA"
                           class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Nama Unit Usaha *') }}</label>
                    <input type="text" name="nama_unit" required placeholder="Contoh: Unit Penyewaan Tenda"
                           class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Jenis Unit *') }}</label>
                    <select name="jenis_unit" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        <option value="simpan_pinjam">Simpan Pinjam</option>
                        <option value="jasa_wifi">Jasa / Layanan</option>
                        <option value="perkebunan">Perkebunan / Pertanian</option>
                        <option value="pusat">Kantor Pusat</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Keterangan') }}</label>
                    <input type="text" name="keterangan" class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-bold rounded-xl transition">
                    {{ __('Simpan Unit Usaha') }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E5E0D8] overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#FAF8F5] text-slate-600 font-semibold border-b border-[#E5E0D8]">
                    <tr>
                        <th class="py-3 px-4">{{ __('Kode') }}</th>
                        <th class="py-3 px-4">{{ __('Nama Unit') }}</th>
                        <th class="py-3 px-4">{{ __('Jenis') }}</th>
                        <th class="py-3 px-4">{{ __('Keterangan') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($units as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-mono font-bold text-[#C62828]">{{ $u->kode_unit }}</td>
                            <td class="py-2.5 px-4 font-semibold text-slate-800">{{ $u->nama_unit }}</td>
                            <td class="py-2.5 px-4 text-slate-600">{{ $u->jenis_unit }}</td>
                            <td class="py-2.5 px-4 text-slate-500">{{ $u->keterangan ?? '-' }}</td>
                            <td class="py-2.5 px-4 text-center">
                                <form method="POST" action="{{ route('master.units.destroy', $u->id_unit) }}" onsubmit="return confirm('Hapus unit ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline font-semibold">{{ __('Hapus') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3: PENGGUNA (RBAC) -->
    <div x-show="activeTab === 'users'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-[#E5E0D8] p-5 space-y-4 h-fit">
            <h3 class="text-sm font-bold text-slate-900">{{ __('Tambah Pengguna (RBAC)') }}</h3>
            <form method="POST" action="{{ route('master.users.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Nama Lengkap *') }}</label>
                    <input type="text" name="nama" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Email *') }}</label>
                    <input type="email" name="email" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Password *') }}</label>
                    <input type="password" name="password" required minlength="6" class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Peran (Role) *') }}</label>
                    <select name="role" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        <option value="bendahara_unit">Bendahara Unit Usaha</option>
                        <option value="bendahara_umum">Bendahara Umum</option>
                        <option value="direktur">Direktur BUMDesa</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Unit Usaha') }}</label>
                    <select name="id_unit" class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        @foreach($units as $u)
                            <option value="{{ $u->id_unit }}">{{ $u->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-bold rounded-xl transition">
                    {{ __('Simpan Pengguna') }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E5E0D8] overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#FAF8F5] text-slate-600 font-semibold border-b border-[#E5E0D8]">
                    <tr>
                        <th class="py-3 px-4">{{ __('Nama') }}</th>
                        <th class="py-3 px-4">{{ __('Email') }}</th>
                        <th class="py-3 px-4">{{ __('Peran') }}</th>
                        <th class="py-3 px-4">{{ __('Unit') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $usr)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-4 font-semibold text-slate-800">{{ $usr->nama }}</td>
                            <td class="py-2.5 px-4 font-mono text-slate-600">{{ $usr->email }}</td>
                            <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">{{ $usr->jabatan }}</span></td>
                            <td class="py-2.5 px-4 text-slate-500">{{ $usr->unit?->nama_unit ?? 'Kantor Pusat' }}</td>
                            <td class="py-2.5 px-4 text-center">
                                @if($usr->id !== auth()->id())
                                    <form method="POST" action="{{ route('master.users.destroy', $usr->id) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline font-semibold">{{ __('Hapus') }}</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">{{ __('Aktif') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 4: MASTER ENTRI UNIT -->
    <div x-show="activeTab === 'entries'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-[#E5E0D8] p-5 space-y-4 h-fit">
            <h3 class="text-sm font-bold text-slate-900">{{ __('Tambah Entri Master Unit') }}</h3>
            <form method="POST" action="{{ route('master.entries.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Unit Usaha *') }}</label>
                    <select name="id_unit" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        @foreach($units->where('kode_unit', '!=', 'PUSAT') as $u)
                            <option value="{{ $u->id_unit }}">{{ $u->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Jenis Entri *') }}</label>
                    <select name="jenis_entri" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                        <option value="pelanggan_wifi">Pelanggan WiFi</option>
                        <option value="peminjam_usp">Peminjam / Anggota USP</option>
                        <option value="komoditas_kebun">Komoditas Kebun Nanas</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Nama Pelanggan / Anggota / Komoditas *') }}</label>
                    <input type="text" name="nama" required class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Kode Ref') }}</label>
                        <input type="text" name="kode_referensi" placeholder="WF-01 / SPPK" class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Sub / Dusun / Usaha') }}</label>
                        <input type="text" name="kategori_sub" class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Nominal Standar (Rp) *') }}</label>
                        <input type="number" name="nominal_standar" required min="0" value="150000" class="w-full border border-[#E5E0D8] rounded-xl p-2.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Paket WiFi (Opsional)') }}</label>
                        <select name="paket" class="w-full border border-[#E5E0D8] rounded-xl p-2.5 bg-white">
                            <option value="">-</option>
                            <option value="1 MBps">1 MBps</option>
                            <option value="2 MBps">2 MBps</option>
                            <option value="3 MBps">3 MBps</option>
                            <option value="5 MBps">5 MBps</option>
                            <option value="25 MBps">25 MBps</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-bold rounded-xl transition">
                    {{ __('Simpan Entri Master') }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E5E0D8] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FAF8F5] text-slate-600 font-semibold border-b border-[#E5E0D8]">
                        <tr>
                            <th class="py-3 px-4">{{ __('Unit') }}</th>
                            <th class="py-3 px-4">{{ __('Jenis') }}</th>
                            <th class="py-3 px-4">{{ __('Nama') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Nominal Standar') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($masterEntries as $me)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-4 font-mono font-bold">{{ $me->unit?->kode_unit ?? '-' }}</td>
                                <td class="py-2.5 px-4 text-slate-600">{{ $me->jenis_entri }}</td>
                                <td class="py-2.5 px-4 font-semibold text-slate-800">{{ $me->nama }}</td>
                                <td class="py-2.5 px-4 text-right font-mono">Rp {{ number_format($me->nominal_standar, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-4 text-center">
                                    <form method="POST" action="{{ route('master.entries.destroy', $me->id_master) }}" onsubmit="return confirm('Hapus entri ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline font-semibold">{{ __('Hapus') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
