# ms-04-retail (Retail Service)

## Cara paling mudah di laptop ini

1. Aktifkan **Laragon** atau **XAMPP**.
2. Tidak perlu menyalakan server database; SQLite lokal digunakan.
3. Double-click [jalankan.bat](jalankan.bat).
4. Jika browser belum terbuka, buka `http://localhost:8083`.
5. Untuk menghentikan aplikasi, tekan `Ctrl+C` pada jendela hitam, lalu tutup jendela.

File `jalankan.bat` otomatis memasang dependency, membuat database, dan menjalankan aplikasi.

Service **Retail** untuk tugas microservices rantai pasok. Bagian ini mencakup tanggung jawab:
- **Kasir (POS)**: transaksi penjualan multi-item, metode bayar tunai/QRIS (simulasi), riwayat & pembatalan.
- **Stok retail**: lihat stok per retail, stok tersedia vs reserved, minimum stok, set/atur stok.
- **Kelola produk**: owner dapat menambah produk dan memperbarui SKU, nama, satuan, harga jual, serta harga modal.
- **Permintaan restock**: buat permintaan restock ke gudang, alur status (REQUESTED → APPROVED → SHIPPED → RECEIVED/CANCELLED), konfirmasi penerimaan menambah stok.
- **Dashboard**: ringkasan omzet/transaksi/laba-rugi (HPP/COGS), penjualan harian, analisis barang terjual, perbandingan antar retail, peringatan stok menipis.

> Dibuat mandiri (standalone) dengan TypeScript, Bun, Express, dan SQLite agar mudah didemokan, serta disiapkan untuk integrasi dengan Gateway/service lain (Commodity, Payment, Warehouse/Distribution) sesuai arsitektur microservice.

## Stack
- TypeScript, Bun, Express (backend)
- SQLite (`bun:sqlite`)
- Frontend statis (HTML/CSS/TypeScript) di folder `public/`
  - Source TypeScript: `public/app.ts`
  - Output browser: `public/app.js` (dibuat otomatis dari `app.ts`)

## Struktur
- `migrations/0001_init.sql` — skema database + data contoh (2 retail, 4 komoditas, stok awal)
- `src/config/db.ts` — koneksi SQLite dan migrasi otomatis
- `src/services/` — logika bisnis TypeScript (retail, stock, sales/POS, restock, dashboard)
- `src/routes/index.ts` — definisi REST API `/api/*`
- `src/server.ts` — bootstrap Express
- `public/` — UI: `login.html`, `index.html` (dashboard), `kasir.html` (POS), `stok.html`, `restock.html`, `produk.html`

## Prasyarat
- Bun 1.4+
- Bun 1.4+ (SQLite sudah tersedia melalui runtime Bun)

## Setup & Menjalankan
1. Install dependency:
   ```bash
   bun install
   ```
2. Buat database dan tabel + seed data:
   ```bash
   Database SQLite dibuat otomatis saat service pertama kali dijalankan.
   ```
   (File ini membuat database `db_retail`, tabel, dan data contoh.)
3. (Opsional) set environment variable jika koneksi DB berbeda:
   - `DB_FILE` (default `database/retail.sqlite`)
   - `PORT` (default `8083`)
4. Jalankan service:
   ```bash
   bun run start
   ```
5. Buka browser: `http://localhost:8083`

Untuk mode pengembangan dengan restart otomatis:
```bash
bun run dev
```

Periksa tipe TypeScript dengan:
```bash
bun run typecheck
```

Di Windows, [jalankan.bat](jalankan.bat) dapat digunakan setelah Bun dan Laragon/XAMPP terpasang.

## Akun Demo (UI)
Login lokal untuk simulasi peran; API memeriksa bearer token demo dan hak akses per peran:
- `kasir` / `123` — role CASHIER (retail-01)
- `manajer` / `123` — role RETAIL_MANAGER (retail-01)
- `owner` / `123` — role OWNER (semua retail)

Sesi demo disimpan di memori server, jadi pengguna perlu login ulang setelah server dimulai ulang. Hak akses menu dan API dibatasi berdasarkan peran dan cabang: kasir dapat mengakses POS dan melihat stok cabangnya; manajer dapat mengelola stok serta permintaan restock cabangnya; owner dapat melihat semua cabang dan mengelola produk. Ini tetap autentikasi demo, bukan pengganti identity provider untuk deployment produksi.

## API Utama
Base URL: `/api`

- **Health/Auth**
  - `GET /health`
  - `POST /auth/login`
- **Retail**
  - `GET /retails`, `GET /retails/:id`, `POST /retails`, `PUT /retails/:id`, `DELETE /retails/:id` (soft deactivate)
- **Commodity & Stok**
  - `GET /commodities`
  - `POST /commodities` `{ sku, name, unit, selling_price, cost_price }`
  - `PUT /commodities/:id` `{ sku, name, unit, selling_price, cost_price }`
  - `GET /stocks?retail_id=`
  - `POST /stocks` `{ retail_id, commodity_id, quantity?, min_stock? }`
- **POS / Sales**
  - `POST /sales` `{ retail_id, cashier_name?, payment_method?, status?, items:[{commodity_id, quantity}] }` — membuat transaksi (default COMPLETED), validasi & potong stok atomik, hitung total dari harga/HPP komoditas, beri warning jika stok menipis.
  - `GET /sales?retail_id=&status=&from=&to=&limit=`
  - `GET /sales/:id`
  - `POST /sales/:id/pay` — selesaikan transaksi PENDING (release reservasi → deduct)
  - `POST /sales/:id/cancel` — batalkan (kembalikan stok jika COMPLETED, lepas reservasi jika PENDING)
  - `POST /kasir-jual` — endpoint kompatibilitas UI lama
- **Restock Request**
  - `POST /restock-requests` `{ retail_id, requested_by?, note?, items:[{commodity_id, quantity}] }`
  - `GET /restock-requests?retail_id=&status=`
  - `GET /restock-requests/:id`
  - `POST /restock-requests/:id/status` `{ status }` (REQUESTED→APPROVED→SHIPPED→RECEIVED/CANCELLED; RECEIVED menambah stok)
  - `POST /restock-requests/:id/confirm` — konfirmasi penerimaan (set RECEIVED)
- **Dashboard**
  - `GET /dashboard/overview?retail_id=&from=&to=` — transaksi, omzet, COGS, laba, rata-rata, item terjual, tren harian, stok menipis
  - `GET /dashboard/retails/compare?from=&to=` — perbandingan laba-rugi per retail
  - `GET /dashboard/items/analysis?retail_id=&from=&to=&limit=` — analisis barang terjual (qty, omzet, laba)

## Catatan Integrasi Microservice
- Dalam arsitektur penuh, request dari klien masuk lewat **Gateway** (JWT, otorisasi per peran, `X-Retail-Id`) dan komunikasi antar service via REST/event (RabbitMQ) sesuai SRS.
- Service ini sudah memisahkan concern (POS/sales, stock, restock, dashboard) dan memakai transaksi DB + `SELECT ... FOR UPDATE` untuk mencegah oversell pada stok.
- Untuk integrasi lanjutan: harga/HPP dapat diambil dari service **Commodity**, pembuatan/konsolidasi pembayaran dari **Payment** (`payment.paid/failed`), dan permintaan/pengiriman barang disinkronkan dengan **Warehouse/Distribution** melalui event/status (mis. `retail.stock.low`, `restock.requested`, `shipment.delivered`).
