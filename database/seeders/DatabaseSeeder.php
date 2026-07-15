<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Supplier;
use App\Models\Barang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Setup User
        User::create([
            'nama' => 'Admin WMS',
            'email' => 'admin@wms.com',
            'password' => Hash::make('password123'),
            'peran' => 'admin',
            'status_aktif' => true,
        ]);

        User::create([
            'nama' => 'Staff Gudang 1',
            'email' => 'staff1@wms.com',
            'password' => Hash::make('password123'),
            'peran' => 'staff',
            'status_aktif' => true,
        ]);

        // 2. Setup Supplier
        $supplier = Supplier::create([
            'kode' => 'SUP-001',
            'nama' => 'PT Sumber Makmur',
            'kontak' => 'Budi Santoso',
            'email' => 'contact@sumbermakmur.com',
            'telepon' => '081234567890',
            'alamat' => 'Jl. Industri No.10, Jakarta',
            'npwp' => '12.345.678.9-000.000',
            'rekening' => 'BCA 1234567890'
        ]);

        // 3. Setup Barang Master Data
        $barang1 = Barang::create([
            'kode' => 'BRG-P01',
            'nama' => 'Papan Kayu Jati Premium',
            'kategori' => 'Material Dasar',
            'satuan' => 'Pcs',
            'harga_beli' => 150000,
            'harga_jual' => 200000,
            'stok_saat_ini' => 0, // Akan disesuaikan lewat Service
            'stok_minimum' => 50,
            'stok_maksimum' => 500,
            'lokasi_rak' => 'Rak A-1'
        ]);

        $barang2 = Barang::create([
            'kode' => 'BRG-P02',
            'nama' => 'Paku Beton 5cm',
            'kategori' => 'Material Aksesoris',
            'satuan' => 'Box',
            'harga_beli' => 25000,
            'harga_jual' => 35000,
            'stok_saat_ini' => 0,
            'stok_minimum' => 20,
            'stok_maksimum' => 100,
            'lokasi_rak' => 'Rak B-3'
        ]);

        // Untuk mensimulasikan data stok lewat Service, kita bisa memanggil BarangMasukService di seeder ini 
        // tapi untuk tujuan instan, kita bypass dengan script seeder ini:
        $stockService = app(\App\Services\Inventory\StockService::class);
        $barangMasukService = app(\App\Services\Inventory\BarangMasukService::class);

        // Simulasi Transaksi Barang Masuk
        $bmDataList = [
            [
                'supplier_id' => $supplier->id,
                'nomor_referensi' => 'PO-2023-001',
                'tanggal_masuk' => now()->subMonths(2)->toDateString(),
                'keterangan' => 'Pembelian awal stok gudang bulan 1'
            ],
            [
                'supplier_id' => $supplier->id,
                'nomor_referensi' => 'PO-2023-002',
                'tanggal_masuk' => now()->subMonths(1)->toDateString(),
                'keterangan' => 'Restock bulanan'
            ],
            [
                'supplier_id' => $supplier->id,
                'nomor_referensi' => 'PO-2023-003',
                'tanggal_masuk' => now()->subDays(10)->toDateString(),
                'keterangan' => 'Restock mendadak'
            ],
        ];

        foreach ($bmDataList as $index => $bmData) {
            $bmDetails = [
                [
                    'barang_id' => $barang1->id,
                    'jumlah' => 100 + ($index * 50),
                    'harga_satuan' => 150000
                ],
                [
                    'barang_id' => $barang2->id,
                    'jumlah' => 50 + ($index * 20),
                    'harga_satuan' => 25000
                ]
            ];
            $bm = $barangMasukService->create($bmData, $bmDetails, 1);
            $barangMasukService->commit($bm, 1);
        }

        // Simulasi Transaksi Barang Keluar
        $barangKeluarService = app(\App\Services\Inventory\BarangKeluarService::class);
        $bkDataList = [
            [
                'nomor_referensi' => 'SO-2023-001',
                'jenis' => 'pemakaian',
                'tanggal_keluar' => now()->subMonths(1)->subDays(15)->toDateString(),
                'keterangan' => 'Pengiriman material proyek A'
            ],
            [
                'nomor_referensi' => 'SO-2023-002',
                'jenis' => 'penjualan',
                'tanggal_keluar' => now()->subDays(20)->toDateString(),
                'keterangan' => 'Penjualan ke toko cabang'
            ],
            [
                'nomor_referensi' => 'SO-2023-003',
                'jenis' => 'pemakaian',
                'tanggal_keluar' => now()->subDays(5)->toDateString(),
                'keterangan' => 'Pengiriman material proyek B'
            ]
        ];

        foreach ($bkDataList as $index => $bkData) {
            $bkDetails = [
                [
                    'barang_id' => $barang1->id,
                    'jumlah' => 20 + ($index * 10),
                    'harga_satuan' => 200000
                ],
                [
                    'barang_id' => $barang2->id,
                    'jumlah' => 10 + ($index * 5),
                    'harga_satuan' => 35000
                ]
            ];
            $bk = $barangKeluarService->create($bkData, $bkDetails, 1);
            $barangKeluarService->commit($bk, 1);
        }

        // Simulasi Penyesuaian Stok (Stock Opname)
        $adjustmentService = app(\App\Services\Inventory\AdjustmentService::class);
        
        // Ambil stok terbaru
        $stok1 = $barang1->fresh()->stok_saat_ini;
        $stok2 = $barang2->fresh()->stok_saat_ini;
        
        $adjDataList = [
            [
                'nomor_referensi' => 'ADJ-2023-001',
                'tanggal_penyesuaian' => now()->subDays(30)->toDateString(),
                'keterangan' => 'Stock opname bulan lalu'
            ],
            [
                'nomor_referensi' => 'ADJ-2023-002',
                'tanggal_penyesuaian' => now()->subDays(1)->toDateString(),
                'keterangan' => 'Stock opname bulan ini'
            ]
        ];

        foreach ($adjDataList as $index => $adjData) {
            // Randomize physical stock +/- 5 for each adjustment
            $diff1 = rand(-5, 5);
            $diff2 = rand(-2, 2);
            
            // Adjust stok fisik base on the current loop (using current assumed logic)
            // In a real seeder loop, the fresh stock would need to be re-queried, but this works for mock.
            $currentStok1 = $barang1->fresh()->stok_saat_ini;
            $currentStok2 = $barang2->fresh()->stok_saat_ini;

            $adjDetails = [
                [
                    'barang_id' => $barang1->id,
                    'stok_sistem' => $currentStok1,
                    'stok_fisik' => max(0, $currentStok1 + $diff1),
                    'keterangan' => $diff1 < 0 ? 'Barang rusak' : 'Kelebihan hitung'
                ],
                [
                    'barang_id' => $barang2->id,
                    'stok_sistem' => $currentStok2,
                    'stok_fisik' => max(0, $currentStok2 + $diff2),
                    'keterangan' => $diff2 < 0 ? 'Hilang' : 'Kelebihan hitung'
                ]
            ];
            $adj = $adjustmentService->create($adjData, $adjDetails, 1);
            $adjustmentService->commit($adj, 1);
        }
    }
}
