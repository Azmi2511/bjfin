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
            <div class="p-3.5 bg-[#FAF8F5] rounded-xl border border-[#E5E0D8] space-y-1">
                <span class="font-bold uppercase text-slate-800 text-[10px]">{{ __('Kode Keabsahan Laporan Digital:') }}</span>
                <p class="font-mono text-[11px] break-all text-[#15803D] font-semibold">
                    {{ $report->digital_signature ?? hash('sha256', 'BUMDES_KUALA_ALAM_' . $tahun . '_' . ($bulan ?? 'ALL')) }}
                </p>
            </div>
            
            <div class="flex items-center justify-between p-3.5 bg-[#FAF8F5] rounded-xl border border-[#E5E0D8]">
                <div>
                    <span class="font-bold uppercase text-slate-800 text-[10px] block">{{ __('Status Pengesahan Laporan:') }}</span>
                    <span class="font-bold text-[#15803D] text-xs">
                        {{ $report && $report->is_locked ? __('Disahkan dan Terkunci') : __('Draft Belum Dikunci') }}
                    </span>
                </div>
                
                @if(!$report || !$report->is_locked)
                    @if($report)
                        <form method="POST" action="{{ route('reports.submit', ['id' => $report->id_laporan]) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-semibold rounded-xl text-xs transition flex items-center gap-1 shadow-xs">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Kunci & Sahkan Laporan') }}</span>
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

    </div>

</div>

@endsection
