@extends('layouts.app')

@section('title', __('Kas & Memorial Pusat - BJFin BUMDesa'))

@section('header_title', __('Pencatatan Kas & Memorial Pusat'))

@section('content')

<div class="space-y-6" x-data="umumGuidedApp()">

    <!-- Header Ringkasan Saldo Kas Tunai & Rekening Bank -->
    <div class="rounded-xl bg-[#991B1B] p-5 sm:p-6 text-white border border-[#7F1D1D] shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5">
                <div class="w-11 h-11 bg-white rounded-lg border-2 border-amber-400 flex items-center justify-center shrink-0 text-[#991B1B]">
                    <i data-lucide="book-open" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold tracking-tight text-white">{{ __('Buku Kas & Memorial Kantor Pusat BUMDesa') }}</h2>
                    <p class="text-xs text-red-100 mt-0.5">
                        {{ __('Pilih kegiatan sehari-hari di bawah ini. Sistem otomatis menempatkannya ke Buku Kas Tunai atau Buku Memorial sesuai format laporan kecamatan.') }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 shrink-0">
                <div class="px-3.5 py-2.5 rounded-lg bg-[#7F1D1D] border border-white/20 text-xs text-white flex items-center gap-2.5">
                    <i data-lucide="wallet" class="w-4 h-4 text-amber-300 shrink-0"></i>
                    <div>
                        <span class="text-[11px] text-red-100 block leading-tight font-medium">111 - {{ __('Kas Tunai di Tangan') }}</span>
                        <span class="font-mono font-bold text-sm tabular-nums">Rp {{ number_format($saldoKasTunai, 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="px-3.5 py-2.5 rounded-lg bg-[#7F1D1D] border border-white/20 text-xs text-white flex items-center gap-2.5">
                    <i data-lucide="landmark" class="w-4 h-4 text-emerald-300 shrink-0"></i>
                    <div>
                        <span class="text-[11px] text-red-100 block leading-tight font-medium">112 - {{ __('Rekening Bank BUMDesa') }}</span>
                        <span class="font-mono font-bold text-sm tabular-nums">Rp {{ number_format($saldoBank, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pesan Kesalahan Validasi (Error State) -->
    @if($errors->any())
        <div role="alert" class="rounded-lg bg-[#FEE2E2] border border-[#F87171] p-4 text-xs text-[#991B1B] space-y-1.5">
            <div class="flex items-center gap-2 font-bold text-sm">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span>{{ __('Data belum dapat disimpan. Mohon periksa kembali isian berikut:') }}</span>
            </div>
            <ul class="list-disc pl-6 space-y-0.5 font-medium">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Grid Utama: Form Panduan (Kiri) & Pratinjau + Riwayat (Kanan) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">

        <!-- Kolom Kiri: Form Panduan Kegiatan -->
        <div class="xl:col-span-8 space-y-5">
            <div class="bg-white rounded-xl border border-[#CBD5E1] shadow-2xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-[#E2E8F0] bg-[#F8FAFC] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('Formulir Pencatatan Bendahara Umum') }}</h3>
                        <p class="text-xs text-slate-600 mt-0.5">{{ __('Cukup pilih kegiatan, masukkan jumlah rupiah, lalu simpan.') }}</p>
                    </div>
                    <button type="button"
                            @click="toggleManualMode()"
                            class="min-h-[40px] px-3 py-1.5 rounded-lg border border-[#CBD5E1] bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                        <span x-text="manualMode ? '{{ __('Kembali ke Mode Panduan Mudah') }}' : '{{ __('Pilih Kode Akun Manual') }}'"></span>
                    </button>
                </div>

                <form method="POST"
                      action="{{ route('transaksi.umum-store') }}"
                      enctype="multipart/form-data"
                      @submit="handleFormSubmit($event)"
                      class="p-4 sm:p-6 space-y-6 text-xs">
                    @csrf
                    <input type="hidden" name="id_unit" value="{{ $pusatUnit?->id_unit ?? 1 }}">
                    <input type="hidden" name="jenis_transaksi" :value="jenis_transaksi">
                    <input type="hidden" name="rekening_kas" :value="rekening_kas">
                    <input type="hidden" name="tipe_buku" :value="tipe_buku">
                    <input type="hidden" name="sub_memorial" :value="sub_memorial">
                    <input type="hidden" name="kegiatan_kode" :value="selectedActivityKey">
                    <input type="hidden" name="kode_akun" :value="kode_akun">
                    <input type="hidden" name="akun_debit" :value="akun_debit">
                    <input type="hidden" name="akun_kredit" :value="akun_kredit">
                    <input type="hidden" name="nominal" :value="computedNominal">

                    <!-- LANGKAH 1: Kelompok Kegiatan Utama -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-900">
                            1. {{ __('Apa jenis transaksi yang ingin dicatat?') }}
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            <button type="button"
                                    @click="selectGroup('masuk')"
                                    :class="activeGroup === 'masuk' ? 'bg-[#15803D] text-white border-[#15803D] font-bold shadow-2xs' : 'bg-white text-slate-800 border-[#CBD5E1] hover:bg-slate-50 font-semibold'"
                                    class="min-h-[48px] px-3.5 py-2.5 rounded-lg border text-left flex items-center gap-2.5 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                <i data-lucide="arrow-down-left" class="w-4 h-4 shrink-0"></i>
                                <div>
                                    <span class="block text-xs leading-tight">{{ __('Uang Masuk') }}</span>
                                    <span class="block text-[11px] font-normal" :class="activeGroup === 'masuk' ? 'text-emerald-100' : 'text-slate-600'">{{ __('Modal, setoran, bunga') }}</span>
                                </div>
                            </button>

                            <button type="button"
                                    @click="selectGroup('keluar')"
                                    :class="activeGroup === 'keluar' ? 'bg-[#B91C1C] text-white border-[#B91C1C] font-bold shadow-2xs' : 'bg-white text-slate-800 border-[#CBD5E1] hover:bg-slate-50 font-semibold'"
                                    class="min-h-[48px] px-3.5 py-2.5 rounded-lg border text-left flex items-center gap-2.5 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                <i data-lucide="arrow-up-right" class="w-4 h-4 shrink-0"></i>
                                <div>
                                    <span class="block text-xs leading-tight">{{ __('Uang Keluar') }}</span>
                                    <span class="block text-[11px] font-normal" :class="activeGroup === 'keluar' ? 'text-red-100' : 'text-slate-600'">{{ __('Belanja, modal unit, gaji') }}</span>
                                </div>
                            </button>

                            <button type="button"
                                    @click="selectGroup('pindah')"
                                    :class="activeGroup === 'pindah' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold shadow-2xs' : 'bg-white text-slate-800 border-[#CBD5E1] hover:bg-slate-50 font-semibold'"
                                    class="min-h-[48px] px-3.5 py-2.5 rounded-lg border text-left flex items-center gap-2.5 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                <i data-lucide="arrow-left-right" class="w-4 h-4 shrink-0"></i>
                                <div>
                                    <span class="block text-xs leading-tight">{{ __('Pindah Kas & Bank') }}</span>
                                    <span class="block text-[11px] font-normal" :class="activeGroup === 'pindah' ? 'text-slate-200' : 'text-slate-600'">{{ __('Tarik / setor tunai bank') }}</span>
                                </div>
                            </button>

                            <button type="button"
                                    @click="selectGroup('memorial')"
                                    :class="activeGroup === 'memorial' ? 'bg-[#805600] text-white border-[#805600] font-bold shadow-2xs' : 'bg-white text-slate-800 border-[#CBD5E1] hover:bg-slate-50 font-semibold'"
                                    class="min-h-[48px] px-3.5 py-2.5 rounded-lg border text-left flex items-center gap-2.5 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                <i data-lucide="file-spreadsheet" class="w-4 h-4 shrink-0"></i>
                                <div>
                                    <span class="block text-xs leading-tight">{{ __('Penyesuaian Akhir') }}</span>
                                    <span class="block text-[11px] font-normal" :class="activeGroup === 'memorial' ? 'text-amber-100' : 'text-slate-600'">{{ __('Penyusutan & bagi SHU') }}</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- LANGKAH 2A: Pilihan Kegiatan Bahasa Sehari-hari (Mode Panduan) -->
                    <div x-show="!manualMode" class="space-y-3">
                        <label class="block text-xs font-bold text-slate-900">
                            2. {{ __('Pilih rincian kegiatan') }}
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="act in filteredActivities" :key="act.key">
                                <button type="button"
                                        @click="selectActivity(act)"
                                        :class="selectedActivityKey === act.key ? 'border-2 border-[#B91C1C] bg-[#FEF2F2] text-slate-900' : 'border border-[#CBD5E1] bg-white hover:bg-[#F8FAFC] text-slate-800'"
                                        class="min-h-[56px] p-3 rounded-lg text-left flex flex-col justify-between gap-1 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                    <div class="flex items-start justify-between gap-2 w-full">
                                        <span class="font-bold text-xs leading-snug" x-text="act.title"></span>
                                        <span class="font-mono text-[11px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 shrink-0" x-text="act.badgeCode"></span>
                                    </div>
                                    <span class="text-[11px] text-slate-600 leading-snug" x-text="act.desc"></span>
                                </button>
                            </template>
                        </div>

                        <!-- Sub-pilihan khusus bila kegiatan membutuhkan rincian Unit Usaha -->
                        <div x-show="selectedActivityKey === 'setoran_unit'" x-cloak class="p-3.5 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-2">
                            <label class="block font-bold text-slate-800">{{ __('Setoran berasal dari unit usaha mana?') }}</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button type="button" @click="setSetoranUnit('414', 'USP', 'Penerimaan Setoran Hasil Usaha Unit Simpan Pinjam (USP)')"
                                        :class="kode_akun === '414' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold' : 'bg-white text-slate-800 border-[#CBD5E1] font-semibold'"
                                        class="min-h-[44px] px-3 py-2 rounded-lg border text-xs cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                    USP (414)
                                </button>
                                <button type="button" @click="setSetoranUnit('417', 'WIFI', 'Penerimaan Setoran Hasil Usaha Unit Jasa Wifi')"
                                        :class="kode_akun === '417' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold' : 'bg-white text-slate-800 border-[#CBD5E1] font-semibold'"
                                        class="min-h-[44px] px-3 py-2 rounded-lg border text-xs cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                    WiFi / Jasa (417)
                                </button>
                                <button type="button" @click="setSetoranUnit('415', 'KEBUN', 'Penerimaan Setoran Hasil Usaha Unit Pertanian / Kebun')"
                                        :class="kode_akun === '415' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold' : 'bg-white text-slate-800 border-[#CBD5E1] font-semibold'"
                                        class="min-h-[44px] px-3 py-2 rounded-lg border text-xs cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                    Pertanian / Kebun (415)
                                </button>
                                <button type="button" @click="setSetoranUnit('416', 'SEWA', 'Penerimaan Setoran Hasil Usaha Unit Penyewaan')"
                                        :class="kode_akun === '416' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold' : 'bg-white text-slate-800 border-[#CBD5E1] font-semibold'"
                                        class="min-h-[44px] px-3 py-2 rounded-lg border text-xs cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                    Penyewaan (416)
                                </button>
                            </div>
                        </div>

                        <!-- Sub-pilihan Unit Tujuan saat Salurkan Modal ke Unit (113) -->
                        <div x-show="kode_akun === '113' && tipe_buku !== 'memorial'" x-cloak class="p-3.5 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-2">
                            <label for="unit_tujuan_select" class="block font-bold text-slate-800">{{ __('Modal ini disalurkan ke unit usaha mana? (Otomatis mengisi sheet MODAL KE UNIT USAHA)') }}</label>
                            <select id="unit_tujuan_select" name="unit_tujuan" x-model="unit_tujuan" @change="syncModalUnitNote()"
                                    class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 focus:border-[#B91C1C] focus:ring-2 focus:ring-[#B91C1C]">
                                <option value="USP">Unit Simpan Pinjam (USP)</option>
                                <option value="WIFI">Unit Pelayanan Jasa / WiFi</option>
                                <option value="KEBUN">Unit Perkebunan / Pertanian</option>
                            </select>
                        </div>

                        <!-- Sub-pilihan Sumber Penyertaan Modal (311 / 312) -->
                        <div x-show="selectedActivityKey === 'modal_desa'" x-cloak class="p-3.5 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-2">
                            <label for="sumber_modal_select" class="block font-bold text-slate-800">{{ __('Asal dana penyertaan modal') }}</label>
                            <select id="sumber_modal_select" name="sumber_modal" x-model="sumber_modal" @change="syncSumberModal()"
                                    class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 focus:border-[#B91C1C] focus:ring-2 focus:ring-[#B91C1C]">
                                <option value="desa">311 - Penyertaan Modal APBDes / Desa</option>
                                <option value="bkk">311 - Bantuan Keuangan Khusus / BKK</option>
                                <option value="pihak_lain">312 - Penyertaan Modal Provinsi / Pihak Lain</option>
                            </select>
                        </div>

                        <!-- Sub-pilihan Insentif Pengelola Unit (521..524) -->
                        <div x-show="selectedActivityKey === 'insentif_unit'" x-cloak class="p-3.5 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-2">
                            <label for="insentif_unit_select" class="block font-bold text-slate-800">{{ __('Pilih unit penerima insentif') }}</label>
                            <select id="insentif_unit_select" x-model="kode_akun" @change="syncInsentifUnitNote()"
                                    class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 focus:border-[#B91C1C] focus:ring-2 focus:ring-[#B91C1C]">
                                <option value="521">521 - Insentif USP</option>
                                <option value="522">522 - Insentif Pelayanan Jasa</option>
                                <option value="523">523 - Insentif Pertanian</option>
                                <option value="524">524 - Insentif Penyewaan</option>
                            </select>
                        </div>

                        <!-- Sub-pilihan Beli Inventaris (117 -> otomatis masuk sheet INV) -->
                        <div x-show="kode_akun === '117'" x-cloak class="p-3.5 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="jumlah_unit_input" class="block font-bold text-slate-800 mb-1">{{ __('Jumlah Barang (Unit)') }}</label>
                                <input id="jumlah_unit_input" type="number" name="jumlah_unit" x-model.number="jumlah_unit" min="1"
                                       class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-900 focus:border-[#B91C1C] focus:ring-2 focus:ring-[#B91C1C]">
                            </div>
                            <div>
                                <label for="umur_ekonomis_input" class="block font-bold text-slate-800 mb-1">{{ __('Perkiraan Masa Pakai (Bulan)') }}</label>
                                <input id="umur_ekonomis_input" type="number" name="umur_ekonomis" x-model.number="umur_ekonomis" min="1"
                                       class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-900 focus:border-[#B91C1C] focus:ring-2 focus:ring-[#B91C1C]">
                                <span class="text-[11px] text-slate-600 block mt-1">{{ __('Contoh: 48 bulan (4 tahun) untuk komputer/alat kantor.') }}</span>
                            </div>
                        </div>

                        <!-- Contoh cepat uraian belanja operasional kantor -->
                        <div x-show="selectedActivityKey === 'belanja_kantor'" x-cloak class="flex items-center gap-2 flex-wrap pt-0.5">
                            <span class="text-[11px] font-semibold text-slate-700">{{ __('Contoh cepat:') }}</span>
                            <button type="button" @click="setQuickNote('Pembelian ATK dan Perlengkapan Kantor BUMDesa')" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-[11px] cursor-pointer">ATK Kantor</button>
                            <button type="button" @click="setQuickNote('Pembayaran Listrik dan Operasional Kantor BUMDesa')" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-[11px] cursor-pointer">Listrik & Kantor</button>
                            <button type="button" @click="setQuickNote('Biaya Konsumsi Rapat Koordinasi BUMDesa')" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-[11px] cursor-pointer">Konsumsi Rapat</button>
                            <button type="button" @click="setQuickNote('Biaya Transport dan Perjalanan Dinas Pengurus BUMDesa')" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-[11px] cursor-pointer">Transport Dinas</button>
                        </div>

                        <!-- Sub-pilihan Penerimaan / Pengeluaran Lainnya -->
                        <div x-show="selectedActivityKey === 'masuk_lain' || selectedActivityKey === 'keluar_lain'"
                            x-cloak
                            class="p-3.5 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-2">

                            <label for="sub_lain_select" class="block font-bold text-slate-800">
                                Pilih kategori rincian
                            </label>

                            <select id="sub_lain_select"
                                    x-model="kode_akun"
                                    class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900">

                                <template x-if="selectedActivityKey === 'masuk_lain'">
                                    <optgroup label="Pendapatan dan Penerimaan">
                                        <option value="411">411 - Pendapatan Penyertaan Modal untuk Operasional</option>
                                        <option value="412">412 - Pendapatan Tak Terduga</option>
                                        <option value="413">413 - Bunga Bank</option>
                                        <option value="418">418 - Pendapatan dari Unit Usaha</option>
                                        <option value="213">213 - Titipan</option>
                                        <option value="215">215 - Utang Usaha</option>
                                    </optgroup>
                                </template>

                                <template x-if="selectedActivityKey === 'keluar_lain'">
                                    <optgroup label="Pengeluaran dan Pelunasan Kewajiban">
                                        <option value="511">511 - Pengeluaran Tak Terduga</option>
                                        <option value="517">517 - Pengeluaran untuk Operasional Unit</option>
                                        <option value="518">518 - Pengeluaran untuk Gebyar/Cadangan Biaya Unit</option>
                                        <option value="520">520 - Pajak PPh 21/Pendapatan</option>
                                        <option value="525">525 - Pajak & Administrasi Bank Unit Usaha</option>
                                        <option value="215">215 - Utang Usaha</option>
                                        <option value="216">216 - Utang Pajak</option>
                                        <option value="213">213 - Titipan</option>
                                    </optgroup>
                                </template>
                            </select>
                        </div>
                    </div>

                    <!-- LANGKAH 2B: Mode Pilih Kode Akun Manual (Untuk Pengguna Mahir) -->
                    <div x-show="manualMode" x-cloak class="p-4 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-3">
                        <div class="flex items-center justify-between">
                            <label for="manual_coa_select" class="block font-bold text-slate-900">
                                2. {{ __('Pilih Kode Akun Pembukuan (Mode Manual)') }}
                            </label>
                            <span class="font-mono text-xs font-bold text-[#B91C1C]" x-text="tipe_buku === 'memorial' ? (akun_debit + ' / ' + akun_kredit) : kode_akun"></span>
                        </div>

                        <template x-if="tipe_buku !== 'memorial'">
                            <select id="manual_coa_select" x-model="kode_akun"
                                    class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 focus:border-[#B91C1C] focus:ring-2 focus:ring-[#B91C1C]">

                                <optgroup label="Pendapatan (4xx)">
                                    @foreach($accounts->where('kategori', 'Pendapatan') as $acc)
                                        <option value="{{ $acc->kode_akun }}">
                                            {{ $acc->kode_akun }} - {{ $acc->nama_akun }}
                                        </option>
                                    @endforeach
                                </optgroup>

                                <optgroup label="Pengeluaran (5xx)">
                                    @foreach($accounts->where('kategori', 'Pengeluaran') as $acc)
                                        <option value="{{ $acc->kode_akun }}">
                                            {{ $acc->kode_akun }} - {{ $acc->nama_akun }}
                                        </option>
                                    @endforeach
                                </optgroup>

                                <optgroup label="Modal (3xx)">
                                    @foreach($accounts->where('kategori', 'Modal') as $acc)
                                        <option value="{{ $acc->kode_akun }}">
                                            {{ $acc->kode_akun }} - {{ $acc->nama_akun }}
                                        </option>
                                    @endforeach
                                </optgroup>

                                <optgroup label="Hutang (2xx)">
                                    @foreach($accounts->where('kategori', 'Hutang') as $acc)
                                        <option value="{{ $acc->kode_akun }}">
                                            {{ $acc->kode_akun }} - {{ $acc->nama_akun }}
                                        </option>
                                    @endforeach
                                </optgroup>

                                <optgroup label="Aktiva (1xx)">
                                    @foreach($accounts->where('kategori', 'Aktiva') as $acc)
                                        <option value="{{ $acc->kode_akun }}">
                                            {{ $acc->kode_akun }} - {{ $acc->nama_akun }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </template>

                        <template x-if="tipe_buku === 'memorial'">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">{{ __('Akun di Sisi Debit') }}</label>
                                    <select x-model="akun_debit" @change="sub_memorial = 'custom'"
                                            class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900">
                                        @foreach($accounts->whereNotIn('kode_akun', ['111']) as $acc)
                                            <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">{{ __('Akun di Sisi Kredit') }}</label>
                                    <select x-model="akun_kredit" @change="sub_memorial = 'custom'"
                                            class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900">
                                        @foreach($accounts->whereNotIn('kode_akun', ['111']) as $acc)
                                            <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- LANGKAH 3: Pilihan Uang Tunai (111) vs Rekening Bank (112) -->
                    <div x-show="canChooseCashOrBank" class="space-y-2">
                        <label class="block text-xs font-bold text-slate-900">
                            3. {{ __('Uang ini lewat Kas Tunai atau Rekening Bank?') }}
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button type="button"
                                    @click="setRekening('111')"
                                    :class="rekening_kas === '111' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold' : 'bg-white text-slate-800 border-[#CBD5E1] hover:bg-slate-50 font-semibold'"
                                    class="min-h-[50px] px-4 py-2.5 rounded-lg border flex items-center justify-between gap-2 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                <div class="flex items-center gap-2.5 text-left">
                                    <i data-lucide="wallet" class="w-4 h-4 shrink-0"></i>
                                    <div>
                                        <span class="block text-xs">{{ __('Kas Tunai Kantor') }}</span>
                                        <span class="block text-[11px] font-normal" :class="rekening_kas === '111' ? 'text-slate-200' : 'text-slate-600'">
                                            {{ __('Masuk Buku Kas BUMDesa') }}
                                        </span>
                                    </div>
                                </div>
                                <span class="font-mono text-xs px-2 py-0.5 rounded font-bold"
                                      :class="rekening_kas === '111' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-800'">111</span>
                            </button>

                            <button type="button"
                                    @click="setRekening('112')"
                                    :class="rekening_kas === '112' ? 'bg-[#0F172A] text-white border-[#0F172A] font-bold' : 'bg-white text-slate-800 border-[#CBD5E1] hover:bg-slate-50 font-semibold'"
                                    class="min-h-[50px] px-4 py-2.5 rounded-lg border flex items-center justify-between gap-2 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                                <div class="flex items-center gap-2.5 text-left">
                                    <i data-lucide="landmark" class="w-4 h-4 shrink-0"></i>
                                    <div>
                                        <span class="block text-xs">{{ __('Rekening Bank') }}</span>
                                        <span class="block text-[11px] font-normal" :class="rekening_kas === '112' ? 'text-slate-200' : 'text-slate-600'">
                                            {{ __('Masuk Buku Memorial Bank') }}
                                        </span>
                                    </div>
                                </div>
                                <span class="font-mono text-xs px-2 py-0.5 rounded font-bold"
                                      :class="rekening_kas === '112' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-800'">112</span>
                            </button>
                        </div>
                    </div>

                    <!-- Info Otomatis bila Sumber Rekening Sudah Dikunci Kegiatan -->
                    <div x-show="!canChooseCashOrBank" x-cloak class="p-3 rounded-lg bg-[#F1F5F9] border border-[#CBD5E1] flex items-center gap-2.5 text-slate-800">
                        <i data-lucide="info" class="w-4 h-4 text-slate-700 shrink-0"></i>
                        <span class="text-xs font-medium" x-text="lockedSourceExplanation"></span>
                    </div>

                    <!-- LANGKAH 4A: Input Nominal Standar (dengan Pemisah Titik Ribuan Otomatis) -->
                    <div x-show="sub_memorial !== 'pembagian_shu'" class="space-y-2">
                        <label for="nominal-display" class="block text-xs font-bold text-slate-900">
                            <span x-text="canChooseCashOrBank ? '4. ' : '3. '"></span>{{ __('Berapa jumlah rupiahnya?') }}
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-700 font-bold text-sm">Rp</span>
                            <input type="text"
                                   id="nominal-display"
                                   inputmode="numeric"
                                   autocomplete="off"
                                   :value="nominalFormatted"
                                   @input="onNominalInput($event)"
                                   placeholder="0"
                                   class="w-full min-h-[50px] pl-12 pr-4 py-3 bg-white border border-[#CBD5E1] rounded-lg text-lg font-mono font-extrabold text-slate-900 tabular-nums focus:ring-2 focus:ring-[#B91C1C] focus:border-[#B91C1C]">
                        </div>

                        <!-- Terbilang Otomatis untuk Mencegah Salah Ketik Nol -->
                        <p class="text-xs font-semibold text-slate-700" x-show="computedNominal > 0" x-cloak>
                            {{ __('Terbilang:') }} <span class="text-[#991B1B]" x-text="terbilangRupiah(computedNominal)"></span>
                        </p>

                        <!-- Tombol Tambah Cepat Nominal -->
                        <div class="flex items-center gap-2 flex-wrap pt-0.5">
                            <span class="text-[11px] text-slate-700 font-semibold">{{ __('Tambah cepat:') }}</span>
                            <button type="button" @click="addNominal(50000)" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+50.000</button>
                            <button type="button" @click="addNominal(100000)" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+100.000</button>
                            <button type="button" @click="addNominal(500000)" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+500.000</button>
                            <button type="button" @click="addNominal(1000000)" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+1.000.000</button>
                            <button type="button" @click="addNominal(10000000)" class="min-h-[36px] px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-mono font-bold text-[11px] transition cursor-pointer">+10.000.000</button>
                            <button type="button" @click="clearNominal()" class="min-h-[36px] px-2.5 py-1 rounded bg-[#FEE2E2] hover:bg-red-200 text-[#991B1B] font-bold text-[11px] transition cursor-pointer">{{ __('Kosongkan') }}</button>
                        </div>

                        <!-- Peringatan Saldo Tidak Cukup -->
                        <div x-show="insufficientBalanceWarning !== ''" x-cloak role="status"
                             class="p-3 rounded-lg bg-[#FEF9C3] border border-[#FDE047] text-[#854D0E] flex items-start gap-2.5">
                            <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                            <span class="text-xs font-semibold leading-snug" x-text="insufficientBalanceWarning"></span>
                        </div>
                    </div>

                    <!-- LANGKAH 4B: Input Khusus Pembagian SHU / Laba (315 ke 214, 314, 218) -->
                    <div x-show="sub_memorial === 'pembagian_shu'" x-cloak class="p-4 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] space-y-3">
                        <p class="font-bold text-slate-900">{{ __('Isi nilai pembagian SHU (boleh diisi sebagian atau ketiganya):') }}</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="shu_pades_input" class="block font-semibold text-slate-800 mb-1">214 - {{ __('Bagian PADes (Rp)') }}</label>
                                <input id="shu_pades_input" type="number" name="shu_pades" x-model.number="shu_pades" min="0"
                                       class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-900">
                            </div>
                            <div>
                                <label for="shu_modal_input" class="block font-semibold text-slate-800 mb-1">314 - {{ __('Modal dari Laba (Rp)') }}</label>
                                <input id="shu_modal_input" type="number" name="shu_modal_laba" x-model.number="shu_modal_laba" min="0"
                                       class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-900">
                            </div>
                            <div>
                                <label for="shu_tunjangan_input" class="block font-semibold text-slate-800 mb-1">218 - {{ __('Tunjangan Kinerja (Rp)') }}</label>
                                <input id="shu_tunjangan_input" type="number" name="shu_tunjangan" x-model.number="shu_tunjangan" min="0"
                                       class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-900">
                            </div>
                        </div>
                        <p class="text-xs font-bold text-slate-800">
                            {{ __('Total Alokasi Akumulasi Laba (315):') }}
                            <span class="font-mono text-[#991B1B]" x-text="'Rp ' + formatRupiah(computedNominal)"></span>
                        </p>
                    </div>

                    <!-- LANGKAH 5: Tanggal, Nomor Bukti & Keterangan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="tanggal_input" class="block font-bold text-slate-900">{{ __('Tanggal Transaksi') }}</label>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="setTanggal('{{ date('Y-m-d') }}')" class="text-[11px] text-[#991B1B] hover:underline font-bold cursor-pointer">{{ __('Hari Ini') }}</button>
                                    <span class="text-slate-400">|</span>
                                    <button type="button" @click="setTanggal('{{ date('Y-m-d', strtotime('-1 day')) }}')" class="text-[11px] text-slate-700 hover:underline font-semibold cursor-pointer">{{ __('Kemarin') }}</button>
                                </div>
                            </div>
                            <input id="tanggal_input" type="date" name="tanggal" x-model="tanggal" required
                                   class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 focus:ring-2 focus:ring-[#B91C1C] focus:border-[#B91C1C]">
                        </div>
                        <div>
                            <label for="no_bukti_input" class="block font-bold text-slate-900 mb-1">{{ __('Nomor Bukti / Kuitansi') }}</label>
                            <input id="no_bukti_input" type="text" name="no_bukti" x-model="no_bukti" required
                                   class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-900 focus:ring-2 focus:ring-[#B91C1C] focus:border-[#B91C1C]">
                        </div>
                    </div>

                    <div>
                        <label for="keterangan_input" class="block font-bold text-slate-900 mb-1">{{ __('Uraian di Buku Kas / Memorial') }}</label>
                        <textarea id="keterangan_input"
                                  name="keterangan"
                                  x-model="keterangan"
                                  @input="noteEditedManually = true"
                                  required
                                  rows="2"
                                  placeholder="{{ __('Tulis keterangan singkat transaksi...') }}"
                                  class="w-full bg-white border border-[#CBD5E1] rounded-lg p-3 text-xs text-slate-900 focus:ring-2 focus:ring-[#B91C1C] focus:border-[#B91C1C]"></textarea>
                    </div>

                    <div>
                        <label for="bukti_foto_input" class="block font-bold text-slate-900 mb-1">{{ __('Foto Nota / Bukti Transfer (Opsional)') }}</label>
                        <input id="bukti_foto_input" type="file" name="bukti_foto" accept="image/*"
                               class="w-full min-h-[44px] text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-[#CBD5E1] file:text-xs file:font-bold file:bg-[#F8FAFC] file:text-slate-900 hover:file:bg-slate-100 cursor-pointer">
                    </div>

                    <!-- Tombol Simpan dengan Status Loading -->
                    <div class="pt-1">
                        <button type="submit"
                                :disabled="isSubmitting || computedNominal <= 0"
                                :class="(isSubmitting || computedNominal <= 0) ? 'bg-slate-300 text-slate-600 cursor-not-allowed' : 'bg-[#B91C1C] hover:bg-[#991B1B] text-white cursor-pointer'"
                                class="w-full min-h-[48px] py-3 px-4 font-bold rounded-lg text-sm shadow-2xs transition flex items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C] focus-visible:ring-offset-2">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                            <span x-text="isSubmitting ? '{{ __('Menyimpan ke Pembukuan...') }}' : '{{ __('Simpan ke Pembukuan BUMDesa') }}'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Kolom Kanan: Penjelasan Hasil Laporan Excel & Riwayat Terakhir -->
        <div class="xl:col-span-4 space-y-5">

            <!-- Pratinjau Bahasa Awam: Ke Mana Data Ini Masuk di Laporan Excel? -->
            <div class="bg-white p-5 rounded-xl border border-[#CBD5E1] shadow-2xs space-y-4">
                <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-3">
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Ringkasan Sebelum Disimpan') }}</h3>
                    <span class="px-2.5 py-0.5 rounded text-[11px] font-bold"
                          :class="summaryBadgeClass"
                          x-text="summaryBadgeLabel">
                    </span>
                </div>

                <div class="p-4 bg-[#F8FAFC] rounded-lg border border-[#E2E8F0] space-y-3 text-xs">
                    <div>
                        <span class="text-[11px] font-semibold text-slate-600 block">{{ __('Jumlah yang Dicatat:') }}</span>
                        <span class="font-mono font-extrabold text-lg text-slate-900 tabular-nums" x-text="'Rp ' + formatRupiah(computedNominal)"></span>
                    </div>

                    <div class="pt-2.5 border-t border-[#E2E8F0] space-y-1">
                        <span class="text-[11px] font-semibold text-slate-600 block">{{ __('Otomatis Masuk ke Sheet Excel:') }}</span>
                        <p class="font-bold text-slate-900" x-text="excelDestinationTitle"></p>
                        <p class="text-[11px] text-slate-700 leading-snug" x-text="excelDestinationDetail"></p>
                    </div>

                    <div class="pt-2.5 border-t border-[#E2E8F0] space-y-1">
                        <span class="text-[11px] font-semibold text-slate-600 block">{{ __('Dampak ke Saldo BUMDesa:') }}</span>
                        <p class="font-semibold text-slate-900 leading-snug" x-text="balanceImpactText"></p>
                    </div>

                    <div class="pt-2.5 border-t border-[#E2E8F0] flex items-center justify-between text-[11px] text-slate-700">
                        <span class="font-semibold">{{ __('Kode Pembukuan:') }}</span>
                        <span class="font-mono font-bold text-slate-900 bg-white px-2 py-0.5 rounded border border-[#CBD5E1]" x-text="accountingPairLabel"></span>
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-[#DCFCE7] border border-[#15803D]/30 flex items-start gap-2 text-[#166534] text-xs font-semibold">
                    <i data-lucide="shield-check" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <span>{{ __('Otomatis tersinkron ke DUMDUK, Jurnal Memorial, Neraca Saldo (LKN I), Laba Rugi, dan Neraca.') }}</span>
                </div>
            </div>

            <!-- Riwayat Kas & Memorial Pusat Terakhir -->
            <div class="bg-white rounded-xl border border-[#CBD5E1] shadow-2xs overflow-hidden">
                <div class="p-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold text-slate-900">{{ __('Catatan Pusat Terakhir') }}</h3>
                        <p class="text-[11px] text-slate-600">{{ __('Klik Salin bila ada transaksi serupa bulan ini') }}</p>
                    </div>
                    <a href="{{ route('transaksi.riwayat') }}" class="text-xs text-[#991B1B] hover:underline font-bold">
                        {{ __('Lihat Semua') }}
                    </a>
                </div>

                <div class="divide-y divide-[#E2E8F0] text-xs max-h-[460px] overflow-y-auto">
                    @forelse($recentTransactions as $tx)
                        @php
                            $txMeta = $tx->data_tambahan ?? [];
                            $txBuku = $txMeta['tipe_buku'] ?? (($txMeta['rekening_kas'] ?? '111') === '112' ? 'bank' : 'kas');
                            $sumberLabel = $txBuku === 'memorial' ? 'Memorial' : (($txMeta['rekening_kas'] ?? '111') === '112' ? '112 Bank' : '111 Tunai');
                        @endphp
                        <div class="p-3.5 hover:bg-slate-50 transition space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 font-mono text-[11px] text-slate-700">
                                    <span>{{ \Carbon\Carbon::parse($tx->tanggal)->format('d/m/Y') }}</span>
                                    <span>&middot;</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-bold">{{ $sumberLabel }}</span>
                                    <span>&middot;</span>
                                    <span class="px-1.5 py-0.5 rounded bg-[#FEE2E2] text-[#991B1B] font-bold">{{ $tx->kode_akun }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $txBuku === 'memorial' ? 'bg-[#FEF9C3] text-[#854D0E]' : ($tx->jenis_transaksi === 'masuk' ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#FEE2E2] text-[#991B1B]') }}">
                                    {{ $txBuku === 'memorial' ? __('Memorial') : ($tx->jenis_transaksi === 'masuk' ? __('Masuk') : __('Keluar')) }}
                                </span>
                            </div>

                            <p class="font-semibold text-slate-900 line-clamp-1">{{ $tx->keterangan }}</p>

                            <div class="flex items-center justify-between pt-1 gap-2">
                                <span class="font-mono font-bold tabular-nums {{ $txBuku === 'memorial' ? 'text-slate-900' : ($tx->jenis_transaksi === 'masuk' ? 'text-[#15803D]' : 'text-[#B91C1C]') }}">
                                    Rp {{ number_format($tx->nominal, 0, ',', '.') }}
                                </span>

                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            @click="copyFromHistory({{ Js::from($tx) }})"
                                            class="min-h-[36px] px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-800 border border-[#CBD5E1] rounded-lg text-[11px] font-bold cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                        {{ __('Salin') }}
                                    </button>
                                    <button type="button"
                                            @click="openEditModal({{ Js::from($tx) }})"
                                            aria-label="{{ __('Ubah transaksi') }}"
                                            class="min-h-[36px] min-w-[36px] p-1.5 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-800 border border-[#CBD5E1] rounded-lg flex items-center justify-center cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button type="button"
                                            @click="openDeleteModal({{ Js::from($tx) }})"
                                            aria-label="{{ __('Hapus transaksi') }}"
                                            class="min-h-[36px] min-w-[36px] p-1.5 bg-white hover:bg-red-50 text-slate-700 hover:text-[#991B1B] border border-[#CBD5E1] rounded-lg flex items-center justify-center cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center space-y-1 text-xs">
                            <p class="font-bold text-slate-800">{{ __('Belum ada transaksi kantor pusat') }}</p>
                            <p class="text-slate-600">{{ __('Pilih salah satu kegiatan pada formulir di samping untuk mulai mencatat pembukuan bulan ini.') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL UBAH TRANSAKSI -->
    <div x-show="showEditModal"
         x-cloak
         role="dialog"
         aria-modal="true"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         @keydown.escape.window="showEditModal = false">
        <div class="bg-white rounded-xl border border-[#CBD5E1] shadow-xl max-w-lg w-full overflow-hidden text-xs"
             @click.away="showEditModal = false">
            <div class="p-4 sm:p-5 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">{{ __('Ubah Catatan Transaksi') }}</h3>
                <button type="button" @click="showEditModal = false" aria-label="{{ __('Tutup dialog') }}" class="min-h-[36px] min-w-[36px] flex items-center justify-center rounded-lg text-slate-600 hover:bg-slate-200">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'{{ url('/transaksi') }}/' + editForm.id" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">{{ __('Tanggal Transaksi') }}</label>
                        <input type="date" name="tanggal" x-model="editForm.tanggal" required
                               class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">{{ __('Nomor Bukti') }}</label>
                        <input type="text" name="no_bukti" x-model="editForm.no_bukti" required
                               class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-mono font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">{{ __('Arah Transaksi') }}</label>
                        <select name="jenis_transaksi" x-model="editForm.jenis_transaksi" required
                                class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold">
                            <option value="keluar">{{ __('Kas Keluar') }}</option>
                            <option value="masuk">{{ __('Kas Masuk') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">{{ __('Sumber Kas / Buku') }}</label>
                        <select name="rekening_kas" x-model="editForm.rekening_kas" required
                                class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold">
                            <option value="111">111 - {{ __('Kas Tunai') }}</option>
                            <option value="112">112 - {{ __('Rekening Bank') }}</option>
                            <option value="NON_KAS">{{ __('Memorial Non-Kas') }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-800 mb-1">{{ __('Pos Pembukuan') }}</label>
                    <select name="kode_akun" x-model="editForm.kode_akun" required
                            class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-xs font-semibold">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->kode_akun }}">{{ $acc->kode_akun }} - {{ $acc->nama_akun }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-800 mb-1">{{ __('Nominal (Rp)') }}</label>
                    <input type="number" name="nominal" x-model.number="editForm.nominal" required min="1"
                           class="w-full min-h-[44px] bg-white border border-[#CBD5E1] rounded-lg px-3 py-2 text-sm font-mono font-extrabold text-slate-900">
                </div>

                <div>
                    <label class="block font-bold text-slate-800 mb-1">{{ __('Uraian Transaksi') }}</label>
                    <textarea name="keterangan" x-model="editForm.keterangan" required rows="2"
                              class="w-full bg-white border border-[#CBD5E1] rounded-lg p-2.5 text-xs"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#E2E8F0]">
                    <button type="button" @click="showEditModal = false"
                            class="min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-lg text-xs transition cursor-pointer">
                        {{ __('Batal') }}
                    </button>
                    <button type="submit"
                            class="min-h-[44px] px-5 py-2 bg-[#B91C1C] hover:bg-[#991B1B] text-white font-bold rounded-lg text-xs transition cursor-pointer">
                        {{ __('Simpan Perubahan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL HAPUS TRANSAKSI -->
    <div x-show="showDeleteModal"
         x-cloak
         role="dialog"
         aria-modal="true"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         @keydown.escape.window="showDeleteModal = false">
        <div class="bg-white rounded-xl border border-[#CBD5E1] shadow-xl max-w-md w-full overflow-hidden text-xs"
             @click.away="showDeleteModal = false">
            <div class="p-5 text-center space-y-2.5">
                <div class="w-11 h-11 rounded-full bg-[#FEE2E2] text-[#991B1B] flex items-center justify-center mx-auto">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-900">{{ __('Hapus Transaksi Ini?') }}</h3>
                <p class="text-xs text-slate-700">
                    {{ __('Catatan') }} "<strong x-text="deleteItem?.keterangan"></strong>" {{ __('senilai') }}
                    <strong class="text-[#991B1B]" x-text="'Rp ' + formatRupiah(deleteItem?.nominal)"></strong>
                    {{ __('beserta jurnalnya akan dihapus dari laporan keuangan.') }}
                </p>
            </div>

            <form :action="'{{ url('/transaksi') }}/' + deleteItem?.id_transaksi" method="POST" class="p-4 border-t border-[#E2E8F0] bg-[#F8FAFC] flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="showDeleteModal = false"
                        class="min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-lg text-xs transition cursor-pointer">
                    {{ __('Batal') }}
                </button>
                <button type="submit"
                        class="min-h-[44px] px-5 py-2 bg-[#B91C1C] hover:bg-[#991B1B] text-white font-bold rounded-lg text-xs transition cursor-pointer">
                    {{ __('Ya, Hapus') }}
                </button>
            </form>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
function umumGuidedApp() {
    const today = '{{ date('Y-m-d') }}';
    const saldoTunaiAwal = Number({{ Js::from($saldoKasTunai) }}) || 0;
    const saldoBankAwal = Number({{ Js::from($saldoBank) }}) || 0;
    const coaMap = {{ Js::from($accounts->pluck('nama_akun', 'kode_akun')) }};

    const activities = [
        // Kelompok 1: Uang Masuk
        {
            key: 'modal_desa',
            group: 'masuk',
            title: 'Terima Penyertaan Modal Desa',
            desc: 'Dana penyertaan modal dari APBDes, BKK, atau pihak lain ke BUMDesa.',
            badgeCode: '311',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '311',
            defaultNote: 'Penyertaan Modal Desa ke BUMDesa'
        },
        {
            key: 'setoran_unit',
            group: 'masuk',
            title: 'Terima Setoran Hasil Unit Usaha',
            desc: 'Setoran pendapatan bersih dari Unit USP, WiFi/Jasa, Kebun, atau Penyewaan.',
            badgeCode: '414-417',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '414',
            defaultNote: 'Penerimaan Setoran Hasil Usaha Unit Simpan Pinjam (USP)'
        },
        {
            key: 'setoran_pades',
            group: 'masuk',
            title: 'Terima Setoran PADes dari Unit',
            desc: 'Dana bagi hasil bagian PADes yang disetorkan unit usaha ke BUMDesa.',
            badgeCode: '214',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '214',
            defaultNote: 'Penerimaan Setoran PADes dari Unit Usaha'
        },
        {
            key: 'terima_cadangan',
            group: 'masuk',
            title: 'Terima Dana Cadangan Pengembangan',
            desc: 'Setoran cadangan pengembangan usaha dari unit ke BUMDesa.',
            badgeCode: '313',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '313',
            defaultNote: 'Penerimaan Cadangan Pengembangan Usaha dari Unit'
        },
        {
            key: 'bunga_bank',
            group: 'masuk',
            title: 'Terima Bunga / Jasa Giro Bank',
            desc: 'Bunga bulanan pada rekening bank BUMDesa (otomatis ke Buku Memorial).',
            badgeCode: '413',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '112',
            lockRekening: true,
            kode_akun: '413',
            defaultNote: 'Bunga/Hadiah/Hibah dari Bank'
        },
        {
            key: 'masuk_lain',
            group: 'masuk',
            title: 'Penerimaan Lainnya / Titipan',
            desc: 'Pendapatan operasional modal, dana titipan, atau penerimaan lain.',
            badgeCode: '411/213',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '411',
            defaultNote: 'Penerimaan Operasional Kantor Pusat BUMDesa'
        },

        // Kelompok 2: Uang Keluar
        {
            key: 'belanja_kantor',
            group: 'keluar',
            title: 'Belanja Operasional Kantor',
            desc: 'ATK, kertas, listrik, konsumsi rapat, BBM, dan keperluan kantor.',
            badgeCode: '512',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '512',
            defaultNote: 'Belanja Operasional Kantor BUMDesa'
        },
        {
            key: 'modal_ke_unit',
            group: 'keluar',
            title: 'Salurkan Modal ke Unit Usaha',
            desc: 'Penyerahan modal kerja ke Unit USP, WiFi, atau Perkebunan.',
            badgeCode: '113',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '113',
            defaultNote: 'Penyertaan Modal Ke Unit Usaha USP'
        },
        {
            key: 'admin_bank',
            group: 'keluar',
            title: 'Potongan Biaya Admin & Pajak Bank',
            desc: 'Potongan bulanan di buku tabungan bank (otomatis ke Buku Memorial).',
            badgeCode: '513',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '112',
            lockRekening: true,
            kode_akun: '513',
            defaultNote: 'Pajak dan ADM Bank'
        },
        {
            key: 'insentif_pusat',
            group: 'keluar',
            title: 'Bayar Honor Pengurus BUMDesa',
            desc: 'Insentif Penasehat, Pengawas, Direktur, Sekretaris, dan Bendahara.',
            badgeCode: '519',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '519',
            defaultNote: 'Pembayaran Insentif Pengurus BUMDesa'
        },
        {
            key: 'insentif_unit',
            group: 'keluar',
            title: 'Bayar Insentif Pengelola Unit',
            desc: 'Pembayaran insentif pengelola USP, Jasa WiFi, Pertanian, atau Penyewaan.',
            badgeCode: '521-524',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '521',
            defaultNote: 'Pembayaran Insentif Pengelola Unit USP'
        },
        {
            key: 'beli_inventaris',
            group: 'keluar',
            title: 'Beli Barang Inventaris / Alat Kantor',
            desc: 'Pembelian laptop, printer, meja, atau aset kantor (otomatis ke sheet INV).',
            badgeCode: '117',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '117',
            defaultNote: 'Pembelian Inventaris Kantor BUMDesa'
        },
        {
            key: 'keluar_cadangan',
            group: 'keluar',
            title: 'Salurkan Dana Cadangan Pengembangan',
            desc: 'Penggunaan dana cadangan pengembangan usaha untuk unit/kegiatan resmi.',
            badgeCode: '313',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '313',
            defaultNote: 'Penyaluran Cadangan Pengembangan Usaha'
        },
        {
            key: 'setor_pades_desa',
            group: 'keluar',
            title: 'Setor Dana PADes ke Rekening Desa',
            desc: 'Penyerahan kewajiban bagi hasil PADes dari BUMDesa ke Pemerintah Desa.',
            badgeCode: '214',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '112',
            lockRekening: false,
            kode_akun: '214',
            defaultNote: 'Penyetoran Dana PADes ke Rekening Kas Desa'
        },
        {
            key: 'keluar_lain',
            group: 'keluar',
            title: 'Pengeluaran Biaya Unit / Pajak / Lainnya',
            desc: 'Biaya operasional unit, gebyar/hadiah, pembayaran pajak, atau pelunasan utang.',
            badgeCode: '517/520',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: false,
            kode_akun: '517',
            defaultNote: 'Pengeluaran Operasional Pendukung Unit Usaha'
        },

        // Kelompok 3: Pindah Kas & Bank
        {
            key: 'tarik_bank',
            group: 'pindah',
            title: 'Tarik Tunai dari Bank ke Kas Kantor',
            desc: 'Mengambil uang dari Rekening Bank (112) untuk dipegang tunai di kantor (111).',
            badgeCode: '112 -> 111',
            jenis: 'masuk',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: true,
            kode_akun: '112',
            defaultNote: 'Penarikan Tunai dari Rekening Bank ke Kas BUMDesa'
        },
        {
            key: 'setor_bank',
            group: 'pindah',
            title: 'Setor Uang Tunai ke Rekening Bank',
            desc: 'Menyetorkan uang tunai kantor (111) ke dalam Rekening Bank BUMDesa (112).',
            badgeCode: '111 -> 112',
            jenis: 'keluar',
            tipe_buku: 'kas_bank',
            rekening: '111',
            lockRekening: true,
            kode_akun: '112',
            defaultNote: 'Setoran Uang Tunai Kas BUMDesa ke Rekening Bank'
        },

        // Kelompok 4: Penyesuaian Akhir Bulan / Tahun (Memorial Non-Kas)
        {
            key: 'penyusutan',
            group: 'memorial',
            title: 'Catat Penyusutan Barang Inventaris',
            desc: 'Beban penyusutan bulanan/tahunan aset kantor tanpa mengeluarkan uang kas.',
            badgeCode: '516 / 118',
            jenis: 'keluar',
            tipe_buku: 'memorial',
            sub_memorial: 'penyusutan',
            rekening: 'NON_KAS',
            lockRekening: true,
            kode_akun: '516',
            akun_debit: '516',
            akun_kredit: '118',
            defaultNote: 'Beban Penyusutan Inventaris BUMDesa'
        },
        {
            key: 'pembagian_shu',
            group: 'memorial',
            title: 'Catat Pembagian Laba / SHU Akhir Tahun',
            desc: 'Membagi akumulasi laba (315) ke PADes (214), Modal Laba (314), dan Tunjangan (218).',
            badgeCode: '315 -> SHU',
            jenis: 'keluar',
            tipe_buku: 'memorial',
            sub_memorial: 'pembagian_shu',
            rekening: 'NON_KAS',
            lockRekening: true,
            kode_akun: '315',
            akun_debit: '315',
            akun_kredit: '214',
            defaultNote: 'Alokasi Pembagian SHU Tahun Berjalan'
        },
        {
            key: 'pajak_terutang',
            group: 'memorial',
            title: 'Catat Pajak PPh 21 / Pendapatan Terutang',
            desc: 'Mencatat beban pajak yang belum dibayarkan tunai ke dalam Utang Pajak (216).',
            badgeCode: '520 / 216',
            jenis: 'keluar',
            tipe_buku: 'memorial',
            sub_memorial: 'pajak_terutang',
            rekening: 'NON_KAS',
            lockRekening: true,
            kode_akun: '520',
            akun_debit: '520',
            akun_kredit: '216',
            defaultNote: 'Pengakuan Utang Pajak PPh 21 / Pendapatan'
        }
    ];

    return {
        activities,
        activeGroup: 'keluar',
        selectedActivityKey: 'belanja_kantor',
        manualMode: false,
        lockRekening: false,
        isSubmitting: false,
        noteEditedManually: false,

        jenis_transaksi: 'keluar',
        rekening_kas: '111',
        tipe_buku: 'kas_bank',
        sub_memorial: '',
        kode_akun: '512',
        akun_debit: '516',
        akun_kredit: '118',

        nominal: 0,
        shu_pades: 0,
        shu_modal_laba: 0,
        shu_tunjangan: 0,

        unit_tujuan: 'USP',
        sumber_modal: 'desa',
        jumlah_unit: 1,
        umur_ekonomis: 48,

        tanggal: today,
        no_bukti: 'K-PST-{{ date('dmy') }}-01',
        keterangan: 'Belanja Operasional Kantor BUMDesa',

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

        get filteredActivities() {
            return this.activities.filter(a => a.group === this.activeGroup);
        },

        get canChooseCashOrBank() {
            return this.tipe_buku !== 'memorial' && !this.lockRekening && this.activeGroup !== 'pindah';
        },

        get computedNominal() {
            if (this.sub_memorial === 'pembagian_shu') {
                return (Number(this.shu_pades) || 0) + (Number(this.shu_modal_laba) || 0) + (Number(this.shu_tunjangan) || 0);
            }
            return Number(this.nominal) || 0;
        },

        get nominalFormatted() {
            const val = Number(this.nominal) || 0;
            return val > 0 ? new Intl.NumberFormat('id-ID').format(val) : '';
        },

        get lockedSourceExplanation() {
            if (this.tipe_buku === 'memorial') {
                return 'Transaksi penyesuaian non-tunai dicatat langsung ke Buku Memorial dan Jurnal Memorial tanpa mengubah saldo uang tunai maupun rekening bank.';
            }
            if (this.selectedActivityKey === 'tarik_bank') {
                return 'Otomatis mengurangi saldo Rekening Bank (112) dan menambah uang di Kas Tunai Kantor (111).';
            }
            if (this.selectedActivityKey === 'setor_bank') {
                return 'Otomatis mengurangi uang di Kas Tunai Kantor (111) dan menambah saldo Rekening Bank (112).';
            }
            return 'Kegiatan perbankan ini otomatis dicatat melalui Rekening Bank BUMDesa (112) ke Buku Memorial.';
        },

        get insufficientBalanceWarning() {
            const nom = this.computedNominal;
            if (nom <= 0 || this.tipe_buku === 'memorial' || this.jenis_transaksi !== 'keluar') {
                return '';
            }
            if (this.rekening_kas === '111' && nom > saldoTunaiAwal) {
                return `Jumlah pengeluaran melebihi sisa Kas Tunai saat ini (Rp ${this.formatRupiah(saldoTunaiAwal)}). Pastikan uang memang keluar dari Kas Tunai atau pilih Rekening Bank bila dibayar lewat transfer.`;
            }
            if (this.rekening_kas === '112' && nom > saldoBankAwal) {
                return `Jumlah pengeluaran melebihi saldo Rekening Bank saat ini (Rp ${this.formatRupiah(saldoBankAwal)}). Periksa kembali nominal atau catat penerimaan bank terlebih dahulu.`;
            }
            return '';
        },

        get summaryBadgeLabel() {
            if (this.tipe_buku === 'memorial') return 'Memorial Non-Kas';
            if (this.activeGroup === 'pindah') return 'Pindah Buku';
            return this.jenis_transaksi === 'masuk' ? 'Uang Masuk' : 'Uang Keluar';
        },

        get summaryBadgeClass() {
            if (this.tipe_buku === 'memorial') return 'bg-[#FEF9C3] text-[#854D0E] border border-[#FDE047]';
            if (this.activeGroup === 'pindah') return 'bg-slate-100 text-slate-800 border border-[#CBD5E1]';
            return this.jenis_transaksi === 'masuk'
                ? 'bg-[#DCFCE7] text-[#166534] border border-[#15803D]/30'
                : 'bg-[#FEE2E2] text-[#991B1B] border border-[#F87171]';
        },

        get excelDestinationTitle() {
            if (this.tipe_buku === 'memorial' || (this.rekening_kas === '112' && this.kode_akun !== '111')) {
                return 'Buku Memorial BUMDesa (Tabel Bawah) & Sheet JM';
            }
            return 'Buku Kas BUMDesa (Tabel Atas) & Sheet DUMDUK';
        },

        get excelDestinationDetail() {
            if (this.tipe_buku === 'memorial') {
                return 'Masuk ke Buku Memorial, direkap oleh Jurnal Memorial (JM), lalu memperbarui LKN I dan Neraca tanpa menyentuh Kas Tunai.';
            }
            if (this.rekening_kas === '112' && this.kode_akun !== '111') {
                return 'Sesuai format kecamatan, mutasi langsung di Rekening Bank dicatat pada Buku Memorial agar saldo Kas Tunai (111) tetap murni.';
            }
            return 'Tercatat sebagai baris transaksi Kas Tunai di KAS BUMDESA, direkap otomatis oleh DUMDUKBUMDESA ke LKN I, Laba Rugi, dan Neraca.';
        },

        get balanceImpactText() {
            const nom = this.computedNominal;
            if (this.tipe_buku === 'memorial') {
                return 'Kas Tunai (111) dan Rekening Bank (112) tetap utuh.';
            }
            if (this.selectedActivityKey === 'tarik_bank') {
                return `Kas Tunai menjadi Rp ${this.formatRupiah(saldoTunaiAwal + nom)}, Bank menjadi Rp ${this.formatRupiah(saldoBankAwal - nom)}.`;
            }
            if (this.selectedActivityKey === 'setor_bank') {
                return `Kas Tunai menjadi Rp ${this.formatRupiah(saldoTunaiAwal - nom)}, Bank menjadi Rp ${this.formatRupiah(saldoBankAwal + nom)}.`;
            }
            if (this.rekening_kas === '111') {
                const after = this.jenis_transaksi === 'masuk' ? (saldoTunaiAwal + nom) : (saldoTunaiAwal - nom);
                return `Kas Tunai (111) ${this.jenis_transaksi === 'masuk' ? 'bertambah' : 'berkurang'} menjadi Rp ${this.formatRupiah(after)}.`;
            }
            const afterBank = this.jenis_transaksi === 'masuk' ? (saldoBankAwal + nom) : (saldoBankAwal - nom);
            return `Rekening Bank (112) ${this.jenis_transaksi === 'masuk' ? 'bertambah' : 'berkurang'} menjadi Rp ${this.formatRupiah(afterBank)}.`;
        },

        get accountingPairLabel() {
            if (this.sub_memorial === 'pembagian_shu') {
                return 'Debit 315 / Kredit 214, 314, 218';
            }
            if (this.tipe_buku === 'memorial') {
                return `Debit ${this.akun_debit} / Kredit ${this.akun_kredit}`;
            }
            return this.jenis_transaksi === 'masuk'
                ? `Debit ${this.rekening_kas} / Kredit ${this.kode_akun}`
                : `Debit ${this.kode_akun} / Kredit ${this.rekening_kas}`;
        },

        selectGroup(grp) {
            this.activeGroup = grp;
            this.manualMode = false;
            const first = this.activities.find(a => a.group === grp);
            if (first) {
                this.selectActivity(first);
            }
        },

        selectActivity(act) {
            this.selectedActivityKey = act.key;
            this.jenis_transaksi = act.jenis;
            this.tipe_buku = act.tipe_buku;
            this.sub_memorial = act.sub_memorial || '';
            this.rekening_kas = act.rekening;
            this.lockRekening = Boolean(act.lockRekening);
            this.kode_akun = act.kode_akun;
            if (act.akun_debit) this.akun_debit = act.akun_debit;
            if (act.akun_kredit) this.akun_kredit = act.akun_kredit;

            if (!this.noteEditedManually || !this.keterangan.trim()) {
                this.keterangan = act.defaultNote;
                this.noteEditedManually = false;
            }
            this.updateNoBukti();
        },

        toggleManualMode() {
            this.manualMode = !this.manualMode;
            if (this.manualMode) {
                this.lockRekening = false;
                if (this.activeGroup === 'memorial') {
                    this.tipe_buku = 'memorial';
                    this.sub_memorial = 'custom';
                } else {
                    this.tipe_buku = 'kas_bank';
                    if (this.rekening_kas === 'NON_KAS') {
                        this.rekening_kas = '111';
                    }
                }
            }
        },

        setRekening(rek) {
            this.rekening_kas = rek;
            if (this.kode_akun === rek) {
                this.kode_akun = rek === '111' ? '112' : '111';
            }
            this.updateNoBukti();
        },

        setSetoranUnit(kode, unitKey, defaultNote) {
            this.kode_akun = kode;
            this.unit_tujuan = unitKey;
            if (!this.noteEditedManually) {
                this.keterangan = defaultNote;
            }
        },

        syncModalUnitNote() {
            if (!this.noteEditedManually) {
                const map = { USP: 'USP', WIFI: 'Unit Jasa Wifi', KEBUN: 'Unit Perkebunan' };
                this.keterangan = 'Penyertaan Modal Ke Unit Usaha ' + (map[this.unit_tujuan] || this.unit_tujuan);
            }
        },

        syncSumberModal() {
            if (this.sumber_modal === 'pihak_lain') {
                this.kode_akun = '312';
                if (!this.noteEditedManually) this.keterangan = 'Penyertaan Modal dari Pihak Lain / Provinsi';
            } else if (this.sumber_modal === 'bkk') {
                this.kode_akun = '311';
                if (!this.noteEditedManually) this.keterangan = 'Penyertaan Modal BKK Desa';
            } else {
                this.kode_akun = '311';
                if (!this.noteEditedManually) this.keterangan = 'Penyertaan Modal Desa ke BUMDesa';
            }
        },

        syncInsentifUnitNote() {
            if (!this.noteEditedManually) {
                this.keterangan = 'Pembayaran ' + (coaMap[this.kode_akun] || 'Insentif Unit Usaha');
            }
        },

        setQuickNote(text) {
            this.keterangan = text;
            this.noteEditedManually = false;
        },

        onNominalInput(event) {
            const digits = (event.target.value || '').replace(/\D/g, '');
            this.nominal = digits ? parseInt(digits, 10) : 0;
            event.target.value = this.nominalFormatted;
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
            const rand = String(Math.floor(10 + Math.random() * 89));
            let prefix = 'K-PST';
            if (this.tipe_buku === 'memorial') {
                prefix = 'JM-PST';
            } else if (this.rekening_kas === '112') {
                prefix = this.jenis_transaksi === 'masuk' ? 'M-BANK' : 'K-BANK';
            } else {
                prefix = this.jenis_transaksi === 'masuk' ? 'M-PST' : 'K-PST';
            }
            this.no_bukti = `${prefix}-{{ date('dmy') }}-${rand}`;
        },

        handleFormSubmit(event) {
            if (this.computedNominal <= 0) {
                event.preventDefault();
                return;
            }
            this.isSubmitting = true;
        },

        copyFromHistory(item) {
            const meta = item.data_tambahan || {};
            this.manualMode = true;
            this.jenis_transaksi = item.jenis_transaksi || 'keluar';
            this.kode_akun = item.kode_akun || '512';
            this.nominal = Number(item.nominal) || 0;
            this.keterangan = item.keterangan || '';
            this.noteEditedManually = true;

            if (meta.tipe_buku === 'memorial') {
                this.activeGroup = 'memorial';
                this.tipe_buku = 'memorial';
                this.rekening_kas = 'NON_KAS';
                this.akun_debit = meta.akun_debit || item.kode_akun || '516';
                this.akun_kredit = meta.akun_kredit || '118';
                this.sub_memorial = 'custom';
            } else {
                this.activeGroup = item.jenis_transaksi === 'masuk' ? 'masuk' : 'keluar';
                this.tipe_buku = 'kas_bank';
                this.sub_memorial = '';
                this.rekening_kas = meta.rekening_kas || '111';
            }

            this.updateNoBukti();
            if (window.BumdesAlert) {
                window.BumdesAlert.toastSuccess('Data transaksi disalin ke formulir.');
            }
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
                if (window.lucide) window.lucide.createIcons();
            });
        },

        openDeleteModal(tx) {
            this.deleteItem = tx;
            this.showDeleteModal = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },

        formatRupiah(num) {
            return new Intl.NumberFormat('id-ID').format(Math.round(Number(num) || 0));
        },

        terbilangRupiah(angka) {
            const n = Math.floor(Math.abs(Number(angka) || 0));
            if (n === 0) return 'Nol rupiah';
            const kata = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
            const ucap = (x) => {
                if (x < 12) return kata[x];
                if (x < 20) return ucap(x - 10) + ' belas';
                if (x < 100) return ucap(Math.floor(x / 10)) + ' puluh' + (x % 10 ? ' ' + ucap(x % 10) : '');
                if (x < 200) return 'seratus' + (x - 100 ? ' ' + ucap(x - 100) : '');
                if (x < 1000) return ucap(Math.floor(x / 100)) + ' ratus' + (x % 100 ? ' ' + ucap(x % 100) : '');
                if (x < 2000) return 'seribu' + (x - 1000 ? ' ' + ucap(x - 1000) : '');
                if (x < 1000000) return ucap(Math.floor(x / 1000)) + ' ribu' + (x % 1000 ? ' ' + ucap(x % 1000) : '');
                if (x < 1000000000) return ucap(Math.floor(x / 1000000)) + ' juta' + (x % 1000000 ? ' ' + ucap(x % 1000000) : '');
                if (x < 1000000000000) return ucap(Math.floor(x / 1000000000)) + ' miliar' + (x % 1000000000 ? ' ' + ucap(x % 1000000000) : '');
                return ucap(Math.floor(x / 1000000000000)) + ' triliun' + (x % 1000000000000 ? ' ' + ucap(x % 1000000000000) : '');
            };
            const hasil = ucap(n).trim();
            return hasil.charAt(0).toUpperCase() + hasil.slice(1) + ' rupiah';
        }
    };
}
</script>
@endpush
