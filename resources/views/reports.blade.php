@extends('layouts.app')

@section('title', __('Laporan Keuangan BUMDesa - BJFin BUMDes Kuala Alam'))

@section('header_title', __('Laporan Keuangan BUMDesa'))

@section('content')

@php
    $namaBulan = [
        1 => __('Januari'), 2 => __('Februari'), 3 => __('Maret'), 4 => __('April'),
        5 => __('Mei'), 6 => __('Juni'), 7 => __('Juli'), 8 => __('Agustus'),
        9 => __('September'), 10 => __('Oktober'), 11 => __('November'), 12 => __('Desember')
    ];
@endphp

<div class="space-y-6" x-data="{ reportTab: 'laba_rugi' }">
    
    <!-- BUMDesa Crimson Hero Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#C62828] to-[#8B1515] p-5 sm:p-6 text-white shadow-md">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 p-1 bg-white rounded-full border-2 border-amber-400 shadow-sm flex items-center justify-center shrink-0 text-[#C62828]">
                    <i data-lucide="file-spreadsheet" class="w-6 h-6"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-extrabold tracking-tight">{{ __('Laporan Keuangan BUMDesa') }}</h2>
                    </div>
                    <p class="text-xs text-red-100 font-medium">
                        {{ __('Laporan laba rugi, neraca keuangan, arus kas, dan ekspor formulir resmi kecamatan.') }}
                    </p>
                </div>
            </div>

            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 text-xs text-white">
                <i data-lucide="shield-check" class="w-4 h-4 text-amber-300"></i>
                <span class="font-medium text-[11px]">{{ __('Format Laporan Standar Keuangan Desa Terpadu') }}</span>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="bg-white p-5 lg:p-6 rounded-2xl border border-[#E5E0D8] shadow-xs">
        <form method="GET" action="{{ url('/reports') }}" id="reportFilterForm" class="flex flex-col md:flex-row md:items-end justify-between gap-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1">
                <div>
                    <label for="id_unit" class="block font-semibold text-slate-700 mb-1">{{ __('Entitas Pembukuan *') }}</label>
                    <select id="id_unit" name="id_unit" onchange="this.form.submit()" class="w-full border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:ring-[#C62828] focus:border-[#C62828] font-bold cursor-pointer bg-white">
                        <option value="all" {{ is_null($unitId) ? 'selected' : '' }}>{{ __('Pusat BUMDesa (Konsolidasi)') }}</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id_unit }}" {{ $unitId == $u->id_unit ? 'selected' : '' }}>
                                {{ $u->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tahun" class="block font-semibold text-slate-700 mb-1">{{ __('Tahun Buku *') }}</label>
                    <select id="tahun" name="tahun" onchange="this.form.submit()" class="w-full border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:ring-[#C62828] focus:border-[#C62828] font-bold cursor-pointer bg-white">
                        @foreach($availableYears as $y)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ __('Tahun :year', ['year' => $y]) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="bulan" class="block font-semibold text-slate-700 mb-1">{{ __('Bulan Laporan *') }}</label>
                    <select id="bulan" name="bulan" onchange="this.form.submit()" class="w-full border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:ring-[#C62828] focus:border-[#C62828] font-bold cursor-pointer bg-white">
                        <option value="all" {{ is_null($bulan) ? 'selected' : '' }}>{{ __('Konsolidasi Seluruh Bulan') }}</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>{{ $namaBulan[$m] }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div class="flex items-end">
                <a href="{{ route('reports.download-excel', ['tahun' => $tahun, 'bulan' => $bulan ?? 'all', 'id_unit' => $unitId ?? 'all']) }}" 
                   class="w-full md:w-auto px-5 py-2.5 bg-[#15803D] hover:bg-emerald-800 text-white font-bold rounded-xl text-xs shadow-xs transition flex items-center justify-center gap-1.5 min-h-[42px] whitespace-nowrap">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span>
                        @if($selectedUnit && $selectedUnit->kode_unit !== 'PUSAT')
                            {{ __('Unduh Excel :unit', ['unit' => $selectedUnit->kode_unit]) }}
                        @else
                            {{ __('Unduh Excel Resmi BUMDesa') }}
                        @endif
                    </span>
                </a>
            </div>
        </form>
    </div>

    <!-- Report Tabs Toggle (Mobile Choice Chips) -->
    <div class="flex items-center gap-2 border-b border-[#E5E0D8] pb-3 text-xs overflow-x-auto">
        <button @click="reportTab = 'jurnal_umum'" 
                :class="reportTab === 'jurnal_umum' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828] shadow-xs' : 'bg-white text-slate-700 hover:bg-[#FAF8F5] border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition flex items-center gap-2 font-medium shrink-0">
            <i data-lucide="book-open-check" class="w-4 h-4"></i> {{ __('Jurnal Umum') }}
        </button>
        <button @click="reportTab = 'buku_besar'" 
                :class="reportTab === 'buku_besar' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828] shadow-xs' : 'bg-white text-slate-700 hover:bg-[#FAF8F5] border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition flex items-center gap-2 font-medium shrink-0">
            <i data-lucide="library" class="w-4 h-4"></i> {{ __('Buku Besar') }}
        </button>
        <button @click="reportTab = 'neraca_saldo'" 
                :class="reportTab === 'neraca_saldo' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828] shadow-xs' : 'bg-white text-slate-700 hover:bg-[#FAF8F5] border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition flex items-center gap-2 font-medium shrink-0">
            <i data-lucide="list-checks" class="w-4 h-4"></i> {{ __('Neraca Saldo') }}
        </button>
        <button @click="reportTab = 'laba_rugi'" 
                :class="reportTab === 'laba_rugi' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828] shadow-xs' : 'bg-white text-slate-700 hover:bg-[#FAF8F5] border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition flex items-center gap-2 font-medium shrink-0">
            <i data-lucide="line-chart" class="w-4 h-4"></i> {{ __('Laporan Laba Rugi') }}
        </button>
        <button @click="reportTab = 'neraca'" 
                :class="reportTab === 'neraca' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828] shadow-xs' : 'bg-white text-slate-700 hover:bg-[#FAF8F5] border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition flex items-center gap-2 font-medium shrink-0">
            <i data-lucide="scale" class="w-4 h-4"></i> {{ __('Neraca Keuangan') }}
        </button>
        <button @click="reportTab = 'arus_kas'" 
                :class="reportTab === 'arus_kas' ? 'bg-[#FFEBEE] text-[#C62828] font-bold border-2 border-[#C62828] shadow-xs' : 'bg-white text-slate-700 hover:bg-[#FAF8F5] border border-[#E5E0D8]'"
                class="px-4 py-2 rounded-full transition flex items-center gap-2 font-medium shrink-0">
            <i data-lucide="arrow-left-right" class="w-4 h-4"></i> {{ __('Laporan Arus Kas') }}
        </button>
    </div>

    <!-- Main Report Canvas Card -->
    <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xs p-6 lg:p-8 2xl:p-10 space-y-6">
        
        <!-- Document Title -->
        <div class="text-center space-y-1.5 border-b border-[#E5E0D8] pb-4">
            <h2 class="text-lg font-bold text-slate-900">
                @if($selectedUnit)
                    {{ __('Laporan Pembukuan :unit', ['unit' => $selectedUnit->nama_unit]) }}
                @else
                    {{ __('Laporan Keuangan Konsolidasi BUMDesa Kuala Alam') }}
                @endif
            </h2>
            <h3 class="text-xs font-bold text-[#C62828] tracking-wider uppercase">
                @if($selectedUnit && $selectedUnit->kode_unit !== 'PUSAT')
                    {{ __('PEMBUKUAN KEUANGAN UNIT USAHA :unit', ['unit' => strtoupper($selectedUnit->nama_unit)]) }}
                @else
                    {{ __('LAPORAN PEMBUKUAN KEUANGAN RESMI BUMDESA KUALA ALAM') }}
                @endif
            </h3>
            <p class="text-xs text-slate-500 font-medium">
                {{ $bulan ? __('Periode :bulan :tahun', ['bulan' => ($namaBulan[$bulan] ?? ''), 'tahun' => $tahun]) : __('Tahun Buku :tahun', ['tahun' => $tahun]) }}
            </p>
        </div>

        <!-- 0A. JURNAL UMUM TAB CONTENT -->
        <div x-show="reportTab === 'jurnal_umum'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                <h4 class="font-bold text-slate-900">{{ __('JURNAL UMUM (DOUBLE-ENTRY)') }}</h4>
                <span class="font-mono text-slate-500">{{ count($journal ?? []) }} {{ __('Entri Jurnal') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-[#FAF8F5] text-slate-600 font-semibold border-b border-[#E5E0D8]">
                        <tr>
                            <th class="py-2.5 px-3">{{ __('Tanggal') }}</th>
                            <th class="py-2.5 px-3">{{ __('Unit') }}</th>
                            <th class="py-2.5 px-3">{{ __('Kode & Nama Akun') }}</th>
                            <th class="py-2.5 px-3">{{ __('Keterangan') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Debit (Rp)') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Kredit (Rp)') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @php $totJurnalD = 0; $totJurnalK = 0; @endphp
                        @forelse($journal ?? [] as $j)
                            @foreach($j->details as $idx => $d)
                                @php $totJurnalD += (float) $d->debit; $totJurnalK += (float) $d->kredit; @endphp
                                <tr class="hover:bg-slate-50 {{ $idx === 0 ? 'border-t border-slate-200' : '' }}">
                                    <td class="py-2 px-3 font-mono text-slate-600 whitespace-nowrap">
                                        {{ $idx === 0 ? \Carbon\Carbon::parse($j->tanggal)->format('d/m/Y') : '' }}
                                    </td>
                                    <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                        {{ $idx === 0 ? ($j->transaction?->unit?->kode_unit ?? '-') : '' }}
                                    </td>
                                    <td class="py-2 px-3 font-medium text-slate-800 {{ (float)$d->kredit > 0 ? 'pl-8' : '' }}">
                                        <span class="font-mono text-slate-500">{{ $d->kode_akun }}</span> - {{ $d->coa?->nama_akun ?? '-' }}
                                    </td>
                                    <td class="py-2 px-3 text-slate-600">
                                        {{ $idx === 0 ? $j->keterangan : '' }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono {{ (float)$d->debit > 0 ? 'text-slate-900 font-semibold' : 'text-slate-300' }}">
                                        {{ (float)$d->debit > 0 ? number_format($d->debit, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono {{ (float)$d->kredit > 0 ? 'text-slate-900 font-semibold' : 'text-slate-300' }}">
                                        {{ (float)$d->kredit > 0 ? number_format($d->kredit, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">{{ __('Belum ada entri jurnal pada periode ini.') }}</td>
                            </tr>
                        @endforelse
                        <tr class="bg-slate-900 text-white font-bold">
                            <td colspan="4" class="py-2.5 px-3 uppercase">{{ __('TOTAL JURNAL UMUM (DEBIT = KREDIT)') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($totJurnalD, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-amber-400">Rp {{ number_format($totJurnalK, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 0B. BUKU BESAR TAB CONTENT -->
        <div x-show="reportTab === 'buku_besar'" x-cloak class="space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                <h4 class="font-bold text-slate-900">{{ __('BUKU BESAR PER AKUN (GENERAL LEDGER)') }}</h4>
                <span class="font-mono text-slate-500">{{ count($ledger ?? []) }} {{ __('Akun Aktif') }}</span>
            </div>
            @forelse($ledger ?? [] as $acc)
                <div class="border border-[#E5E0D8] rounded-xl overflow-hidden">
                    <div class="bg-[#FAF8F5] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 border-b border-[#E5E0D8]">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-2 py-0.5 rounded bg-[#FFEBEE] text-[#C62828] font-mono font-bold">{{ $acc['kode_akun'] }}</span>
                            <span class="font-bold text-slate-900">{{ $acc['nama_akun'] }}</span>
                            <span class="text-[11px] text-slate-500">({{ $acc['kategori'] }} &middot; Normal {{ $acc['saldo_normal'] }})</span>
                        </div>
                        <div class="text-xs font-mono font-bold text-slate-800">
                            {{ __('Saldo Akhir:') }} Rp {{ number_format($acc['saldo_akhir'], 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-white text-slate-500 border-b border-slate-100">
                                <tr>
                                    <th class="py-2 px-3">{{ __('Tanggal') }}</th>
                                    <th class="py-2 px-3">{{ __('Keterangan') }}</th>
                                    <th class="py-2 px-3 text-right">{{ __('Debit') }}</th>
                                    <th class="py-2 px-3 text-right">{{ __('Kredit') }}</th>
                                    <th class="py-2 px-3 text-right">{{ __('Saldo Berjalan') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($acc['mutasi'] as $m)
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-1.5 px-3 font-mono text-slate-600 whitespace-nowrap">{{ $m['tanggal'] }}</td>
                                        <td class="py-1.5 px-3 text-slate-700">{{ $m['keterangan'] }}</td>
                                        <td class="py-1.5 px-3 text-right font-mono">{{ $m['debit'] > 0 ? number_format($m['debit'], 0, ',', '.') : '-' }}</td>
                                        <td class="py-1.5 px-3 text-right font-mono">{{ $m['kredit'] > 0 ? number_format($m['kredit'], 0, ',', '.') : '-' }}</td>
                                        <td class="py-1.5 px-3 text-right font-mono font-semibold text-slate-900">Rp {{ number_format($m['saldo_berjalan'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-slate-400">{{ __('Belum ada mutasi buku besar pada periode ini.') }}</p>
            @endforelse
        </div>

        <!-- 0C. NERACA SALDO TAB CONTENT -->
        <div x-show="reportTab === 'neraca_saldo'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                <h4 class="font-bold text-slate-900">{{ __('NERACA SALDO (TRIAL BALANCE)') }}</h4>
                <span class="font-mono font-bold {{ ($trialBalance['is_balanced'] ?? true) ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                    {{ ($trialBalance['is_balanced'] ?? true) ? __('Seimbang (Balanced)') : __('Tidak Seimbang') }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-[#FAF8F5] text-slate-600 font-semibold border-b border-[#E5E0D8]">
                        <tr>
                            <th class="py-2.5 px-3">{{ __('Kode Akun') }}</th>
                            <th class="py-2.5 px-3">{{ __('Nama Akun') }}</th>
                            <th class="py-2.5 px-3">{{ __('Kategori') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Debit (Rp)') }}</th>
                            <th class="py-2.5 px-3 text-right">{{ __('Kredit (Rp)') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($trialBalance['accounts'] ?? [] as $tb)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2 px-3 font-mono text-slate-600">{{ $tb['kode_akun'] }}</td>
                                <td class="py-2 px-3 font-medium text-slate-800">{{ $tb['nama_akun'] }}</td>
                                <td class="py-2 px-3 text-slate-500">{{ $tb['kategori'] }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ $tb['debit'] > 0 ? number_format($tb['debit'], 0, ',', '.') : '-' }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ $tb['kredit'] > 0 ? number_format($tb['kredit'], 0, ',', '.') : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">{{ __('Belum ada data neraca saldo pada periode ini.') }}</td>
                            </tr>
                        @endforelse
                        <tr class="bg-[#1E293B] text-white font-bold">
                            <td colspan="3" class="py-2.5 px-3 uppercase">{{ __('TOTAL NERACA SALDO') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">Rp {{ number_format($trialBalance['total_debit'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-mono text-amber-400">Rp {{ number_format($trialBalance['total_kredit'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 1. LABA RUGI TAB CONTENT -->
        <div x-show="reportTab === 'laba_rugi'" class="space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                <h4 class="font-bold text-slate-900">
                    @if($selectedUnit && $selectedUnit->kode_unit !== 'PUSAT')
                        {{ __('I. LAPORAN LABA RUGI UNIT :unit', ['unit' => strtoupper($selectedUnit->kode_unit)]) }}
                    @else
                        {{ __('I. LAPORAN LABA RUGI KONSOLIDASI') }}
                    @endif
                </h4>
                <span class="font-mono text-[#15803D] font-bold">{{ __('Satuan Rupiah') }}</span>
            </div>

            <table class="w-full text-left text-xs border-collapse">
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-[#FAF8F5] font-bold text-slate-800">
                        <td class="py-2.5 px-3" colspan="2">{{ __('PENDAPATAN OPERASIONAL USAHA') }}</td>
                    </tr>
                    @foreach(($income['pendapatan'] ?? []) as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-6 font-mono text-slate-600">{{ $p['kode_akun'] ?? '' }} - {{ $p['nama_akun'] ?? '' }}</td>
                            <td class="py-2 px-6 text-right font-mono font-bold text-[#15803D]">Rp {{ number_format($p['jumlah'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50 font-bold text-slate-900">
                        <td class="py-2.5 px-3">{{ __('TOTAL PENDAPATAN OPERASIONAL') }}</td>
                        <td class="py-2.5 px-6 text-right font-mono text-[#15803D] text-sm">Rp {{ number_format($income['total_pendapatan'] ?? 0, 0, ',', '.') }}</td>
                    </tr>

                    <tr class="bg-[#FAF8F5] font-bold text-slate-800">
                        <td class="py-2.5 px-3" colspan="2">{{ __('BEBAN OPERASIONAL & USAHA') }}</td>
                    </tr>
                    @foreach(($income['beban'] ?? []) as $b)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-6 font-mono text-slate-600">{{ $b['kode_akun'] ?? '' }} - {{ $b['nama_akun'] ?? '' }}</td>
                            <td class="py-2 px-6 text-right font-mono font-semibold text-[#DC2626]">Rp {{ number_format($b['jumlah'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50 font-bold text-slate-900">
                        <td class="py-2.5 px-3">{{ __('TOTAL BEBAN OPERASIONAL') }}</td>
                        <td class="py-2.5 px-6 text-right font-mono text-[#DC2626] text-sm">Rp {{ number_format($income['total_beban'] ?? 0, 0, ',', '.') }}</td>
                    </tr>

                    <tr class="bg-[#1E293B] text-white font-bold text-sm">
                        <td class="py-3 px-3 uppercase">{{ __('HASIL USAHA BERSIH TAHUN BERJALAN') }}</td>
                        <td class="py-3 px-6 text-right font-mono text-amber-400">Rp {{ number_format($income['laba_bersih'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 2. NERACA TAB CONTENT -->
        <div x-show="reportTab === 'neraca'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                <h4 class="font-bold text-slate-900">
                    @if($selectedUnit && $selectedUnit->kode_unit !== 'PUSAT')
                        {{ __('II. NERACA KEUANGAN UNIT :unit', ['unit' => strtoupper($selectedUnit->kode_unit)]) }}
                    @else
                        {{ __('II. NERACA KEUANGAN KONSOLIDASI') }}
                    @endif
                </h4>
                <span class="font-mono text-[#15803D] font-bold">{{ __('Seimbang & Akurat') }}</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 2xl:gap-8">
                <!-- Aktiva -->
                <div class="space-y-3 border border-[#E5E0D8] p-4 rounded-xl bg-white">
                    <h5 class="font-bold text-slate-900 border-b border-slate-100 pb-1 flex justify-between items-center text-xs">
                        <span>{{ __('TOTAL ASET DAN KAS') }}</span>
                        <span class="font-mono text-[#15803D] font-bold">Rp {{ number_format($balance['total_aset'] ?? 0, 0, ',', '.') }}</span>
                    </h5>
                    <div class="space-y-2 text-xs divide-y divide-slate-100">
                        @foreach(($balance['aset'] ?? []) as $a)
                            <div class="flex justify-between text-slate-800 pt-1">
                                <span>{{ $a['kode_akun'] }} - {{ $a['nama_akun'] }}:</span>
                                <span class="font-mono font-semibold">Rp {{ number_format($a['saldo'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Pasiva -->
                <div class="space-y-3 border border-[#E5E0D8] p-4 rounded-xl bg-white">
                    <h5 class="font-bold text-slate-900 border-b border-slate-100 pb-1 flex justify-between items-center text-xs">
                        <span>{{ __('TOTAL KEWAJIBAN DAN MODAL') }}</span>
                        <span class="font-mono text-[#15803D] font-bold">Rp {{ number_format($balance['total_passiva'] ?? 0, 0, ',', '.') }}</span>
                    </h5>
                    <div class="space-y-2 text-xs divide-y divide-slate-100">
                        @foreach(($balance['kewajiban'] ?? []) as $k)
                            <div class="flex justify-between text-slate-800 pt-1">
                                <span>{{ $k['kode_akun'] }} - {{ $k['nama_akun'] }}:</span>
                                <span class="font-mono font-semibold">Rp {{ number_format($k['saldo'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                        @foreach(($balance['ekuitas'] ?? []) as $e)
                            <div class="flex justify-between text-slate-800 pt-1">
                                <span>{{ $e['kode_akun'] }} - {{ $e['nama_akun'] }}:</span>
                                <span class="font-mono font-semibold">Rp {{ number_format($e['saldo'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between text-[#15803D] font-bold pt-1">
                            <span>{{ __('Hasil Usaha Periode Berjalan:') }}</span>
                            <span class="font-mono">Rp {{ number_format($balance['laba_periode_berjalan'] ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. ARUS KAS TAB CONTENT -->
        <div x-show="reportTab === 'arus_kas'" x-cloak class="space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                <h4 class="font-bold text-slate-900">
                    @if($selectedUnit && $selectedUnit->kode_unit !== 'PUSAT')
                        {{ __('III. LAPORAN ARUS KAS UNIT :unit', ['unit' => strtoupper($selectedUnit->kode_unit)]) }}
                    @else
                        {{ __('III. LAPORAN ARUS KAS') }}
                    @endif
                </h4>
                <span class="font-mono text-[#15803D] font-bold">{{ __('Metode Langsung') }}</span>
            </div>

            <table class="w-full text-left text-xs border-collapse">
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-[#FAF8F5] font-bold text-slate-800">
                        <td class="py-2.5 px-3" colspan="2">{{ __('SALDO AWAL KAS DAN SETARA KAS') }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="py-2 px-6 font-mono text-slate-600">
                            @if($selectedUnit && $selectedUnit->kode_unit === 'WIFI')
                                {{ __('11-WF - Saldo Kas Unit Wifi (Awal Periode)') }}
                            @elseif($selectedUnit && $selectedUnit->kode_unit === 'USP')
                                {{ __('11-USP - Saldo Kas Unit USP Bathin Alam (Awal Periode)') }}
                            @elseif($selectedUnit && $selectedUnit->kode_unit === 'KEBUN')
                                {{ __('11-KBN - Saldo Kas Unit Perkebunan Nanas (Awal Periode)') }}
                            @else
                                {{ __('111 - Saldo Kas Tunai BUMDesa (Awal Periode)') }}
                            @endif
                        </td>
                        <td class="py-2 px-6 text-right font-mono font-semibold text-slate-800">Rp {{ number_format($cashFlow['saldo_awal_kas'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="py-2 px-6 font-mono text-slate-600">
                            @if($selectedUnit && $selectedUnit->kode_unit === 'WIFI')
                                {{ __('12-WF - Saldo Rekening Bank Unit Wifi (Awal Periode)') }}
                            @elseif($selectedUnit && $selectedUnit->kode_unit === 'USP')
                                {{ __('12-USP - Saldo Rekening Bank Unit USP (Awal Periode)') }}
                            @elseif($selectedUnit && $selectedUnit->kode_unit === 'KEBUN')
                                {{ __('Saldo Rekening Bank Unit Kebun (Awal Periode)') }}
                            @else
                                {{ __('112 - Saldo Rekening Bank BUMDesa (Awal Periode)') }}
                            @endif
                        </td>
                        <td class="py-2 px-6 text-right font-mono font-semibold text-slate-800">Rp {{ number_format($cashFlow['saldo_awal_bank'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="bg-slate-50 font-bold text-slate-900">
                        <td class="py-2.5 px-3">{{ __('TOTAL SALDO AWAL KAS DAN BANK') }}</td>
                        <td class="py-2.5 px-6 text-right font-mono text-slate-900 text-sm">Rp {{ number_format($cashFlow['saldo_awal'] ?? 0, 0, ',', '.') }}</td>
                    </tr>

                    <tr class="bg-[#FAF8F5] font-bold text-slate-800">
                        <td class="py-2.5 px-3" colspan="2">{{ __('ARUS KAS DARI AKTIVITAS OPERASIONAL') }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="py-2 px-6 font-medium text-slate-700">{{ __('Penerimaan Kas dari Aktivitas Usaha dan Operasional') }}</td>
                        <td class="py-2 px-6 text-right font-mono text-[#15803D] font-bold">Rp {{ number_format($cashFlow['arus_masuk'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="py-2 px-6 font-medium text-slate-700">{{ __('Pengeluaran Kas untuk Biaya dan Operasional Usaha') }}</td>
                        <td class="py-2 px-6 text-right font-mono text-[#DC2626] font-bold">(Rp {{ number_format($cashFlow['arus_keluar'] ?? 0, 0, ',', '.') }})</td>
                    </tr>
                    <tr class="bg-slate-50 font-bold text-slate-900">
                        <td class="py-2.5 px-3">{{ __('KENAIKAN / (PENURUNAN) BERSIH KAS PERIODE BERJALAN') }}</td>
                        <td class="py-2.5 px-6 text-right font-mono text-sm {{ ($cashFlow['bersih'] ?? 0) >= 0 ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                            Rp {{ number_format($cashFlow['bersih'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>

                    <tr class="bg-[#1E293B] text-white font-bold text-xs">
                        <td class="py-3 px-3 uppercase">{{ __('SALDO AKHIR KAS DAN SETARA KAS (AKHIR PERIODE)') }}</td>
                        <td class="py-3 px-6 text-right font-mono text-amber-400 text-sm">Rp {{ number_format($cashFlow['saldo_akhir'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Digital Signature Approval Section -->
        <div class="pt-4 border-t border-[#E5E0D8] grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-600">
            <div class="p-4 bg-[#FAF8F5] rounded-xl border border-[#E5E0D8] space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold uppercase text-slate-800 text-[10px]">{{ __('Kode Keabsahan Laporan Digital (SHA-256):') }}</span>
                    @if($report && $report->is_locked)
                        <a href="{{ route('reports.verify', ['id' => $report->id_laporan]) }}" class="text-[11px] font-bold text-[#15803D] hover:underline">
                            {{ __('Verifikasi Hash') }}
                        </a>
                    @endif
                </div>
                <p class="font-mono text-[11px] break-all {{ ($report && $report->signature_hash) ? 'text-[#15803D] font-semibold' : 'text-slate-400 italic' }}">
                    {{ $report->signature_hash ?? __('Belum diterbitkan — menunggu pengesahan digital oleh Direktur BUMDesa.') }}
                </p>
                @if($report && $report->approved_at)
                    <p class="text-[11px] text-slate-500">
                        {{ __('Disahkan oleh:') }} <strong class="text-slate-700">{{ $report->director->nama ?? 'Direktur BUMDesa' }}</strong>
                        &middot; {{ \Carbon\Carbon::parse($report->approved_at)->format('d/m/Y H:i') }}
                    </p>
                    @if($report->catatan_direktur)
                        <p class="text-[11px] text-slate-600 bg-white p-2 rounded-lg border border-[#E5E0D8]">
                            {{ __('Catatan Direktur:') }} {{ $report->catatan_direktur }}
                        </p>
                    @endif
                @endif
            </div>

            <div class="flex flex-col justify-between gap-3 p-4 bg-[#FAF8F5] rounded-xl border border-[#E5E0D8]">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="font-bold uppercase text-slate-800 text-[10px] block">{{ __('Status Pengesahan Laporan:') }}</span>
                        @if($report && $report->is_locked)
                            <span class="font-bold text-[#15803D] text-xs inline-flex items-center gap-1 mt-0.5">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i> {{ __('Disahkan & Periode Terkunci Permanen') }}
                            </span>
                        @elseif($report && $report->status_laporan === 'diajukan')
                            <span class="font-bold text-[#D97706] text-xs inline-flex items-center gap-1 mt-0.5">
                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> {{ __('Diajukan — Menunggu Pengesahan Direktur') }}
                            </span>
                        @else
                            <span class="font-bold text-slate-600 text-xs inline-flex items-center gap-1 mt-0.5">
                                <i data-lucide="file-edit" class="w-3.5 h-3.5"></i> {{ __('Draft Belum Diajukan') }}
                            </span>
                        @endif
                    </div>
                </div>

                @if($report && !$report->is_locked)
                    @if(auth()->user()->role === 'bendahara_umum' && $report->status_laporan !== 'diajukan')
                        <form method="POST" action="{{ route('reports.submit', ['id' => $report->id_laporan]) }}" class="flex justify-end">
                            @csrf
                            <button type="submit" class="px-4 py-2 bg-[#D97706] hover:bg-amber-700 text-white font-semibold rounded-xl text-xs transition flex items-center gap-1.5 shadow-xs">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Ajukan ke Direktur') }}</span>
                            </button>
                        </form>
                    @elseif(auth()->user()->role === 'direktur')
                        <form method="POST" action="{{ route('reports.approve', ['id' => $report->id_laporan]) }}"
                              onsubmit="return confirm('Pengesahan digital akan menerbitkan hash SHA-256 dan MENGUNCI periode buku secara permanen. Lanjutkan?')"
                              class="space-y-2">
                            @csrf
                            <input type="text" name="catatan" placeholder="{{ __('Catatan pengawasan Direktur (opsional)...') }}"
                                   class="w-full border border-[#E5E0D8] rounded-xl px-3 py-2 text-xs bg-white focus:ring-[#C62828] focus:border-[#C62828]">
                            <button type="submit" class="w-full px-4 py-2 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-semibold rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow-xs">
                                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Sahkan Laporan Secara Digital') }}</span>
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

    </div>

</div>

@endsection
