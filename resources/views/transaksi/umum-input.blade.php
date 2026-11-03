@extends('layouts.app')

@section('title', __('Kas & Memorial Pusat - BJFin BUMDesa'))

@section('header_title', __('Pencatatan Kas & Memorial Pusat'))

@section('content')

<div class="space-y-5" x-data="umumSatSetApp()">

    <!-- BUMDesa Crimson Hero Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#C62828] to-[#8B1515] p-5 sm:p-6 text-white shadow-md">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 p-1 bg-white rounded-full border-2 border-amber-400 shadow-sm flex items-center justify-center shrink-0 text-[#C62828]">
                    <i data-lucide="zap" class="w-6 h-6"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-extrabold tracking-tight">{{ __('Kas & Memorial Pusat BUMDesa') }}</h2>
                    </div>
                    <p class="text-xs text-red-100 font-medium">
                        {{ __('Pencatatan kas operasional induk dan mutasi bank cepat untuk percepatan laporan keuangan BUMDesa.') }}
                    </p>
                </div>
            </div>

            <!-- Quick Saldo Badges in Hero Header -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <div class="px-3.5 py-1.5 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 text-xs text-white flex items-center gap-2">
                    <i data-lucide="wallet" class="w-4 h-4 text-amber-300"></i>
                    <div>
                        <span class="text-[10px] text-red-100 block leading-tight font-medium">111 - {{ __('Kas Tunai') }}</span>
                        <span class="font-mono font-bold text-xs">Rp {{ number_format($saldoKasTunai, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="px-3.5 py-1.5 rounded-xl bg-white/10 backdrop-blur-xs border border-white/20 text-xs text-white flex items-center gap-2">
                    <i data-lucide="landmark" class="w-4 h-4 text-emerald-300"></i>
                    <div>
                        <span class="text-[10px] text-red-100 block leading-tight font-medium">112 - {{ __('Rekening Bank BUMDesa') }}</span>
                        <span class="font-mono font-bold text-xs">Rp {{ number_format($saldoBank, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Template Transaksi Cepat -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#E5E0D8] shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#C62828] animate-pulse"></span>
                <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ __('Pilihan Template Transaksi Cepat') }}</h3>
            </div>
            <span class="text-[11px] text-slate-500 font-medium hidden sm:inline">{{ __('Pilih salah satu transaksi untuk mengisi formulir secara otomatis') }}</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5 2xl:gap-3 text-xs">
            <template x-for="(p, idx) in presets" :key="idx">
                <button type="button" @click="applyPreset(p)" 
                        class="p-2.5 rounded-xl border border-[#E5E0D8] hover:border-[#C62828] bg-[#FAF8F5] hover:bg-[#FFEBEE] transition-all text-left flex flex-col justify-between group cursor-pointer shadow-2xs">
                    <div class="flex items-center justify-between gap-1 w-full mb-1">
                        <span class="font-bold text-slate-900 group-hover:text-[#C62828] text-[11px] truncate" x-text="p.label"></span>
                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full uppercase"
                              :class="p.jenis === 'keluar' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700'"
                              x-text="p.jenis === 'keluar' ? '{{ __('Keluar') }}' : '{{ __('Masuk') }}'"></span>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-slate-500 font-mono mt-0.5 pt-1 border-t border-slate-200/60">
                        <span class="font-bold text-slate-800" x-text="p.rekening + ' ➔ ' + p.akun"></span>
                        <span class="text-[9px] font-sans text-slate-500 truncate" x-text="p.rekening === '112' ? '{{ __('Bank') }}' : '{{ __('Tunai') }}'"></span>
                    </div>
                </button>
            </template>
        </div>
    </div>

    <!-- Main Workspace Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 2xl:gap-8">

        <!-- Left Column: Form Pencatatan Kas Cepat -->
        <div class="xl:col-span-8 space-y-5">

            <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-[#E5E0D8] bg-[#FAF8F5] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="edit-3" class="w-4 h-4 text-[#C62828]"></i>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Form Input Cepat Bendahara Umum') }}</h3>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                        {{ __('Kantor Pusat BUMDesa') }}
                    </span>
                </div>

                <form method="POST" action="{{ route('transaksi.umum-store') }}" enctype="multipart/form-data" class="p-5 space-y-5 text-xs">
                    @csrf
                    <input type="hidden" name="id_unit" value="{{ $pusatUnit->id_unit }}">

                    <!-- Step 1: Pilihan Arah Dana & Sumber Rekening -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        
                        <!-- Arah Dana: Keluar vs Masuk -->
                        <div>
                            <label class="block font-bold text-slate-800 mb-1.5">
                                {{ __('1. Jenis Aliran Kas *') }}
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="setJenis('keluar')"
                                        :class="jenis_transaksi === 'keluar' ? 'bg-[#DC2626] text-white border-[#DC2626] shadow-xs font-bold' : 'bg-white text-slate-700 border-[#E5E0D8] hover:bg-slate-50 font-medium'"
                                        class="py-2.5 px-3 rounded-xl border text-xs flex items-center justify-center gap-1.5 transition cursor-pointer">
                                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                                    <span>{{ __('Kas Keluar') }}</span>
                                </button>
                                <button type="button" @click="setJenis('masuk')"
                                        :class="jenis_transaksi === 'masuk' ? 'bg-[#15803D] text-white border-[#15803D] shadow-xs font-bold' : 'bg-white text-slate-700 border-[#E5E0D8] hover:bg-slate-50 font-medium'"
                                        class="py-2.5 px-3 rounded-xl border text-xs flex items-center justify-center gap-1.5 transition cursor-pointer">
                                    <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
                                    <span>{{ __('Kas Masuk') }}</span>
                                </button>
                            </div>
                            <input type="hidden" name="jenis_transaksi" :value="jenis_transaksi">
                        </div>

                        <!-- Sumber Rekening: Kas Tunai vs Bank -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block font-bold text-slate-800">
                                    {{ __('2. Rekening Kas yang Digunakan *') }}
                                </label>
                                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                    {{ __('Kode:') }} <span class="text-[#C62828]" x-text="rekening_kas"></span>
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="rekening_kas = '111'; updateNoBukti()"
                                        :class="rekening_kas === '111' ? 'bg-[#1E293B] text-white border-slate-900 shadow-xs font-bold' : 'bg-white text-slate-700 border-[#E5E0D8] hover:bg-slate-50 font-medium'"
                                        class="py-2.5 px-3 rounded-xl border text-xs flex items-center justify-between gap-1.5 transition cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="wallet" class="w-4 h-4"></i>
                                        <span>{{ __('Kas Tunai') }}</span>
                                    </div>
                                    <span class="font-mono text-[11px] px-1.5 py-0.5 rounded font-extrabold"
                                          :class="rekening_kas === '111' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">111</span>
                                </button>
                                <button type="button" @click="rekening_kas = '112'; updateNoBukti()"
                                        :class="rekening_kas === '112' ? 'bg-[#1E293B] text-white border-slate-900 shadow-xs font-bold' : 'bg-white text-slate-700 border-[#E5E0D8] hover:bg-slate-50 font-medium'"
                                        class="py-2.5 px-3 rounded-xl border text-xs flex items-center justify-between gap-1.5 transition cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="landmark" class="w-4 h-4"></i>
                                        <span>{{ __('Rekening Bank') }}</span>
                                    </div>
                                    <span class="font-mono text-[11px] px-1.5 py-0.5 rounded font-extrabold"
                                          :class="rekening_kas === '112' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">112</span>
                                </button>
                            </div>
                            <input type="hidden" name="rekening_kas" :value="rekening_kas">
                        </div>

                    </div>

                    <!-- Step 2: Kategori Pos Pembukuan (Filtered by Jenis Transaksi) -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block font-bold text-slate-800">
                                {{ __('3. Pos Anggaran / Kategori Pembukuan *') }}
                            </label>
                            <span class="text-[11px] text-slate-500">
                                {{ __('Kode Terpilih:') }} <strong class="font-mono text-[#C62828]" x-text="kode_akun"></strong>
                            </span>
                        </div>
                        <select name="kode_akun" x-model="kode_akun" required
                                class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-3 text-xs font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#C62828] focus:border-[#C62828]">
                            <optgroup label="{{ __('Pos Biaya & Beban Operasional (Kas Keluar)') }}">
                                @foreach($accounts->where('kategori', 'Beban') as $acc)
                                    <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                                @endforeach
                                @foreach($accounts->where('kategori', 'Kewajiban') as $acc)
                                    <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }} ({{ __('Kewajiban') }})</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="{{ __('Pos Penerimaan & Pendapatan (Kas Masuk)') }}">
                                @foreach($accounts->where('kategori', 'Pendapatan') as $acc)
                                    <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                                @endforeach
                                @foreach($accounts->where('kategori', 'Ekuitas') as $acc)
                                    <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }} ({{ __('Ekuitas/Modal') }})</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="{{ __('Pos Rekening Kas & Aset Lainnya') }}">
                                @foreach($accounts->whereIn('kategori', ['Aset Lancar', 'Aset Tetap']) as $acc)
                                    <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }} ({{ $acc->kategori }})</option>
                                @endforeach
                            </optgroup>
                        </select>

                        <!-- Info Chip Kode & Nama Akun Terpilih + Indikator Jurnal Debet / Kredit -->
                        <div class="mt-2.5 p-2.5 rounded-xl bg-slate-50 border border-[#E5E0D8] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-500 font-medium">{{ __('Akun Dipilih:') }}</span>
                                <span class="font-mono font-extrabold text-[#C62828] bg-white border border-red-200 px-2 py-0.5 rounded-md text-xs shadow-2xs" x-text="kode_akun"></span>
                                <span class="font-bold text-slate-800 line-clamp-1" x-text="getAccountName(kode_akun)"></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px] font-mono text-slate-700 bg-white px-2.5 py-1 rounded-md border border-slate-200 shadow-2xs shrink-0">
                                <span class="text-slate-400 font-sans text-[10px]">{{ __('Jurnal:') }}</span>
                                <span class="font-bold" :class="jenis_transaksi === 'masuk' ? 'text-emerald-700' : 'text-[#C62828]'"
                                      x-text="jenis_transaksi === 'masuk' ? ('[D: ' + rekening_kas + '] [K: ' + kode_akun + ']') : ('[D: ' + kode_akun + '] [K: ' + rekening_kas + ']')"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Nominal Transaksi & Chip Sat-Set Tambah Cepat -->
                    <div class="space-y-2">
                        <label class="block font-bold text-slate-800">
                            {{ __('4. Nominal Transaksi (Rp) *') }}
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">Rp</span>
                            <input type="number" id="nominal-input" name="nominal" x-model.number="nominal" required placeholder="0" min="1"
                                   class="w-full pl-12 pr-4 py-3 bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl text-lg font-mono font-extrabold text-[#C62828] focus:bg-white focus:ring-2 focus:ring-[#C62828] focus:border-[#C62828]">
                        </div>

                        <!-- Chip Nominal Cepat (Sat-Set Quick Amount) -->
                        <div class="flex items-center gap-1.5 flex-wrap pt-1">
                            <span class="text-[11px] text-slate-500 font-medium mr-1">{{ __('Tambah Cepat:') }}</span>
                            <button type="button" @click="addNominal(50000)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+50 rb</button>
                            <button type="button" @click="addNominal(100000)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+100 rb</button>
                            <button type="button" @click="addNominal(250000)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+250 rb</button>
                            <button type="button" @click="addNominal(500000)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+500 rb</button>
                            <button type="button" @click="addNominal(1000000)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+1 jt</button>
                            <button type="button" @click="clearNominal()" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-[#C62828] font-bold text-[11px] transition cursor-pointer">{{ __('Reset') }}</button>
                        </div>
                    </div>

                    <!-- Step 4: Tanggal & Nomor Bukti Nota -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-slate-700">{{ __('Tanggal Transaksi *') }}</label>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="setTanggal('{{ date('Y-m-d') }}')" class="text-[10px] text-[#C62828] hover:underline font-bold">{{ __('Hari Ini') }}</button>
                                    <span class="text-slate-300">|</span>
                                    <button type="button" @click="setTanggal('{{ date('Y-m-d', strtotime('-1 day')) }}')" class="text-[10px] text-slate-500 hover:underline">{{ __('Kemarin') }}</button>
                                </div>
                            </div>
                            <input type="date" name="tanggal" x-model="tanggal" required
                                   class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:bg-white focus:ring-[#C62828] focus:border-[#C62828]">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('Nomor Bukti Transaksi') }}</label>
                            <input type="text" name="no_bukti" x-model="no_bukti" required
                                   class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-mono font-bold text-slate-800 focus:bg-white focus:ring-[#C62828] focus:border-[#C62828]">
                        </div>
                    </div>

                    <!-- Step 5: Uraian Transaksi Kas -->
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Uraian Transaksi Kas *') }}</label>
                        <textarea name="keterangan" x-model="keterangan" required rows="2"
                                  placeholder="{{ __('Contoh: Pembelian ATK kantor BUMDesa...') }}"
                                  class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828] focus:border-[#C62828]"></textarea>
                    </div>

                    <!-- Step 6: Bukti Foto / Nota Fisik (Opsional) -->
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('Foto Bukti Nota (Opsional)') }}</label>
                        <input type="file" name="bukti_foto" accept="image/*"
                               class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#FFEBEE] file:text-[#C62828] hover:file:bg-red-100 cursor-pointer">
                    </div>

                    <!-- Step 7: Tombol Simpan -->
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full py-3.5 bg-[#C62828] hover:bg-[#9A1B1B] text-white font-extrabold rounded-xl text-sm shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer focus:ring-2 focus:ring-[#C62828]">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                            <span>{{ __('Simpan Transaksi Kas Pusat') }}</span>
                        </button>
                    </div>

                </form>
            </div>

        </div>

        <!-- Right Column: Live Preview & Riwayat Cepat -->
        <div class="xl:col-span-4 space-y-5">

            <!-- Live Ringkasan Transaksi yang Akan Dicatat -->
            <div class="bg-white p-5 rounded-2xl border border-[#E5E0D8] shadow-xs space-y-3.5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <i data-lucide="eye" class="w-4 h-4 text-[#C62828]"></i>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Ringkasan yang Akan Dicatat') }}</h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"
                          :class="jenis_transaksi === 'keluar' ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]'"
                          x-text="jenis_transaksi === 'keluar' ? '{{ __('Kas Keluar') }}' : '{{ __('Kas Masuk') }}'">
                    </span>
                </div>

                <div class="p-4 bg-[#FAF8F5] rounded-xl border border-[#E5E0D8] space-y-2.5 text-xs">
                    <div class="flex justify-between items-center text-slate-600">
                        <span>{{ __('Nominal:') }}</span>
                        <span class="font-mono font-extrabold text-base text-slate-900" x-text="'Rp ' + formatRupiah(nominal)"></span>
                    </div>
                    <div class="flex justify-between items-center text-slate-600">
                        <span>{{ __('Rekening Kas:') }}</span>
                        <div class="text-right">
                            <span class="font-mono font-bold text-slate-900" x-text="rekening_kas"></span>
                            <span class="text-slate-500 text-[11px] block font-medium" x-text="rekening_kas === '112' ? '{{ __('Rekening Bank BUMDesa') }}' : '{{ __('Kas Tunai') }}'"></span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-slate-600">
                        <span>{{ __('Kode Pos:') }}</span>
                        <div class="text-right">
                            <span class="font-mono font-extrabold text-[#C62828]" x-text="kode_akun"></span>
                            <span class="text-slate-700 text-[11px] block font-medium" x-text="getAccountName(kode_akun)"></span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-[#E5E0D8]">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-0.5">{{ __('Uraian:') }}</span>
                        <p class="font-medium text-slate-800 line-clamp-2" x-text="keterangan || '-'"></p>
                    </div>
                    <div class="pt-2 border-t border-[#E5E0D8]">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block mb-1.5">{{ __('Simulasi Jurnal Berpasangan:') }}</span>
                        <div class="bg-white p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] space-y-1.5 shadow-2xs">
                            <div class="flex justify-between text-slate-800">
                                <span class="font-bold text-emerald-700" x-text="jenis_transaksi === 'masuk' ? ('[D: ' + rekening_kas + '] ' + (rekening_kas === '112' ? 'Bank' : 'Kas')) : ('[D: ' + kode_akun + '] ' + getAccountName(kode_akun))"></span>
                                <span class="font-bold" x-text="'Rp ' + formatRupiah(nominal)"></span>
                            </div>
                            <div class="flex justify-between text-slate-600 pl-3">
                                <span class="font-medium text-[#C62828]" x-text="jenis_transaksi === 'masuk' ? ('[K: ' + kode_akun + '] ' + getAccountName(kode_akun)) : ('[K: ' + rekening_kas + '] ' + (rekening_kas === '112' ? 'Bank' : 'Kas'))"></span>
                                <span class="font-bold" x-text="'Rp ' + formatRupiah(nominal)"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center gap-2 text-[#15803D] text-[11px] font-semibold">
                    <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
                    <span>{{ __('Langsung disetujui dan otomatis masuk ke laporan keuangan resmi BUMDesa.') }}</span>
                </div>
            </div>

            <!-- Riwayat Transaksi Kas Pusat Terakhir (Dengan Fitur Salin Cepat) -->
            <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xs overflow-hidden">
                <div class="p-4 border-b border-[#E5E0D8] bg-[#FAF8F5] flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold text-slate-900">{{ __('Riwayat Kas Pusat Terakhir') }}</h3>
                        <p class="text-[10px] text-slate-500">{{ __('Dapat disalin, diubah, atau dihapus langsung') }}</p>
                    </div>
                    <a href="{{ route('transaksi.riwayat') }}" class="text-[11px] text-[#C62828] hover:underline font-bold flex items-center gap-1">
                        <span>{{ __('Buka Semua') }}</span>
                        <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs max-h-[460px] overflow-y-auto">
                    @forelse($recentTransactions as $tx)
                        <div class="p-3.5 hover:bg-slate-50/80 transition space-y-1.5 group">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5 font-mono text-[10px]">
                                    <span class="text-slate-400">{{ \Carbon\Carbon::parse($tx->tanggal)->format('d/m/Y') }}</span>
                                    <span class="text-slate-300">|</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold" title="{{ __('Rekening Kas') }}">{{ $tx->data_tambahan['rekening_kas'] ?? '111' }}</span>
                                    <span class="text-slate-400">➔</span>
                                    <span class="px-1.5 py-0.5 rounded bg-red-50 text-[#C62828] font-bold" title="{{ __('Kode Pos') }}">{{ $tx->kode_akun }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $tx->jenis_transaksi === 'masuk' ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">
                                    {{ $tx->jenis_transaksi === 'masuk' ? __('Masuk') : __('Keluar') }}
                                </span>
                            </div>
                            
                            <p class="font-semibold text-slate-800 line-clamp-1">{{ $tx->keterangan }}</p>
                            
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-mono font-bold {{ $tx->jenis_transaksi === 'masuk' ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                                    {{ $tx->jenis_transaksi === 'masuk' ? '+' : '-' }} Rp {{ number_format($tx->nominal, 0, ',', '.') }}
                                </span>

                                <div class="flex items-center gap-1">
                                    <!-- Tombol Salin Cepat ke Form -->
                                    <button type="button" 
                                            @click="copyFromHistory(@json($tx))"
                                            title="{{ __('Salin ke formulir') }}"
                                            class="px-2 py-1 bg-white hover:bg-slate-100 text-slate-700 hover:text-[#C62828] border border-[#E5E0D8] rounded-lg text-[10px] font-bold flex items-center gap-1 transition shadow-2xs cursor-pointer">
                                        <i data-lucide="copy" class="w-3 h-3"></i>
                                        <span>{{ __('Salin') }}</span>
                                    </button>

                                    <!-- Tombol Ubah Cepat -->
                                    <button type="button" 
                                            @click="openEditModal(@json($tx))"
                                            title="{{ __('Ubah transaksi ini') }}"
                                            class="p-1 bg-white hover:bg-blue-50 text-slate-600 hover:text-blue-700 border border-[#E5E0D8] rounded-lg text-[10px] transition shadow-2xs cursor-pointer">
                                        <i data-lucide="edit-3" class="w-3 h-3"></i>
                                    </button>

                                    <!-- Tombol Hapus Cepat -->
                                    <button type="button" 
                                            @click="openDeleteModal(@json($tx))"
                                            title="{{ __('Hapus transaksi ini') }}"
                                            class="p-1 bg-white hover:bg-red-50 text-slate-600 hover:text-[#C62828] border border-[#E5E0D8] rounded-lg text-[10px] transition shadow-2xs cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3 h-3"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 text-xs italic">{{ __('Belum ada transaksi kas yang dicatat.') }}</div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL EDIT TRANSAKSI CEPAT -->
    <div x-show="showEditModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         @keydown.escape.window="showEditModal = false">
        
        <div class="bg-white rounded-2xl border border-[#E5E0D8] shadow-xl max-w-lg w-full overflow-hidden text-xs"
             @click.away="showEditModal = false">
            
            <div class="p-4 sm:p-5 border-b border-[#E5E0D8] bg-[#FAF8F5] flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="edit-3" class="w-4 h-4 text-[#C62828]"></i>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Ubah Data Transaksi Kas') }}</h3>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('/transaksi') }}/' + editForm.id" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                @method('PUT')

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

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Pos Anggaran / Kode Akun *') }}</label>
                    <select name="kode_akun" x-model="editForm.kode_akun" required
                            class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs font-semibold focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                        <optgroup label="{{ __('Pos Biaya & Operasional') }}">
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

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Nominal Transaksi (Rp) *') }}</label>
                    <input type="number" name="nominal" x-model.number="editForm.nominal" required min="1"
                           class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-sm font-mono font-extrabold text-[#C62828] focus:bg-white focus:ring-2 focus:ring-[#C62828]">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">{{ __('Uraian Transaksi *') }}</label>
                    <textarea name="keterangan" x-model="editForm.keterangan" required rows="2"
                              class="w-full bg-[#FAF8F5] border border-[#E5E0D8] rounded-xl p-2.5 text-xs focus:bg-white focus:ring-2 focus:ring-[#C62828]"></textarea>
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

    <!-- MODAL HAPUS TRANSAKSI CEPAT -->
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

                <p class="text-[11px] text-slate-500 italic">
                    {{ __('Jurnal umum dan perhitungan saldo kas terkait akan otomatis dibatalkan.') }}
                </p>
            </div>

            <form :action="'{{ url('/transaksi') }}/' + deleteItem?.id_transaksi" method="POST" class="p-4 border-t border-[#E5E0D8] bg-[#FAF8F5] flex justify-end gap-2">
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

@endsection

@push('scripts')
<script>
function umumSatSetApp() {
    const today = '{{ date('Y-m-d') }}';
    const rand = Math.floor(10 + Math.random() * 90);
    const coaMap = @json($accounts->pluck('nama_akun', 'kode_akun'));

    return {
        jenis_transaksi: 'keluar',
        rekening_kas: '111',
        kode_akun: '512',
        nominal: 0,
        tanggal: today,
        no_bukti: `K-PST-{{ date('dmy') }}-${rand}`,
        keterangan: 'Pembelian ATK dan Perlengkapan Kantor BUMDesa',

        presets: [
            { label: 'ATK & Kantor', jenis: 'keluar', rekening: '111', akun: '512', ket: 'Pembelian ATK dan Perlengkapan Kantor BUMDesa' },
            { label: 'Listrik & Operasional', jenis: 'keluar', rekening: '111', akun: '512', ket: 'Pembayaran Tagihan Listrik dan Komunikasi Kantor' },
            { label: 'Konsumsi Rapat', jenis: 'keluar', rekening: '111', akun: '512', ket: 'Biaya Konsumsi Rapat Koordinasi BUMDesa' },
            { label: 'Transport & BBM', jenis: 'keluar', rekening: '111', akun: '512', ket: 'Transport dan BBM Operasional Dinas BUMDesa' },
            { label: 'Admin & Pajak Bank', jenis: 'keluar', rekening: '112', akun: '513', ket: 'Biaya Administrasi dan Pajak Bank BUMDesa' },
            { label: 'Bunga Bank', jenis: 'masuk', rekening: '112', akun: '413', ket: 'Penerimaan Pendapatan Bunga Bank BUMDesa' },
            { label: 'Setoran Unit Wifi', jenis: 'masuk', rekening: '111', akun: '417', ket: 'Penerimaan Setoran Hasil Usaha Unit Wifi' },
            { label: 'Setoran Unit USP', jenis: 'masuk', rekening: '111', akun: '414', ket: 'Penerimaan Setoran Hasil Usaha Unit Simpan Pinjam USP' },
            { label: 'Setoran Unit Kebun', jenis: 'masuk', rekening: '111', akun: '415', ket: 'Penerimaan Setoran Hasil Usaha Unit Kebun Nanas' },
            { label: 'Honor Pengurus', jenis: 'keluar', rekening: '111', akun: '519', ket: 'Penyaluran Honor dan Insentif Pengurus BUMDesa' },
        ],

        applyPreset(p) {
            this.jenis_transaksi = p.jenis;
            this.rekening_kas = p.rekening;
            this.kode_akun = p.akun;
            this.keterangan = p.ket;
            this.updateNoBukti();
            this.$nextTick(() => {
                const el = document.getElementById('nominal-input');
                if (el) {
                    el.focus();
                    el.select();
                }
            });
        },

        setJenis(val) {
            this.jenis_transaksi = val;
            if (val === 'keluar') {
                if (!['511', '512', '513', '516', '517', '519', '520'].includes(this.kode_akun)) {
                    this.kode_akun = '512';
                }
            } else {
                if (!['411', '412', '413', '414', '415', '416', '417', '311'].includes(this.kode_akun)) {
                    this.kode_akun = '413';
                }
            }
            this.updateNoBukti();
        },

        addNominal(amount) {
            this.nominal = (Number(this.nominal) || 0) + amount;
        },

        clearNominal() {
            this.nominal = 0;
        },

        setTanggal(val) {
            this.tanggal = val;
        },

        updateNoBukti() {
            const prefix = this.jenis_transaksi === 'masuk' 
                ? (this.rekening_kas === '112' ? 'M-BANK' : 'M-PST')
                : (this.rekening_kas === '112' ? 'K-BANK' : 'K-PST');
            const rand = Math.floor(10 + Math.random() * 90);
            this.no_bukti = `${prefix}-{{ date('dmy') }}-${rand}`;
        },

        copyFromHistory(item) {
            this.jenis_transaksi = item.jenis_transaksi;
            this.kode_akun = item.kode_akun;
            this.nominal = Number(item.nominal) || 0;
            this.keterangan = item.keterangan;
            if (item.data_tambahan && item.data_tambahan.rekening_kas) {
                this.rekening_kas = item.data_tambahan.rekening_kas;
            }
            this.updateNoBukti();
            if (window.BumdesAlert) {
                window.BumdesAlert.toastSuccess('Data transaksi disalin ke form!');
            }
            this.$nextTick(() => {
                const el = document.getElementById('nominal-input');
                if (el) {
                    el.focus();
                    el.select();
                }
            });
        },

        showEditModal: false,
        showDeleteModal: false,
        deleteItem: null,
        editForm: {
            id: null,
            tanggal: '',
            no_bukti: '',
            jenis_transaksi: 'keluar',
            rekening_kas: '111',
            kode_akun: '512',
            nominal: 0,
            keterangan: ''
        },

        openEditModal(tx) {
            this.editForm = {
                id: tx.id_transaksi,
                tanggal: tx.tanggal ? tx.tanggal.substring(0, 10) : '',
                no_bukti: tx.data_tambahan?.no_bukti || ('TX-' + tx.id_transaksi),
                jenis_transaksi: tx.jenis_transaksi || 'keluar',
                rekening_kas: tx.data_tambahan?.rekening_kas || '111',
                kode_akun: tx.kode_akun || '512',
                nominal: Number(tx.nominal) || 0,
                keterangan: tx.keterangan || ''
            };
            this.showEditModal = true;
            this.$nextTick(() => {
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        },

        openDeleteModal(tx) {
            this.deleteItem = tx;
            this.showDeleteModal = true;
            this.$nextTick(() => {
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        },

        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID').format(num || 0);
        },

        getAccountName(code) {
            return coaMap[code] || code || '-';
        }
    };
}
</script>
@endpush