<?php

namespace Database\Seeders;

use App\Models\MasterEntriUnit;
use App\Models\UnitUsaha;
use Illuminate\Database\Seeder;

class MasterEntriUnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wifi = UnitUsaha::where('kode_unit', 'WIFI')->first();
        $usp = UnitUsaha::where('kode_unit', 'USP')->first();
        $kebun = UnitUsaha::where('kode_unit', 'KEBUN')->first();

        // 1. Data Pelanggan Resmi Unit WiFi
        if ($wifi) {
            $wifiCustomers = [
                [
                    'kode' => 'WF-01',
                    'nama' => 'Ibu Lia',
                    'dusun' => 'Dusun 1 RT 02',
                    'paket' => '3 MBps',
                    'nominal' => 175000,
                    'jasa' => 168000,
                    'safety' => 7000,
                    'hp' => '0812-7589-1120',
                ],
                [
                    'kode' => 'WF-02',
                    'nama' => 'Pak Budi Utomo',
                    'dusun' => 'Dusun 2 RT 05',
                    'paket' => '5 MBps',
                    'nominal' => 250000,
                    'jasa' => 243000,
                    'safety' => 7000,
                    'hp' => '0813-6472-8819',
                ],
                [
                    'kode' => 'WF-03',
                    'nama' => 'Arif Hidayat',
                    'dusun' => 'Dusun 1 RT 01',
                    'paket' => '2 MBps',
                    'nominal' => 100000,
                    'jasa' => 93000,
                    'safety' => 7000,
                    'hp' => '0852-9811-3456',
                ],
                [
                    'kode' => 'WF-04',
                    'nama' => 'Haji Herman',
                    'dusun' => 'Dusun 3 RT 01',
                    'paket' => '10 MBps',
                    'nominal' => 350000,
                    'jasa' => 343000,
                    'safety' => 7000,
                    'hp' => '0821-6654-9900',
                ],
                [
                    'kode' => 'WF-05',
                    'nama' => 'Siti Aminah',
                    'dusun' => 'Dusun 2 RT 03',
                    'paket' => '3 MBps',
                    'nominal' => 175000,
                    'jasa' => 168000,
                    'safety' => 7000,
                    'hp' => '0853-4412-7721',
                ],
                [
                    'kode' => 'WF-06',
                    'nama' => 'Dedi Sujarwo',
                    'dusun' => 'Dusun 1 RT 04',
                    'paket' => '5 MBps',
                    'nominal' => 250000,
                    'jasa' => 243000,
                    'safety' => 7000,
                    'hp' => '0812-3345-6678',
                ],
                [
                    'kode' => 'WF-07',
                    'nama' => 'Eko Prasetyo',
                    'dusun' => 'Dusun 3 RT 02',
                    'paket' => '2 MBps',
                    'nominal' => 100000,
                    'jasa' => 93000,
                    'safety' => 7000,
                    'hp' => '0813-7765-4432',
                ],
                [
                    'kode' => 'WF-08',
                    'nama' => 'Akop',
                    'dusun' => 'Dusun 2 RT 01',
                    'paket' => '3 MBps',
                    'nominal' => 175000,
                    'jasa' => 168000,
                    'safety' => 7000,
                    'hp' => '0812-6632-1144',
                ],
                [
                    'kode' => 'WF-09',
                    'nama' => 'Juren',
                    'dusun' => 'Dusun 1 RT 03',
                    'paket' => '3 MBps',
                    'nominal' => 175000,
                    'jasa' => 168000,
                    'safety' => 7000,
                    'hp' => '0852-7788-9922',
                ],
                [
                    'kode' => 'WF-10',
                    'nama' => 'Sucipto',
                    'dusun' => 'Dusun 3 RT 04',
                    'paket' => '3 MBps',
                    'nominal' => 175000,
                    'jasa' => 168000,
                    'safety' => 7000,
                    'hp' => '0822-8811-2233',
                ],
            ];

            foreach ($wifiCustomers as $c) {
                MasterEntriUnit::updateOrCreate(
                    [
                        'id_unit' => $wifi->id_unit,
                        'nama' => $c['nama'],
                    ],
                    [
                        'jenis_entri' => 'pelanggan_wifi',
                        'kode_referensi' => $c['kode'],
                        'kategori_sub' => $c['dusun'],
                        'nominal_standar' => $c['nominal'],
                        'nominal_tambahan' => $c['safety'],
                        'metadata' => [
                            'paket' => $c['paket'],
                            'biaya_jasa' => $c['jasa'],
                            'safety_peralatan' => $c['safety'],
                            'no_hp' => $c['hp'],
                        ],
                        'is_active' => true,
                    ]
                );
            }
        }

        // 2. Data Pemanfaat Resmi Unit USP (Simpan Pinjam)
        if ($usp) {
            $uspBeneficiaries = [
                [
                    'kode' => 'SPPK-001',
                    'nama' => 'Ibu Halimah',
                    'usaha' => 'Warung Sembako & Makanan Ringan',
                    'pokok' => 500000,
                    'bunga' => 10000,
                    'hp' => '0812-3456-7890',
                ],
                [
                    'kode' => 'SPPK-002',
                    'nama' => 'Pak Rahmad Hidayat',
                    'usaha' => 'Bengkel Motor & Tambal Ban',
                    'pokok' => 1000000,
                    'bunga' => 20000,
                    'hp' => '0813-9876-5432',
                ],
                [
                    'kode' => 'SPPK-003',
                    'nama' => 'Bu Maryam Ulfa',
                    'usaha' => 'Penjahit Pakaian & Konveksi Rumahan',
                    'pokok' => 750000,
                    'bunga' => 15000,
                    'hp' => '0852-1122-3344',
                ],
                [
                    'kode' => 'SPPK-004',
                    'nama' => 'Pak Joko Susilo',
                    'usaha' => 'Peternak Ayam Kampung',
                    'pokok' => 1500000,
                    'bunga' => 30000,
                    'hp' => '0821-5566-7788',
                ],
                [
                    'kode' => 'SPPK-005',
                    'nama' => 'Ibu Rosmini',
                    'usaha' => 'Usaha Olahan Keripik Nanas',
                    'pokok' => 600000,
                    'bunga' => 12000,
                    'hp' => '0853-9988-7766',
                ],
            ];

            foreach ($uspBeneficiaries as $u) {
                MasterEntriUnit::updateOrCreate(
                    [
                        'id_unit' => $usp->id_unit,
                        'nama' => $u['nama'],
                    ],
                    [
                        'jenis_entri' => 'pemanfaat_usp',
                        'kode_referensi' => $u['kode'],
                        'kategori_sub' => $u['usaha'],
                        'nominal_standar' => $u['pokok'],
                        'nominal_tambahan' => $u['bunga'],
                        'metadata' => [
                            'jenis_usaha' => $u['usaha'],
                            'angsuran_pokok' => $u['pokok'],
                            'nominal_bunga' => $u['bunga'],
                            'no_hp' => $u['hp'],
                        ],
                        'is_active' => true,
                    ]
                );
            }
        }

        // 3. Data Komoditas Resmi Unit Perkebunan
        if ($kebun) {
            $kebunCommodities = [
                [
                    'kode' => 'KBN-01',
                    'nama' => 'Nanas Madu Super Grade A',
                    'kategori' => 'Hasil Panen Utama',
                    'harga' => 3500,
                    'satuan' => 'Buah',
                ],
                [
                    'kode' => 'KBN-02',
                    'nama' => 'Nanas Standar Pasar Grade B',
                    'kategori' => 'Hasil Panen Standar',
                    'harga' => 3000,
                    'satuan' => 'Buah',
                ],
                [
                    'kode' => 'KBN-03',
                    'nama' => 'Bibit Nanas Unggul Siap Tanam',
                    'kategori' => 'Bibit Pertanian',
                    'harga' => 1500,
                    'satuan' => 'Batang',
                ],
                [
                    'kode' => 'KBN-04',
                    'nama' => 'Pupuk Organik Kompos Gambut',
                    'kategori' => 'Produk Sampingan',
                    'harga' => 20000,
                    'satuan' => 'Karung 25kg',
                ],
            ];

            foreach ($kebunCommodities as $k) {
                MasterEntriUnit::updateOrCreate(
                    [
                        'id_unit' => $kebun->id_unit,
                        'nama' => $k['nama'],
                    ],
                    [
                        'jenis_entri' => 'komoditas_kebun',
                        'kode_referensi' => $k['kode'],
                        'kategori_sub' => $k['kategori'],
                        'nominal_standar' => $k['harga'],
                        'nominal_tambahan' => 0,
                        'metadata' => [
                            'satuan' => $k['satuan'],
                            'harga_satuan' => $k['harga'],
                        ],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
