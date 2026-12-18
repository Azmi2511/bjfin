<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\UnitUsaha;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AccountingService
{
    /**
     * Batasi query jurnal berdasarkan unit usaha; jurnal pembuka (id_transaksi null) milik Kantor Pusat.
     */
    protected function applyUnitScope(Builder $query, ?int $unitId, ?string $cutoffForOpening = null): void
    {
        if ($unitId === null) {
            return;
        }

        $pusatId = UnitUsaha::where('kode_unit', 'PUSAT')->value('id_unit') ?? 1;

        if ($unitId === (int) $pusatId) {
            $query->where(function (Builder $sub) use ($unitId, $cutoffForOpening) {
                $sub->whereHas('transaction', function (Builder $tx) use ($unitId) {
                    $tx->where('id_unit', $unitId);
                })->orWhere(function (Builder $openQ) use ($cutoffForOpening) {
                    $openQ->whereNull('id_transaksi');
                    if ($cutoffForOpening !== null) {
                        $openQ->where('tanggal', '<=', $cutoffForOpening);
                    }
                });
            });

            return;
        }

        $query->whereHas('transaction', function (Builder $tx) use ($unitId) {
            $tx->where('id_unit', $unitId);
        });
    }

    /**
     * Ambil saldo kumulatif akun sebelum tanggal awal periode.
     */
    public function getStartingBalance(string $kodeAkun, int $tahun, ?int $bulan = null, ?int $unitId = null): float
    {
        $startDate = ($bulan !== null && $bulan > 0)
            ? sprintf('%04d-%02d-01', $tahun, $bulan)
            : sprintf('%04d-01-01', $tahun);

        $coa = ChartOfAccount::where('kode_akun', $kodeAkun)->first();
        $isDebitNormal = $coa ? ($coa->tipe_saldo_normal === 'Debit') : true;

        $query = JurnalDetail::where('kode_akun', $kodeAkun)
            ->whereHas('journal', function (Builder $q) use ($startDate, $unitId) {
                $q->where(function (Builder $dateQ) use ($startDate) {
                    $dateQ->where('tanggal', '<', $startDate)
                        ->orWhere(function (Builder $openQ) use ($startDate) {
                            // Kompatibilitas mundur bila jurnal saldo awal bertanggal tepat 1 Januari 2023.
                            if ($startDate === '2023-01-01') {
                                $openQ->whereNull('id_transaksi')->where('tanggal', '<=', $startDate);
                            } else {
                                $openQ->whereRaw('1 = 0');
                            }
                        });
                });

                $this->applyUnitScope($q, $unitId, $startDate);
            });

        $debit = (float) (clone $query)->sum('debit');
        $kredit = (float) (clone $query)->sum('kredit');

        return $isDebitNormal ? ($debit - $kredit) : ($kredit - $debit);
    }

    /**
     * Ambil mutasi bersih akun pada rentang tanggal [fromDate, beforeDate).
     */
    public function getPeriodRangeNetBalance(string $kodeAkun, string $fromDate, string $beforeDate, ?int $unitId = null): float
    {
        if ($fromDate >= $beforeDate) {
            return 0.0;
        }

        $coa = ChartOfAccount::where('kode_akun', $kodeAkun)->first();
        $isDebitNormal = $coa ? ($coa->tipe_saldo_normal === 'Debit') : true;

        $query = JurnalDetail::where('kode_akun', $kodeAkun)
            ->whereHas('journal', function (Builder $q) use ($fromDate, $beforeDate, $unitId) {
                $q->whereNotNull('id_transaksi')
                    ->where('tanggal', '>=', $fromDate)
                    ->where('tanggal', '<', $beforeDate);
                $this->applyUnitScope($q, $unitId);
            });

        $debit = (float) (clone $query)->sum('debit');
        $kredit = (float) (clone $query)->sum('kredit');

        return $isDebitNormal ? ($debit - $kredit) : ($kredit - $debit);
    }

    /**
     * Hitung akumulasi laba/rugi bersih sebelum tanggal tertentu (untuk laba ditahan periode lalu).
     */
    public function getCumulativeNetIncomeBefore(string $beforeDate, ?int $unitId = null): float
    {
        $pendapatanCodes = ChartOfAccount::where('kategori', 'Pendapatan')->pluck('kode_akun');
        $bebanCodes = ChartOfAccount::where('kategori', 'Beban')->pluck('kode_akun');

        $pendapatanQuery = JurnalDetail::whereIn('kode_akun', $pendapatanCodes)
            ->whereHas('journal', function (Builder $q) use ($beforeDate, $unitId) {
                $q->where('tanggal', '<', $beforeDate);
                $this->applyUnitScope($q, $unitId, $beforeDate);
            });

        $bebanQuery = JurnalDetail::whereIn('kode_akun', $bebanCodes)
            ->whereHas('journal', function (Builder $q) use ($beforeDate, $unitId) {
                $q->where('tanggal', '<', $beforeDate);
                $this->applyUnitScope($q, $unitId, $beforeDate);
            });

        $netPendapatan = (float) (clone $pendapatanQuery)->sum('kredit') - (float) (clone $pendapatanQuery)->sum('debit');
        $netBeban = (float) (clone $bebanQuery)->sum('debit') - (float) (clone $bebanQuery)->sum('kredit');

        return $netPendapatan - $netBeban;
    }

    /**
     * Ambil Saldo Awal Kas Tunai BUMDesa / Unit Usaha.
     */
    public function getStartingCashBalance(int $tahun, ?int $bulan = null, ?int $unitId = null): float
    {
        if ($unitId !== null) {
            $unit = UnitUsaha::find($unitId);
            $kodeKas = match ($unit?->kode_unit) {
                'WIFI' => '11-WF',
                'USP' => '11-USP',
                'KEBUN' => '11-KBN',
                default => '111',
            };

            return $this->getStartingBalance($kodeKas, $tahun, $bulan, $unitId);
        }

        return $this->getStartingBalance('111', $tahun, $bulan);
    }

    /**
     * Ambil Saldo Awal Rekening Bank BUMDesa / Unit Usaha.
     */
    public function getStartingBankBalance(int $tahun, ?int $bulan = null, ?int $unitId = null): float
    {
        if ($unitId !== null) {
            $unit = UnitUsaha::find($unitId);
            $kodeBank = match ($unit?->kode_unit) {
                'WIFI' => '12-WF',
                'USP' => '12-USP',
                'KEBUN' => null,
                default => '112',
            };

            return $kodeBank ? $this->getStartingBalance($kodeBank, $tahun, $bulan, $unitId) : 0.0;
        }

        return $this->getStartingBalance('112', $tahun, $bulan);
    }

    /**
     * Hitung mutasi kas & setara kas (masuk & keluar murni di luar pindah buku kas-bank internal).
     *
     * @return array{arus_masuk: float, arus_keluar: float, bersih: float}
     */
    public function getCashAndBankFlow(int $tahun, ?int $bulan = null, ?int $unitId = null): array
    {
        $cashCodes = ['111', '112', '11-WF', '12-WF', '11-USP', '12-USP', '11-KBN'];
        if ($unitId !== null) {
            $unit = UnitUsaha::find($unitId);
            $cashCodes = match ($unit?->kode_unit) {
                'WIFI' => ['11-WF', '12-WF'],
                'USP' => ['11-USP', '12-USP'],
                'KEBUN' => ['11-KBN'],
                default => ['111', '112'],
            };
        }

        $journals = Jurnal::with('details')
            ->whereNotNull('id_transaksi')
            ->whereYear('tanggal', $tahun)
            ->when($bulan !== null && $bulan > 0, fn (Builder $q) => $q->whereMonth('tanggal', $bulan))
            ->when($unitId !== null, function (Builder $q) use ($unitId) {
                $q->whereHas('transaction', fn (Builder $tx) => $tx->where('id_unit', $unitId));
            })
            ->get();

        $masuk = 0.0;
        $keluar = 0.0;

        foreach ($journals as $journal) {
            $cashDetails = $journal->details->whereIn('kode_akun', $cashCodes);
            if ($cashDetails->isEmpty()) {
                continue;
            }

            $debitKas = (float) $cashDetails->sum('debit');
            $kreditKas = (float) $cashDetails->sum('kredit');
            $net = $debitKas - $kreditKas;

            // Pindah buku antar Kas Tunai <-> Bank memiliki net = 0 sehingga tidak menggelembungkan arus kas.
            if ($net > 0.001) {
                $masuk += $net;
            } elseif ($net < -0.001) {
                $keluar += abs($net);
            }
        }

        return [
            'arus_masuk' => $masuk,
            'arus_keluar' => $keluar,
            'bersih' => $masuk - $keluar,
        ];
    }

    /**
     * Generate General Journal (Jurnal Umum) untuk periode dan unit tertentu.
     */
    public function getGeneralJournal(int $tahun, ?int $bulan = null, ?int $unitId = null): Collection
    {
        $query = Jurnal::with(['transaction.unit', 'details.coa'])
            ->whereNotNull('id_transaksi')
            ->whereYear('tanggal', $tahun);

        if ($bulan !== null && $bulan > 0) {
            $query->whereMonth('tanggal', $bulan);
        }

        if ($unitId !== null) {
            $query->whereHas('transaction', function (Builder $q) use ($unitId) {
                $q->where('id_unit', $unitId);
            });
        }

        return $query->orderBy('tanggal', 'asc')
            ->orderBy('id_jurnal', 'asc')
            ->get();
    }

    /**
     * Generate General Ledger (Buku Besar) per Akun lengkap dengan Saldo Awal periode.
     */
    public function getGeneralLedger(int $tahun, ?int $bulan = null, ?int $unitId = null): array
    {
        $accounts = ChartOfAccount::orderBy('kode_akun', 'asc')->get();
        $ledger = [];

        foreach ($accounts as $account) {
            $isBalanceSheetAcc = in_array($account->kategori, ['Aset', 'Aset Lancar', 'Aset Tetap', 'Kewajiban', 'Ekuitas'], true);
            $saldoAwal = $isBalanceSheetAcc
                ? $this->getStartingBalance($account->kode_akun, $tahun, $bulan, $unitId)
                : 0.0;

            $query = JurnalDetail::with('journal')
                ->where('kode_akun', $account->kode_akun)
                ->whereHas('journal', function (Builder $q) use ($tahun, $bulan, $unitId) {
                    $q->whereNotNull('id_transaksi')
                        ->whereYear('tanggal', $tahun);
                    if ($bulan !== null && $bulan > 0) {
                        $q->whereMonth('tanggal', $bulan);
                    }
                    if ($unitId !== null) {
                        $q->whereHas('transaction', function (Builder $tq) use ($unitId) {
                            $tq->where('id_unit', $unitId);
                        });
                    }
                });

            $entries = $query->get()->sortBy(fn ($item) => $item->journal?->tanggal);

            if ($entries->isNotEmpty() || abs($saldoAwal) > 0.001) {
                $runningBalance = $saldoAwal;
                $formattedEntries = [];
                $isDebitNormal = ($account->tipe_saldo_normal === 'Debit');

                if (abs($saldoAwal) > 0.001) {
                    $startLabel = ($bulan !== null && $bulan > 0)
                        ? sprintf('%04d-%02d-01', $tahun, $bulan)
                        : sprintf('%04d-01-01', $tahun);
                    $formattedEntries[] = [
                        'tanggal' => $startLabel,
                        'keterangan' => 'Saldo Awal Periode',
                        'debit' => 0.0,
                        'kredit' => 0.0,
                        'saldo_berjalan' => $runningBalance,
                    ];
                }

                foreach ($entries as $entry) {
                    $d = (float) $entry->debit;
                    $k = (float) $entry->kredit;

                    if ($isDebitNormal) {
                        $runningBalance += ($d - $k);
                    } else {
                        $runningBalance += ($k - $d);
                    }

                    $formattedEntries[] = [
                        'tanggal' => $entry->journal?->tanggal?->format('Y-m-d') ?? '',
                        'keterangan' => $entry->journal?->keterangan ?? '',
                        'debit' => $d,
                        'kredit' => $k,
                        'saldo_berjalan' => (float) $runningBalance,
                    ];
                }

                $ledger[] = [
                    'kode_akun' => $account->kode_akun,
                    'nama_akun' => $account->nama_akun,
                    'kategori' => $account->kategori,
                    'saldo_normal' => $account->tipe_saldo_normal,
                    'saldo_awal' => $saldoAwal,
                    'total_debit' => (float) $entries->sum('debit'),
                    'total_kredit' => (float) $entries->sum('kredit'),
                    'saldo_akhir' => (float) $runningBalance,
                    'mutasi' => $formattedEntries,
                ];
            }
        }

        return $ledger;
    }

    /**
     * Generate Trial Balance (Neraca Saldo) kumulatif s/d akhir periode terpilih.
     */
    public function getTrialBalance(int $tahun, ?int $bulan = null, ?int $unitId = null): array
    {
        $endDate = ($bulan !== null && $bulan > 0)
            ? Carbon::create($tahun, $bulan, 1)->endOfMonth()->format('Y-m-d')
            : sprintf('%04d-12-31', $tahun);

        $accounts = ChartOfAccount::orderBy('kode_akun', 'asc')->get();
        $trialBalance = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($accounts as $account) {
            $query = JurnalDetail::where('kode_akun', $account->kode_akun)
                ->whereHas('journal', function (Builder $q) use ($endDate, $unitId) {
                    $q->where('tanggal', '<=', $endDate);
                    $this->applyUnitScope($q, $unitId, $endDate);
                });

            $sumDebit = (float) (clone $query)->sum('debit');
            $sumKredit = (float) (clone $query)->sum('kredit');

            if ($sumDebit > 0 || $sumKredit > 0) {
                $netDebit = 0.0;
                $netKredit = 0.0;

                if ($account->tipe_saldo_normal === 'Debit') {
                    $net = $sumDebit - $sumKredit;
                    if ($net >= 0) {
                        $netDebit = $net;
                    } else {
                        $netKredit = abs($net);
                    }
                } else {
                    $net = $sumKredit - $sumDebit;
                    if ($net >= 0) {
                        $netKredit = $net;
                    } else {
                        $netDebit = abs($net);
                    }
                }

                if ($netDebit > 0.001 || $netKredit > 0.001) {
                    $trialBalance[] = [
                        'kode_akun' => $account->kode_akun,
                        'nama_akun' => $account->nama_akun,
                        'kategori' => $account->kategori,
                        'debit' => $netDebit,
                        'kredit' => $netKredit,
                    ];

                    $totalDebit += $netDebit;
                    $totalKredit += $netKredit;
                }
            }
        }

        return [
            'accounts' => $trialBalance,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'is_balanced' => abs($totalDebit - $totalKredit) < 0.01,
        ];
    }

    /**
     * Generate SAK ETAP Income Statement (Laporan Laba Rugi).
     */
    public function getIncomeStatement(int $tahun, ?int $bulan = null, ?int $unitId = null): array
    {
        $pendapatanAccounts = ChartOfAccount::where('kategori', 'Pendapatan')->orderBy('kode_akun')->get();
        $bebanAccounts = ChartOfAccount::where('kategori', 'Beban')->orderBy('kode_akun')->get();

        $pendapatanList = [];
        $totalPendapatan = 0.0;

        foreach ($pendapatanAccounts as $acc) {
            $q = JurnalDetail::where('kode_akun', $acc->kode_akun)
                ->whereHas('journal', function (Builder $j) use ($tahun, $bulan, $unitId) {
                    $j->whereNotNull('id_transaksi')
                        ->whereYear('tanggal', $tahun);
                    if ($bulan !== null && $bulan > 0) {
                        $j->whereMonth('tanggal', $bulan);
                    }
                    if ($unitId !== null) {
                        $j->whereHas('transaction', function (Builder $t) use ($unitId) {
                            $t->where('id_unit', $unitId);
                        });
                    }
                });

            $sumKredit = (float) (clone $q)->sum('kredit');
            $sumDebit = (float) (clone $q)->sum('debit');
            $net = $sumKredit - $sumDebit;

            if (abs($net) > 0.001) {
                $pendapatanList[] = [
                    'kode_akun' => $acc->kode_akun,
                    'nama_akun' => $acc->nama_akun,
                    'jumlah' => $net,
                ];
                $totalPendapatan += $net;
            }
        }

        $bebanList = [];
        $totalBeban = 0.0;

        foreach ($bebanAccounts as $acc) {
            $q = JurnalDetail::where('kode_akun', $acc->kode_akun)
                ->whereHas('journal', function (Builder $j) use ($tahun, $bulan, $unitId) {
                    $j->whereNotNull('id_transaksi')
                        ->whereYear('tanggal', $tahun);
                    if ($bulan !== null && $bulan > 0) {
                        $j->whereMonth('tanggal', $bulan);
                    }
                    if ($unitId !== null) {
                        $j->whereHas('transaction', function (Builder $t) use ($unitId) {
                            $t->where('id_unit', $unitId);
                        });
                    }
                });

            $sumDebit = (float) (clone $q)->sum('debit');
            $sumKredit = (float) (clone $q)->sum('kredit');
            $net = $sumDebit - $sumKredit;

            if (abs($net) > 0.001) {
                $bebanList[] = [
                    'kode_akun' => $acc->kode_akun,
                    'nama_akun' => $acc->nama_akun,
                    'jumlah' => $net,
                ];
                $totalBeban += $net;
            }
        }

        $labaBersih = $totalPendapatan - $totalBeban;

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'id_unit' => $unitId,
            'pendapatan' => $pendapatanList,
            'total_pendapatan' => $totalPendapatan,
            'beban' => $bebanList,
            'total_beban' => $totalBeban,
            'laba_bersih' => $labaBersih,
        ];
    }

    /**
     * Generate SAK ETAP Balance Sheet (Neraca) kumulatif s/d akhir periode terpilih.
     */
    public function getBalanceSheet(int $tahun, ?int $bulan = null, ?int $unitId = null): array
    {
        $endDate = ($bulan !== null && $bulan > 0)
            ? Carbon::create($tahun, $bulan, 1)->endOfMonth()->format('Y-m-d')
            : sprintf('%04d-12-31', $tahun);

        $periodStartDate = ($bulan !== null && $bulan > 0)
            ? sprintf('%04d-%02d-01', $tahun, $bulan)
            : sprintf('%04d-01-01', $tahun);

        $asetAccounts = ChartOfAccount::where('kategori', 'like', 'Aset%')->orderBy('kode_akun')->get();
        $kewajibanAccounts = ChartOfAccount::where('kategori', 'Kewajiban')->orderBy('kode_akun')->get();
        $ekuitasAccounts = ChartOfAccount::where('kategori', 'Ekuitas')->orderBy('kode_akun')->get();

        $calcBalance = function ($accounts) use ($endDate, $unitId): array {
            $list = [];
            $total = 0.0;
            foreach ($accounts as $acc) {
                $query = JurnalDetail::where('kode_akun', $acc->kode_akun)
                    ->whereHas('journal', function (Builder $q) use ($endDate, $unitId) {
                        $q->where('tanggal', '<=', $endDate);
                        $this->applyUnitScope($q, $unitId, $endDate);
                    });

                $d = (float) (clone $query)->sum('debit');
                $k = (float) (clone $query)->sum('kredit');

                // Akumulasi penyusutan (saldo normal Kredit di kelompok Aset Tetap) mengurangi nilai buku aset.
                if (str_starts_with($acc->kategori, 'Aset')) {
                    $saldo = ($acc->tipe_saldo_normal === 'Debit') ? ($d - $k) : -($k - $d);
                } else {
                    $saldo = ($acc->tipe_saldo_normal === 'Debit') ? ($d - $k) : ($k - $d);
                }

                if (abs($saldo) > 0.001) {
                    $list[] = [
                        'kode_akun' => $acc->kode_akun,
                        'nama_akun' => $acc->nama_akun,
                        'saldo' => $saldo,
                    ];
                    $total += $saldo;
                }
            }

            return [$list, $total];
        };

        [$asetList, $totalAset] = $calcBalance($asetAccounts);
        [$kewajibanList, $totalKewajiban] = $calcBalance($kewajibanAccounts);
        [$ekuitasList, $totalEkuitasAwal] = $calcBalance($ekuitasAccounts);

        // Akumulasi laba/rugi s/d sebelum awal periode masuk ke laba ditahan agar Neraca selalu seimbang.
        $labaDitahanSebelumnya = $this->getCumulativeNetIncomeBefore($periodStartDate, $unitId);
        if (abs($labaDitahanSebelumnya) > 0.001) {
            $mergedInto315 = false;
            foreach ($ekuitasList as &$eqItem) {
                if ($eqItem['kode_akun'] === '315') {
                    $eqItem['saldo'] += $labaDitahanSebelumnya;
                    $mergedInto315 = true;
                    break;
                }
            }
            unset($eqItem);

            if (! $mergedInto315) {
                $ekuitasList[] = [
                    'kode_akun' => '315',
                    'nama_akun' => 'Akumulasi Laba / Rugi Periode Lalu',
                    'saldo' => $labaDitahanSebelumnya,
                ];
            }
            $totalEkuitasAwal += $labaDitahanSebelumnya;
        }

        $incomeData = $this->getIncomeStatement($tahun, $bulan, $unitId);
        $labaPeriodeBerjalan = $incomeData['laba_bersih'];

        $totalEkuitas = $totalEkuitasAwal + $labaPeriodeBerjalan;
        $totalPassiva = $totalKewajiban + $totalEkuitas;

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'id_unit' => $unitId,
            'aset' => $asetList,
            'total_aset' => $totalAset,
            'kewajiban' => $kewajibanList,
            'total_kewajiban' => $totalKewajiban,
            'ekuitas' => $ekuitasList,
            'laba_periode_berjalan' => $labaPeriodeBerjalan,
            'total_ekuitas' => $totalEkuitas,
            'total_passiva' => $totalPassiva,
            'is_balanced' => abs($totalAset - $totalPassiva) < 0.01,
        ];
    }
}
