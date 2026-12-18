@extends('layouts.app')

@section('title', __('Validasi Transaksi - BJFin BUMDesa Kuala Alam'))

@section('header_title', __('Validasi Transaksi Unit Usaha'))

@section('content')

@php
    $pendingMeta = $pending->map(fn ($item) => [
        'id' => (int) $item->id_transaksi,
        'unit' => (string) ($item->unit?->kode_unit ?? ''),
    ])->values();
@endphp

<div class="space-y-5" x-data="validationQueueApp({{ Js::from($pendingMeta) }})">

    <!-- Header Informasi -->
    <div class="rounded-xl bg-[#991B1B] p-5 sm:p-6 text-white border border-[#7F1D1D] shadow-xs">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 bg-white rounded-lg border-2 border-amber-400 flex items-center justify-center shrink-0 text-[#991B1B]">
                    <i data-lucide="check-square" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold tracking-tight">{{ __('Antrean Validasi Transaksi Unit Usaha') }}</h2>
                    <p class="text-xs text-red-100 mt-0.5">
                        {{ __('Periksa nota transaksi dari bendahara unit usaha. Anda dapat menyetujui satu per satu atau memilih banyak sekaligus.') }}
                    </p>
                </div>
            </div>

            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#7F1D1D] border border-white/20 text-xs text-white w-fit">
                <i data-lucide="shield-check" class="w-4 h-4 text-amber-300 shrink-0"></i>
                <span class="font-semibold">{{ $pending->count() }} {{ __('Menunggu Pemeriksaan') }}</span>
            </div>
        </div>
    </div>

    <!-- Filter Unit & Aksi Persetujuan Sekaligus -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
            <button type="button"
                    @click="setTab('all')"
                    :class="activeTab === 'all' ? 'bg-[#FEE2E2] text-[#991B1B] font-bold border-2 border-[#B91C1C]' : 'bg-white text-slate-700 hover:bg-slate-50 border border-[#CBD5E1] font-semibold'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg transition shrink-0 flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                <span>{{ __('Semua Unit') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-white text-slate-800 border border-[#CBD5E1]">{{ $pending->count() }}</span>
            </button>
            <button type="button"
                    @click="setTab('WIFI')"
                    :class="activeTab === 'WIFI' ? 'bg-[#FEE2E2] text-[#991B1B] font-bold border-2 border-[#B91C1C]' : 'bg-white text-slate-700 hover:bg-slate-50 border border-[#CBD5E1] font-semibold'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg transition shrink-0 flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                <span>{{ __('Unit WiFi') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-white text-slate-800 border border-[#CBD5E1]">{{ $pending->where('unit.kode_unit', 'WIFI')->count() }}</span>
            </button>
            <button type="button"
                    @click="setTab('USP')"
                    :class="activeTab === 'USP' ? 'bg-[#FEE2E2] text-[#991B1B] font-bold border-2 border-[#B91C1C]' : 'bg-white text-slate-700 hover:bg-slate-50 border border-[#CBD5E1] font-semibold'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg transition shrink-0 flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                <span>{{ __('Unit USP') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-white text-slate-800 border border-[#CBD5E1]">{{ $pending->where('unit.kode_unit', 'USP')->count() }}</span>
            </button>
            <button type="button"
                    @click="setTab('KEBUN')"
                    :class="activeTab === 'KEBUN' ? 'bg-[#FEE2E2] text-[#991B1B] font-bold border-2 border-[#B91C1C]' : 'bg-white text-slate-700 hover:bg-slate-50 border border-[#CBD5E1] font-semibold'"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-lg transition shrink-0 flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                <span>{{ __('Unit Kebun Nanas') }}</span>
                <span class="px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-white text-slate-800 border border-[#CBD5E1]">{{ $pending->where('unit.kode_unit', 'KEBUN')->count() }}</span>
            </button>
        </div>

        @if($pending->count() > 0)
            <form method="POST" action="{{ route('validation.approve-bulk') }}" x-show="selectedIds.length > 0" x-cloak class="shrink-0">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="transaction_ids[]" :value="id">
                </template>
                <button type="submit"
                        class="min-h-[44px] w-full sm:w-auto px-4 py-2 bg-[#15803D] hover:bg-[#166534] text-white font-bold rounded-lg text-xs shadow-2xs transition inline-flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803D] focus-visible:ring-offset-2">
                    <i data-lucide="check-check" class="w-4 h-4"></i>
                    <span x-text="'Setujui Sekaligus (' + selectedIds.length + ' Dipilih)'"></span>
                </button>
            </form>
        @endif
    </div>

    <!-- Tabel Antrean Validasi -->
    <div class="bg-white rounded-xl border border-[#CBD5E1] shadow-2xs overflow-hidden">
        @if($pending->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F1F5F9] text-slate-700 font-bold border-b-2 border-[#CBD5E1] uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="py-3.5 px-4 w-10 text-center">
                                <input type="checkbox"
                                       :checked="allVisibleSelected"
                                       @change="toggleSelectAllVisible($event.target.checked)"
                                       aria-label="{{ __('Pilih semua transaksi pada daftar ini') }}"
                                       class="w-4 h-4 rounded border-slate-400 text-[#B91C1C] focus:ring-[#B91C1C] cursor-pointer">
                            </th>
                            <th class="py-3.5 px-4">{{ __('Tanggal & Ref') }}</th>
                            <th class="py-3.5 px-4">{{ __('Unit Usaha') }}</th>
                            <th class="py-3.5 px-4">{{ __('Rincian Transaksi') }}</th>
                            <th class="py-3.5 px-4">{{ __('Pos Unit') }}</th>
                            <th class="py-3.5 px-4 text-right">{{ __('Nominal') }}</th>
                            <th class="py-3.5 px-4 text-center">{{ __('Bukti Nota') }}</th>
                            <th class="py-3.5 px-4 text-center">{{ __('Persetujuan') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach($pending as $p)
                            <tr class="hover:bg-[#F8FAFC] transition"
                                x-show="activeTab === 'all' || activeTab === '{{ $p->unit->kode_unit ?? '' }}'">

                                <td class="py-3.5 px-4 text-center">
                                    <input type="checkbox"
                                           :value="{{ (int) $p->id_transaksi }}"
                                           x-model.number="selectedIds"
                                           aria-label="{{ __('Pilih transaksi #') . $p->id_transaksi }}"
                                           class="w-4 h-4 rounded border-slate-400 text-[#B91C1C] focus:ring-[#B91C1C] cursor-pointer">
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <p class="font-mono font-bold text-slate-900">{{ \Carbon\Carbon::parse($p->tanggal)->format('d/m/Y') }}</p>
                                    <span class="text-[11px] text-slate-600 font-mono">ID #{{ $p->id_transaksi }}</span>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded text-[11px] font-bold font-mono bg-slate-100 text-slate-800 border border-[#CBD5E1]">
                                        {{ $p->unit->nama_unit ?? __('Unit Usaha') }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-slate-900 text-sm">{{ $p->keterangan }}</p>

                                    @if(!empty($p->data_tambahan))
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-[11px] text-slate-600">
                                            @if(isset($p->data_tambahan['nama_customer']))
                                                <span>{{ __('Pelanggan:') }} <strong class="text-slate-900">{{ $p->data_tambahan['nama_customer'] }}</strong></span>
                                            @endif
                                            @if(isset($p->data_tambahan['nama_pemanfaat']))
                                                <span>{{ __('Pemanfaat:') }} <strong class="text-slate-900">{{ $p->data_tambahan['nama_pemanfaat'] }}</strong></span>
                                            @endif
                                            @if(isset($p->data_tambahan['komoditas']))
                                                <span>{{ __('Komoditas:') }} <strong class="text-slate-900">{{ $p->data_tambahan['komoditas'] }}</strong></span>
                                            @endif
                                            @if(isset($p->data_tambahan['no_bukti']))
                                                <span class="font-mono text-[11px] text-slate-700">{{ __('Nota:') }} {{ $p->data_tambahan['no_bukti'] }}</span>
                                            @endif
                                        </div>
                                    @endif

                                    <p class="text-[11px] text-slate-600 mt-0.5">{{ __('Dicatat oleh:') }} {{ $p->user->nama ?? $p->user->name ?? __('Bendahara Unit') }}</p>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-[#F8FAFC] text-slate-800 font-mono border border-[#CBD5E1] font-bold text-[11px]">
                                        {{ $p->kode_akun }}
                                    </span>
                                    <p class="text-[11px] text-slate-600 mt-0.5">{{ $p->coa->nama_akun ?? '-' }}</p>
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <p class="font-mono font-extrabold text-sm tabular-nums {{ $p->jenis_transaksi === 'masuk' ? 'text-[#15803D]' : 'text-[#B91C1C]' }}">
                                        {{ $p->jenis_transaksi === 'masuk' ? '+' : '-' }} Rp {{ number_format($p->nominal, 0, ',', '.') }}
                                    </p>
                                    <span class="text-[11px] font-bold text-slate-600">
                                        {{ $p->jenis_transaksi === 'masuk' ? __('Penerimaan Unit') : __('Pengeluaran Unit') }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($p->bukti_transaksi)
                                        <a href="{{ $p->bukti_transaksi }}" target="_blank"
                                           class="min-h-[36px] inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-[11px] font-bold border border-[#CBD5E1] transition">
                                            <i data-lucide="image" class="w-3.5 h-3.5"></i> {{ __('Lihat Nota') }}
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-600">{{ __('Tanpa Foto') }}</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button"
                                                onclick="handleApprove({{ $p->id_transaksi }})"
                                                class="min-h-[40px] px-3 py-1.5 bg-[#15803D] hover:bg-[#166534] text-white font-bold rounded-lg text-xs transition inline-flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803D]">
                                            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> {{ __('Setujui') }}
                                        </button>
                                        <button type="button"
                                                onclick="handleReject({{ $p->id_transaksi }})"
                                                class="min-h-[40px] px-3 py-1.5 bg-white hover:bg-[#FEE2E2] text-slate-800 hover:text-[#991B1B] font-bold rounded-lg text-xs border border-[#CBD5E1] transition inline-flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#B91C1C]">
                                            <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> {{ __('Tolak') }}
                                        </button>
                                    </div>
                                </td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-10 text-center space-y-3">
                <div class="w-14 h-14 rounded-full bg-[#DCFCE7] text-[#15803D] mx-auto flex items-center justify-center border border-[#15803D]/30">
                    <i data-lucide="check-check" class="w-7 h-7"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900">{{ __('Semua Transaksi Selesai Diperiksa') }}</h3>
                <p class="text-xs text-slate-600 max-w-md mx-auto">
                    {{ __('Tidak ada catatan transaksi dari unit usaha yang menunggu persetujuan. Anda dapat melanjutkan pencatatan Kas Pusat atau mengunduh Laporan Keuangan.') }}
                </p>
                <div class="pt-2 flex items-center justify-center gap-3 flex-wrap">
                    <a href="{{ route('transaksi.umum-input') }}" class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2.5 bg-[#B91C1C] hover:bg-[#991B1B] text-white font-bold rounded-lg text-xs transition">
                        {{ __('Buka Kas & Memorial Pusat') }}
                    </a>
                    <a href="{{ route('reports') }}" class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-800 font-bold rounded-lg text-xs border border-[#CBD5E1] transition">
                        {{ __('Lihat Laporan Keuangan') }}
                    </a>
                </div>
            </div>
        @endif
    </div>

</div>

<form id="approve-form" method="POST" class="hidden">
    @csrf
</form>

<form id="reject-form" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="alasan" id="reject-reason">
</form>

@endsection

@push('scripts')
<script>
function validationQueueApp(items) {
    return {
        items: items || [],
        activeTab: 'all',
        selectedIds: [],

        get visibleIds() {
            return this.items
                .filter(i => this.activeTab === 'all' || i.unit === this.activeTab)
                .map(i => i.id);
        },

        get allVisibleSelected() {
            const vis = this.visibleIds;
            return vis.length > 0 && vis.every(id => this.selectedIds.includes(id));
        },

        setTab(tab) {
            this.activeTab = tab;
        },

        toggleSelectAllVisible(checked) {
            const vis = this.visibleIds;
            if (checked) {
                const merged = new Set([...this.selectedIds, ...vis]);
                this.selectedIds = Array.from(merged);
            } else {
                this.selectedIds = this.selectedIds.filter(id => !vis.includes(id));
            }
        }
    };
}

function handleApprove(id) {
    window.BumdesAlert.confirmApprove(() => {
        const form = document.getElementById('approve-form');
        form.action = `/validation/${id}/approve`;
        form.submit();
    });
}

function handleReject(id) {
    window.BumdesAlert.confirmReject((reason) => {
        const form = document.getElementById('reject-form');
        form.action = `/validation/${id}/reject`;
        document.getElementById('reject-reason').value = reason;
        form.submit();
    });
}
</script>
@endpush
