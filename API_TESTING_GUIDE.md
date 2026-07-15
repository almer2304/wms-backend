# Panduan Pengujian API: Warehouse Management System (WMS)

Gunakan file ini sebagai rujukan atau Anda bisa meng-*import* strukturnya bila Anda membuat koleksi di **Postman/Insomnia**. 

Semua endpoint berawalan: `http://localhost:8000/api/v1`

---

## 1. Autentikasi (Dapatkan Token)
Semua API (kecuali Webhook) dilindungi oleh *Sanctum Middleware*. Anda wajib *Login* untuk mendapatkan *Bearer Token*.  
Telah disediakan satu *user default* di dalam Database dari hasil `migrate:fresh --seed`.

- **Endpoint**: `POST /login`
- **Body JSON**:
  ```json
  {
      "email": "admin@wms.com",
      "password": "password123"
  }
  ```
- **Response**: Anda akan menerima string `"token": "1|xxxx"`.
- **Tindakan Lanjutan**: *Copy* token tersebut, lalu pada setiap percobaan rute di bawah ini, masuk ke Tab **Authorization** di Postman -> **Type: Bearer Token**, lalu *Paste* kodenya.

---

## 2. Master Data: Barang

> Headers: `Authorization: Bearer <token_anda>`, `Accept: application/json`

**A. Tambah Barang Baru**
- **Endpoint**: `POST /barang`
- **Body JSON**:
  ```json
  {
      "kode": "BRG-T01",
      "nama": "Semen Tiga Roda 50kg",
      "kategori": "Material Dasar",
      "satuan": "Sak",
      "harga_beli": 48000,
      "harga_jual": 55000,
      "stok_minimum": 10,
      "stok_maksimum": 500
  }
  ```

**B. Lihat Semua Barang**
- **Endpoint**: `GET /barang`
 *(Otomatis ter-paginasi beserta detail Supplier/Kategori).*

---

## 3. Modul Transaksi: Barang Masuk (Restock Gudang)

Proses transaksi wajib melewati 2 tahapan: **Drafting** lalu **Commit**.

**A. Buat Draft Barang Masuk**
- **Endpoint**: `POST /barang-masuk`
- **Body JSON**:
  *(Pastikan id supplier & barang yang valid)*
  ```json
  {
      "supplier_id": 1,
      "nomor_referensi": "PO-TEST-001",
      "tanggal_masuk": "2023-11-01",
      "keterangan": "Pembelian Semen Bulanan",
      "details": [
          {
              "barang_id": 1,
              "jumlah": 50,
              "harga_satuan": 48000
          }
      ]
  }
  ```
- **Response**: Mengembalikan ID Transaksi Draft (Misal: `id = 1`). Tapi STOK fisik **belum** bertambah disini.

**B. Selesaikan Transaksi (Commit & Mutasi Stok)**
- **Endpoint**: `POST /barang-masuk/{id}/commit` 
  *(Ganti {id} dengan ID Draft yang dibuat di atas)*
- **Body**: *Kosong (Tidak memerlukan Body payload)*
- **Response**: Modul *StockService* akan bekerja secara ajaib. Pemotongan/Penyuntikan MySQL *MutEx* dijalankan, dan Anda akan melihat *Ledger Transaksi Stok* ter-update!

---

## 4. Modul Transaksi: Penyesuaian Stok (Opname)

**A. Buat Draft Pengecekan Fisik Gudang**
- **Endpoint**: `POST /penyesuaian-stok`
- **Body JSON**:
  ```json
  {
      "nomor_referensi": "OPNAME-OKT-2023",
      "tanggal_penyesuaian": "2023-10-31",
      "keterangan": "Selisih semen pecah saat ditaruh",
      "details": [
          {
              "barang_id": 1,
              "stok_sistem": 50,
              "stok_fisik": 48
          }
      ]
  }
  ```
**B. Finalisasi Penyesuaian**
- **Endpoint**: `POST /penyesuaian-stok/{id}/commit`
- **Penjelasan**: Jika `stok_fisik < stok_sistem`, Stok gudang otomatis dikurangi.

---

## 5. Sinkronisasi POS Kasir (Aman Tanpa Token Auth)

Rute ini dikhususkan agar Kasir/POS independen dapat berinteraksi ke Gudang langsung, tanpa dipusingkan _Bearers_ (Melainkan _Shared Secret Key_).

**A. Tarik Info Stok untuk Aplikasi Kasir**
- **Endpoint**: `GET /produk/untuk-kasir`
- **Headers:** `Accept: application/json`
- **Response**: Mengembalikan seluruh barang dengan sisa Stok > 0.

**B. Pengiriman Otomatis (Webhook Penjualan)**
- **Endpoint**: `POST /webhook/penjualan`
- **Headers Wajib**: `X-Webhook-Secret: RahasiaKita` *(Tulis "RahasiaKita" sesuai apa yang Anda atur di `.env` `KASIR_WEBHOOK_SECRET`)*
- **Body JSON**:
  ```json
  {
      "order_id": "POS-CASH-7719",
      "items": [
          {
              "sku": "BRG-T01",
              "qty": 2
          }
      ]
  }
  ```
- **Penjelasan**: Berkat sistem **Idempotency**, jika Kasir mengirimkan Event ini 20x secara tak sengaja, hanya Event urutan 1 yang akan memotong Stok WMS Anda.

---

## 6. Laporan (Dashboard Analytics)

Data-data yang siap dilahap oleh Tabel Chart atau *Widget Dashboard Frontend* React/Next Anda.

**A. Dashboard Real-Time (Cepat Berkat Redis Local Cache)**
- **Endpoint**: `GET /laporan/dashboard`

**B. Laporan Mutasi Historical Per-Barang**
- **Endpoint**: `GET /laporan/mutasi-stok/1?start_date=2023-01-01&end_date=2023-12-31`
- **Response**: Array padat riwayat Polymorphic dari dari semua pemotongan (`BarangMasuk`, `BarangKeluar`, Penyesuaian Kasir) berdasarkan tanggalnya!

---
*Happy Testing!* 🥂
