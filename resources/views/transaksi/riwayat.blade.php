@extends('layouts.app')

@section('title', __('Riwayat Transaksi - BJFin BUMDesa'))

@section('header_title', __('Kelola Riwayat Transaksi BUMDesa'))

@section('content')

@php
    $txItems = $transactions->items();
    $txPayload = [];
    foreach ($txItems as $tx) {
        $jDetails = [];
        if ($tx->journal && $tx->journal->details) {
            foreach ($tx->journal->details as $d) {
                $jDetails[] = [
                    'kode_akun' => $d->kode_akun,
                    'nama_akun' => $d->coa?->nama_akun ?? '',
                    'debit' => (float) $d->debit,
                    'kredit' => (float) $d->kredit,
                ];
            }
        }
        $txPayload[$tx->id_transaksi] = [
            'id_transaksi' => $tx->id_transaksi,
            'id_unit' => $tx->id_unit,
            'tanggal' => $tx->tanggal ? \Carbon\Carbon::parse($tx->tanggal)->format('Y-m-d') : '',
            'keterangan' => $tx->keterangan ?? '',
            'nominal' => (float) $tx->nominal,
            'kode_akun' => $tx->kode_akun,
            'jenis_transaksi' => $tx->jenis_transaksi,
            'status' => $tx->status,
            'bukti_transaksi' => $tx->bukti_transaksi ? asset($tx->bukti_transaksi) : null,
            'unit_nama' => $tx->unit?->nama_unit ?? __('Kantor Pusat'),
            'unit_kode' => $tx->unit?->kode_unit ?? 'PUSAT',
            'coa_nama' => $tx->coa?->nama_akun ?? '-',
            'rekening_kas' => $tx->data_tambahan['rekening_kas'] ?? '111',
            'no_bukti' => $tx->data_tambahan['no_bukti'] ?? ('TX-' . $tx->id_transaksi),
            'journal_details' => $jDetails,
        ];
    }
@endphp

<!-- Inline Controller Script for Alpine component -->
<script>
    window.riwayatTxStore = @json($txPayload);
    window.coaMapData = @json($accounts->pluck('nama_akun', 'kode_akun'));

    function riwayatTransaksiApp() {
        return {
            showDetailModal: false,
            showEditModal: false,
            showDeleteModal: false,

            selectedTx: null,
            deleteItem: null,

            editForm: {
                id: null,
                tanggal: '',
                no_bukti: '',
                jenis_transaksi: 'keluar',
                rekening_kas: '111',
                kode_akun: '512',
                nominal: 0,
                keterangan: '',
                status: 'disetujui'
            },

            viewDetailById(id) {
                const tx = window.riwayatTxStore[id];
                if (!tx) return;
                this.selectedTx = tx;
                this.showDetailModal = true;
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            },

            openEditModalById(id) {
                const tx = window.riwayatTxStore[id];
                if (!tx) return;
                this.editForm = {
                    id: tx.id_transaksi,
                    tanggal: tx.tanggal || '',
                    no_bukti: tx.no_bukti || ('TX-' + tx.id_transaksi),
                    jenis_transaksi: tx.jenis_transaksi || 'keluar',
                    rekening_kas: tx.rekening_kas || '111',
                    kode_akun: tx.kode_akun || '512',
                    nominal: Number(tx.nominal) || 0,
                    keterangan: tx.keterangan || '',
                    status: tx.status || 'disetujui'
                };
                this.showEditModal = true;
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            },

            openDeleteModalById(id) {
                const tx = window.riwayatTxStore[id];
                if (!tx) return;
                this.deleteItem = tx;
                this.showDeleteModal = true;
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            },

            formatRupiah(num) {
                return new Intl.NumberFormat('id-ID').format(num || 0);
            },

            getAccountName(code) {
                return window.coaMapData[code] || code || '-';
            }
        };
    }

    if (window.Alpine) {
        window.Alpine.data('riwayatTransaksiApp', riwayatTransaksiApp);
    } else {
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('riwayatTransaksiApp', riwayatTransaksiApp);
        });
    }
</script>

<div class="space-y-6" x-data="riwayatTransaksiApp()">

    <!-- BUMDesa Crimson Hero Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#C62828] to-[#8B1515] p-5 sm:p-6 text-white shadow-md">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 p-1 bg-white rounded-full border-2 border-amber-400 shadow-sm flex items-center justify-center shrink-0 text-[#C62828]">
                    <i data-lucide="history" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold tracking-tight">{{ __('Kelola Riwayat Transaksi BUMDesa') }}</h2>
                    <p class="text-xs text-red-100 font-medium">
                        {{ __('Daftar lengkap seluruh transaksi buku kas umum dan unit usaha untuk pemantauan, perbaikan data, dan sinkronisasi jurnal.') }}
                    </p>
                </div>
            </div>

            <!-- Quick Action Button -->
            <div class="flex items-center gap-2">
                <a href="{{ route('transaksi.umum-input') }}" 
                   class="px-4 py-2.5 rounded-xl bg-white text-[#C62828] hover:bg-red-50 font-bold text-xs shadow-sm flex items-center gap-2 transition cursor-pointer">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>{{ __('Catat Transaksi Baru') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-[#E5E0D8] shadow-xs">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ __('Total Transaksi') }}</span>
                <span class="p-1.5 rounded-lg bg-slate-100 text-slate-700">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="font-mono font-extrabold text-lg text-slate-900">{{ number_format($totalCount, 0, ',', '.') }}</div>
            <span class="text-[10px] text-slate-400">{{ __('Semua unit usaha') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-[#E5E0D8] shadow-xs">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ __('Total Kas Masuk') }}</span>
                <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="font-mono font-extrabold text-lg text-emerald-700">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</div>
            <span class="text-[10px] text-slate-400">{{ __('Penerimaan disetujui') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-[#E5E0D8] shadow-xs">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ __('Total Kas Keluar') }}</span>
                <span class="p-1.5 rounded-lg bg-red-50 text-[#C62828] border border-red-200">
                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="font-mono font-extrabold text-lg text-[#C62828]">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</div>
            <span class="text-[10px] text-slate-400">{{ __('Pengeluaran disetujui') }}</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-[#E5E0D8] shadow-xs">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ __('Arus Kas Bersih') }}</span>
                <span class="p-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200">
                    <i data-lucide="scale" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="font-mono font-extrabold text-lg {{ ($totalMasuk - $totalKeluar) >= 0 ? 'text-blue-700' : 'text-red-700' }}">
                Rp {{ number_format($totalMasuk - $totalKeluar, 0, ',', '.') }}
            </div>
            <span class="text-[10px] text-slate-400">{{ __('Surplus / Defisit') }}</span>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#E5E0D8] shadow-xs space-y-3.5">
        <form method="GET" action="{{ route('transaksi.riwayat') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 text-xs">
            
            <!-- Search Keyword -->
            <div class="lg:col-span-4">
                <label class="block font-bold text-slate-700 mb-1">{{ __('Cari Transaksi') }}</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" 
                           placeholder="{{ __('No bukti, uraian, atau akun...') }}"
                           class="w-full pl-9 pr-3 py-2 bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828] focus:border-[#C62828]">
                </div>
            </div>

            <!-- Unit Usaha -->
            <div class="lg:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">{{ __('Unit Usaha') }}</label>
                <select name="id_unit" class="w-full py-2 px-3 bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                    <option value="">{{ __('Semua Unit') }}</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id_unit }}" {{ request('id_unit') == $u->id_unit ? 'selected' : '' }}>
                            {{ $u->nama_unit }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Aliran Kas -->
            <div class="lg:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">{{ __('Aliran Kas') }}</label>
                <select name="jenis_transaksi" class="w-full py-2 px-3 bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                    <option value="">{{ __('Semua Aliran') }}</option>
                    <option value="masuk" {{ request('jenis_transaksi') === 'masuk' ? 'selected' : '' }}>{{ __('Kas Masuk') }}</option>
                    <option value="keluar" {{ request('jenis_transaksi') === 'keluar' ? 'selected' : '' }}>{{ __('Kas Keluar') }}</option>
                </select>
            </div>

            <!-- Status Validasi -->
            <div class="lg:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">{{ __('Status') }}</label>
                <select name="status" class="w-full py-2 px-3 bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                    <option value="">{{ __('Semua Status') }}</option>
                    <option value="disetujui" {{ request('status') === 'disetujui' ? 'selected' : '' }}>{{ __('Disetujui') }}</option>
                    <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>{{ __('Menunggu') }}</option>
                    <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>{{ __('Ditolak') }}</option>
                </select>
            </div>

            <!-- Tombol Aksi Filter -->
            <div class="lg:col-span-2 flex items-end gap-2">
                <button type="submit" 
                        class="flex-1 py-2 px-3 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 transition cursor-pointer">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Filter') }}</span>
                </button>
                @if(request()->hasAny(['search', 'id_unit', 'jenis_transaksi', 'status', 'tahun', 'bulan']))
                    <a href="{{ route('transaksi.riwayat') }}" 
                       title="{{ __('Reset Filter') }}"
                       class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs flex items-center justify-center transition">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- Main Data Table Card -->
    <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-[#E5E0D8] bg-[#FAF8F5] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">{{ __('Daftar Riwayat Transaksi') }}</h3>
                <p class="text-[11px] text-slate-500">{{ __('Kelola dan sesuaikan data pembukuan kas serta memorial bila diperlukan koreksi.') }}</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-[#FAF8F5] border-b border-[#E5E0D8] text-slate-700 font-bold uppercase tracking-wider text-[11px]">
                        <th class="px-4 py-3.5">{{ __('Tanggal & No Bukti') }}</th>
                        <th class="px-4 py-3.5">{{ __('Unit Usaha') }}</th>
                        <th class="px-4 py-3.5">{{ __('Uraian Transaksi') }}</th>
                        <th class="px-4 py-3.5">{{ __('Kode Akun') }}</th>
                        <th class="px-4 py-3.5 text-right">{{ __('Nominal (Rp)') }}</th>
                        <th class="px-4 py-3.5 text-center">{{ __('Status') }}</th>
                        <th class="px-4 py-3.5 text-center">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E0D8]">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            
                            <!-- Tanggal & Bukti -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-800">
                                    {{ \Carbon\Carbon::parse($tx->tanggal)->translatedFormat('d M Y') }}
                                </div>
                                <span class="font-mono text-[10px] text-slate-500">
                                    {{ $tx->data_tambahan['no_bukti'] ?? ('TX-' . $tx->id_transaksi) }}
                                </span>
                            </td>

                            <!-- Unit Usaha -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border
                                      {{ $tx->unit?->kode_unit === 'PUSAT' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                    {{ $tx->unit?->nama_unit ?? __('Pusat') }}
                                </span>
                            </td>

                            <!-- Uraian Transaksi -->
                            <td class="px-4 py-3.5 max-w-xs">
                                <p class="font-semibold text-slate-800 truncate" title="{{ $tx->keterangan }}">
                                    {{ $tx->keterangan }}
                                </p>
                                @if(!empty($tx->data_tambahan['nama_customer']) || !empty($tx->data_tambahan['nama_pemanfaat']))
                                    <span class="text-[10px] text-slate-400 block truncate">
                                        {{ __('Pihak Terkait:') }} {{ $tx->data_tambahan['nama_customer'] ?? $tx->data_tambahan['nama_pemanfaat'] }}
                                    </span>
                                @endif
                            </td>

                            <!-- Kode Akun / COA -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 font-mono">
                                    @php
                                        $rekKas = $tx->data_tambahan['rekening_kas'] ?? '111';
                                    @endphp
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]" title="{{ __('Rekening Kas') }}">
                                        {{ $rekKas }}
                                    </span>
                                    <span class="text-slate-400 text-[10px]">➔</span>
                                    <span class="px-1.5 py-0.5 rounded bg-red-50 text-[#C62828] font-bold text-[10px]" title="{{ __('Kode Pos') }}">
                                        {{ $tx->kode_akun }}
                                    </span>
                                </div>
                                <span class="text-[10px] text-slate-500 block truncate max-w-[160px]">
                                    {{ $tx->coa?->nama_akun ?? '-' }}
                                </span>
                            </td>

                            <!-- Nominal -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                <div class="font-mono font-extrabold text-xs {{ $tx->jenis_transaksi === 'masuk' ? 'text-emerald-700' : 'text-[#C62828]' }}">
                                    {{ $tx->jenis_transaksi === 'masuk' ? '+' : '-' }} Rp {{ number_format($tx->nominal, 0, ',', '.') }}
                                </div>
                                <span class="text-[9px] uppercase font-bold text-slate-400">
                                    {{ $tx->jenis_transaksi === 'masuk' ? __('Kas Masuk') : __('Kas Keluar') }}
                                </span>
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-center">
                                @if($tx->status === 'disetujui')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3 h-3"></i>
                                        <span>{{ __('Disetujui') }}</span>
                                    </span>
                                @elseif($tx->status === 'menunggu')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        <span>{{ __('Menunggu') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">
                                        <i data-lucide="x" class="w-3 h-3"></i>
                                        <span>{{ __('Ditolak') }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi CRUD -->
                            <td class="px-4 py-3.5 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    
                                    <!-- Tombol Lihat Rincian & Jurnal -->
                                    <button type="button" 
                                            @click="viewDetailById({{ $tx->id_transaksi }})"
                                            title="{{ __('Lihat Rincian & Jurnal') }}"
                                            class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Tombol Ubah (Edit) -->
                                    <button type="button" 
                                            @click="openEditModalById({{ $tx->id_transaksi }})"
                                            title="{{ __('Ubah Transaksi') }}"
                                            class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 transition cursor-pointer">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Tombol Hapus (Delete) -->
                                    <button type="button" 
                                            @click="openDeleteModalById({{ $tx->id_transaksi }})"
                                            title="{{ __('Hapus Transaksi') }}"
                                            class="p-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-[#C62828] transition cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>

                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i data-lucide="inbox" class="w-6 h-6"></i>
                                </div>
                                <p class="text-xs font-semibold text-slate-600 mb-1">{{ __('Tidak ada transaksi yang cocok dengan filter.') }}</p>
                                <p class="text-[11px] text-slate-400">{{ __('Silakan sesuaikan kata kunci pencarian atau reset filter untuk melihat data kembali.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($transactions->hasPages())
            <div class="p-4 border-t border-[#E5E0D8] bg-[#FAF8F5]">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

    <!-- 1. MODAL LIHAT RINCIAN & JURNAL -->
    <div x-show="showDetailModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="showDetailModal = false">
        
        <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xl max-w-lg w-full overflow-hidden text-xs"
             @click.away="showDetailModal = false">
            
            <div class="p-4 sm:p-5 border-b border-[#E5E0D8] bg-[#FAF8F5] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4 text-[#C62828]"></i>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Rincian Transaksi & Jurnal') }}</h3>
                </div>
                <button type="button" @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto" x-show="selectedTx">
                
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('No Bukti:') }}</span>
                        <span class="font-mono font-bold text-slate-900" x-text="selectedTx?.no_bukti"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Tanggal:') }}</span>
                        <span class="font-mono text-slate-800" x-text="selectedTx?.tanggal"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Unit Usaha:') }}</span>
                        <span class="font-semibold text-slate-800" x-text="selectedTx?.unit_nama"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500">{{ __('Nominal:') }}</span>
                        <span class="font-mono font-extrabold text-sm text-slate-900" x-text="'Rp ' + formatRupiah(selectedTx?.nominal)"></span>
                    </div>
                    <div class="pt-2 border-t border-slate-200">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">{{ __('Uraian Transaksi:') }}</span>
                        <p class="font-medium text-slate-800" x-text="selectedTx?.keterangan"></p>
                    </div>
                </div>

                <!-- Jurnal Berpasangan Details -->
                <div>
                    <h4 class="text-xs font-bold text-slate-900 mb-2 flex items-center gap-1.5">
                        <i data-lucide="book" class="w-3.5 h-3.5 text-[#C62828]"></i>
                        <span>{{ __('Pembukuan Jurnal Umum (Debet / Kredit):') }}</span>
                    </h4>

                    <div class="bg-[#FAF8F5] p-3 rounded-xl border border-[#E5E0D8] space-y-2 font-mono text-[11px]"
                         x-show="selectedTx && selectedTx.journal_details && selectedTx.journal_details.length > 0">
                        <template x-for="(d, idx) in (selectedTx ? selectedTx.journal_details : [])" :key="idx">
                            <div class="flex justify-between items-center py-1 border-b border-slate-200/60 last:border-0"
                                 :class="d.kredit > 0 ? 'pl-4 text-slate-600' : 'text-slate-900 font-bold'">
                                <div>
                                    <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-slate-700 text-[10px]" x-text="d.kode_akun"></span>
                                    <span class="ml-1 text-[11px]" x-text="d.nama_akun || getAccountName(d.kode_akun)"></span>
                                </div>
                                <div>
                                    <span x-text="d.debit > 0 ? ('(D) Rp ' + formatRupiah(d.debit)) : ('(K) Rp ' + formatRupiah(d.kredit))"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div x-show="!selectedTx || !selectedTx.journal_details || selectedTx.journal_details.length === 0" 
                         class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-amber-800 text-[11px] italic">
                        {{ __('Transaksi ini belum dibukukan ke jurnal umum (status menunggu validasi).') }}
                    </div>
                </div>

                <!-- Bukti Foto Nota jika ada -->
                <div x-show="selectedTx && selectedTx.bukti_transaksi">
                    <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1">{{ __('Bukti Nota / Dokumen Fisik:') }}</span>
                    <a :href="selectedTx?.bukti_transaksi" target="_blank" class="block rounded-xl overflow-hidden border border-[#E5E0D8] hover:opacity-95 transition">
                        <img :src="selectedTx?.bukti_transaksi" alt="{{ __('Bukti Transaksi') }}" class="w-full max-h-48 object-cover">
                    </a>
                </div>

            </div>

            <div class="p-4 border-t border-[#E5E0D8] bg-[#FAF8F5] flex justify-end">
                <button type="button" @click="showDetailModal = false" 
                        class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold rounded-xl text-xs transition">
                    {{ __('Tutup') }}
                </button>
            </div>

        </div>
    </div>

    <!-- 2. MODAL UBAH / EDIT TRANSAKSI -->
    <div x-show="showEditModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="showEditModal = false">
        
        <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xl max-w-lg w-full overflow-hidden text-xs"
             @click.away="showEditModal = false">
            
            <div class="p-4 sm:p-5 border-b border-[#E5E0D8] bg-[#FAF8F5] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="edit-3" class="w-4 h-4 text-[#C62828]"></i>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Ubah Data Transaksi') }}</h3>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('/transaksi') }}/' + editForm.id" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <!-- Tanggal & No Bukti -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Tanggal Transaksi *') }}</label>
                        <input type="date" name="tanggal" x-model="editForm.tanggal" required
                               class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Nomor Bukti Transaksi') }}</label>
                        <input type="text" name="no_bukti" x-model="editForm.no_bukti" required
                               class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-mono font-bold focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                    </div>
                </div>

                <!-- Aliran Kas & Rekening Kas -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Jenis Aliran Kas *') }}</label>
                        <select name="jenis_transaksi" x-model="editForm.jenis_transaksi" required
                                class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                            <option value="keluar">{{ __('Kas Keluar') }}</option>
                            <option value="masuk">{{ __('Kas Masuk') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">{{ __('Rekening Kas *') }}</label>
                        <select name="rekening_kas" x-model="editForm.rekening_kas" required
                                class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                            <option value="111">111 - {{ __('Kas Tunai') }}</option>
                            <option value="112">112 - {{ __('Rekening Bank') }}</option>
                        </select>
                    </div>
                </div>

                <!-- Pos Anggaran / COA -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-bold text-slate-700">{{ __('Pos Anggaran / Kode Akun *') }}</label>
                        <span class="text-[11px] font-mono text-slate-500">
                            {{ __('Kode Terpilih:') }} <strong class="text-[#C62828]" x-text="editForm.kode_akun"></strong>
                        </span>
                    </div>
                    <select name="kode_akun" x-model="editForm.kode_akun" required
                            class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                        <optgroup label="{{ __('Pos Biaya & Beban Operasional') }}">
                            @foreach($accounts->where('kategori', 'Beban') as $acc)
                                <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                            @endforeach
                            @foreach($accounts->where('kategori', 'Kewajiban') as $acc)
                                <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }} ({{ __('Kewajiban') }})</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="{{ __('Pos Penerimaan & Pendapatan') }}">
                            @foreach($accounts->where('kategori', 'Pendapatan') as $acc)
                                <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                            @endforeach
                            @foreach($accounts->where('kategori', 'Ekuitas') as $acc)
                                <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }} ({{ __('Modal') }})</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="{{ __('Rekening Kas & Aset Lainnya') }}">
                            @foreach($accounts->whereIn('kategori', ['Aset Lancar', 'Aset Tetap']) as $acc)
                                <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                <!-- Nominal -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Nominal Transaksi (Rp) *') }}</label>
                    <input type="number" name="nominal" x-model.number="editForm.nominal" required min="1"
                           class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-sm font-mono font-extrabold text-[#C62828] focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                </div>

                <!-- Uraian Transaksi -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Uraian Transaksi *') }}</label>
                    <textarea name="keterangan" x-model="editForm.keterangan" required rows="2"
                              class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828]"></textarea>
                </div>

                <!-- Status Validasi -->
                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Status Validasi') }}</label>
                    <select name="status" x-model="editForm.status"
                            class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                        <option value="disetujui">{{ __('Disetujui (Dibukukan ke Jurnal)') }}</option>
                        <option value="menunggu">{{ __('Menunggu Validasi') }}</option>
                        <option value="ditolak">{{ __('Ditolak') }}</option>
                    </select>
                </div>

                <!-- Ganti Bukti Nota (Opsional) -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Unggah Ganti Bukti Nota (Opsional)') }}</label>
                    <input type="file" name="bukti_foto" accept="image/*"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#FFEBEE] file:text-[#C62828] hover:file:bg-red-100 cursor-pointer">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#E5E0D8]">
                    <button type="button" @click="showEditModal = false" 
                            class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                        {{ __('Batal') }}
                    </button>
                    <button type="submit" 
                            class="px-5 py-2.5 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-extrabold rounded-xl text-xs shadow-sm flex items-center gap-1.5 transition cursor-pointer">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span>{{ __('Simpan Perubahan') }}</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

    <!-- 3. MODAL KONFIRMASI HAPUS TRANSAKSI -->
    <div x-show="showDeleteModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="showDeleteModal = false">
        
        <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xl max-w-md w-full overflow-hidden text-xs"
             @click.away="showDeleteModal = false">
            
            <div class="p-5 text-center space-y-3">
                <div class="w-12 h-12 rounded-full bg-red-100 text-[#C62828] flex items-center justify-center mx-auto">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                
                <h3 class="text-sm font-bold text-slate-900">{{ __('Hapus Transaksi Ini?') }}</h3>
                
                <p class="text-xs text-slate-600">
                    {{ __('Transaksi') }} "<strong x-text="deleteItem?.keterangan"></strong>" {{ __('sebesar') }} <strong class="text-[#C62828]" x-text="'Rp ' + formatRupiah(deleteItem?.nominal)"></strong> {{ __('akan dihapus secara permanen.') }}
                </p>

                <div class="p-3 bg-red-50 rounded-xl border border-red-200 text-left text-[11px] text-red-800 space-y-1">
                    <p class="font-bold flex items-center gap-1">
                        <i data-lucide="shield-alert" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>{{ __('Dampak Penghapusan:') }}</span>
                    </p>
                    <ul class="list-disc list-inside space-y-0.5 text-[10px]">
                        <li>{{ __('Entri transaksi akan dihapus dari buku kas.') }}</li>
                        <li>{{ __('Jurnal umum berpasangan terkait akan otomatis dibatalkan.') }}</li>
                        <li>{{ __('Perhitungan saldo kas dan laporan keuangan akan disesuaikan.') }}</li>
                    </ul>
                </div>
            </div>

            <form :action="'{{ url('/transaksi') }}/' + (deleteItem ? deleteItem.id_transaksi : '')" method="POST" class="p-4 border-t border-[#E5E0D8] bg-[#FAF8F5] flex justify-end gap-2">
                @csrf
                @method('DELETE')

                <button type="button" @click="showDeleteModal = false" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                    {{ __('Batal') }}
                </button>
                <button type="submit" 
                        class="px-5 py-2 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-extrabold rounded-xl text-xs shadow-sm flex items-center gap-1.5 transition cursor-pointer">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                    <span>{{ __('Ya, Hapus Transaksi') }}</span>
                </button>
            </form>

        </div>
    </div>

</div>

@endsection
