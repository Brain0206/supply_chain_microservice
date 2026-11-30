# Supply Chain Microservice

Sistem rantai pasok berbasis microservice yang mencakup alur **pembeli → retail → warehouse → supplier**. Pembeli membayar di retail secara tunai atau QRIS (simulasi). Bila stok retail menipis, manajer retail meminta restock ke warehouse dan barang dikirim melalui distribusi. Bila stok warehouse habis, warehouse memesan ke supplier. Dashboard menampilkan penjualan, laba-rugi, dan analisis barang terjual untuk seluruh retail maupun per retail.

> **Status**: ketujuh service dapat dijalankan secara lokal. Gateway (`ms_01_gateaway`, Laravel + Livewire) menyediakan API dan satu-satunya antarmuka web; service lain adalah microservice API tanpa UI. Dokumen desain tetap menjadi acuan.

## Arsitektur singkat

| No | Service | Tanggung jawab |
|---|---|---|
| 01 | Gateway (`ms_01_gateaway`) | Antarmuka web, autentikasi JWT, otorisasi per peran, routing |
| 02 | Commodity | Master barang, kategori, harga jual, dan HPP |
| 03 | Payment | Pembayaran tunai dan QRIS (simulasi) |
| 04 | Retail | Kasir (POS), stok retail, permintaan restock, dashboard |
| 05 | Distribution | Pengiriman dari warehouse ke retail |
| 06 | Warehouse | Stok gudang, pemenuhan restock, pemesanan ke supplier |
| 07 | Supplier (`ms_07_supplyer`) | Master supplier dan purchase order |

Prinsip desain:
- Setiap service memiliki database sendiri (lokal: file SQLite untuk setiap service); bahasa pemrograman bebas per service.
- Klien hanya mengakses sistem lewat Ferron (web server/reverse proxy) dan Gateway.
- Komunikasi sinkron memakai REST; perubahan status antar service memakai event melalui RabbitMQ. Alternatif tanpa RabbitMQ dijelaskan di SRS global bagian 4.2.
- Deployment tanpa Docker: tiap service berjalan sebagai service systemd.

Nama folder `ms_01_gateaway` dan `ms_07_supplyer` sengaja dipertahankan sesuai repositori; di dokumen ditulis *Gateway* dan *Supplier*.

## Pemasangan dan menjalankan (lokal)

Skrip di folder `scripts/` tersedia untuk Linux/macOS (`.sh`) dan Windows (`.ps1`).

### 1. Prasyarat

| Kebutuhan | Dipakai untuk |
|---|---|
| PHP 8.3+ (diuji 8.6) dengan `pdo_sqlite`, `curl` | Gateway, Warehouse, Supplier |
| [Pun](https://punphp.com/docs) (Linux/macOS) | dependency PHP, menjalankan skrip `composer.json`, format, analisis |
| [Composer](https://getcomposer.org) (hanya Windows) | pengganti Pun, karena Pun belum tersedia untuk Windows |
| [Bun](https://bun.sh) 1.4+ | Commodity, Payment, Retail |
| [uv](https://docs.astral.sh/uv/) (Python 3.12+) | Distribution |
| `openssl`, `curl` (Linux/macOS) | membuat token, pemeriksaan |

Memasang Pun (Linux/macOS):

```
curl -fsSL https://punphp.com/install | sh
export PATH="$HOME/.pun/bin:$PATH"
```

Di Windows, Pun hanya bisa dipakai lewat WSL (ikuti langkah Linux di dalamnya). Tanpa WSL, pasang Composer; skrip `.ps1` memakai `pun` bila ada dan `composer` bila tidak. Keduanya membaca `composer.json` dan `composer.lock` yang sama.

### 2. Pasang

Linux/macOS:

```bash
scripts/setup.sh
```

Windows (PowerShell, dari folder utama repositori):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1
```

Skrip ini memasang dependency, membuat file `.env` yang belum ada (nilai yang sudah diisi tidak ditimpa), membuat kunci dan token, menyalin `JWT_SECRET` ke Commodity, menjalankan migrasi dan seeder Gateway, serta membuat database SQLite berisi data contoh. Tidak ada server database yang perlu disiapkan. `scripts/setup.sh --fresh` (Windows: `scripts\setup.ps1 -Fresh`) mengulang database service ms_02 sampai ms_07 dari awal; database Gateway (`ms_01_gateaway/database/gateway.sqlite`, berisi user) tidak dihapus. Untuk mengulangnya: jalankan `pun composer run db-fresh` di folder `ms_01_gateaway` (Windows tanpa Pun: `composer run db-fresh`).

### 3. Jalankan

Linux/macOS:

```bash
scripts/dev.sh
```

Windows:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\dev.ps1
```

Buka **http://127.0.0.1:8000** untuk antarmuka web. Tekan `Ctrl+C` untuk menghentikan semua service. Log ada di `logs/`.

> Skrip `.ps1` sudah diuji dengan PowerShell 7.7 di Linux, belum di Windows maupun Windows PowerShell 5.1. Gateway di Windows memakai satu worker PHP karena `PHP_CLI_SERVER_WORKERS` tidak didukung di sana.

| Service | Alamat | Perintah bila dijalankan sendiri (dari folder service) |
|---|---|---|
| Gateway (UI dan API) | :8000 | `pun composer run serve` |
| Commodity | :8081 | `bun run start` |
| Payment | :8082 | `bun run start` |
| Retail | :8083 | `bun run start` |
| Distribution | :8084 | `uv run app.py` |
| Warehouse | :8085 | `pun composer run serve` |
| Supplier | :8086 | `pun composer run serve` |

Di Windows tanpa Pun, ganti `pun composer run` dengan `composer run`. Pun tidak menjalankan PHP sendiri; PHP tetap harus terpasang.

### Akun demo

| Username | Peran | Menu yang tampil |
|---|---|---|
| `owner` | OWNER | semua service |
| `cashier` | CASHIER | Komoditas, Pembayaran, Retail (kasir) |
| `retail_manager` | RETAIL_MANAGER | Komoditas, Pembayaran, Retail, Distribusi |
| `warehouse_manager` | WAREHOUSE_MANAGER | Komoditas, Retail (restock), Distribusi, Gudang, Supplier |
| `supplier_admin` | SUPPLIER_ADMIN | Supplier |
| `courier` | COURIER | Distribusi |

Password `owner` diambil dari `OWNER_PASSWORD` (bawaan `.env.example`: `ChangeMe-123!`). Password akun lain dari `DEMO_PASSWORD` (bawaan: `Demo-123!`). Akun demo tidak dibuat bila `APP_ENV=production`. Ganti semua password di luar pengujian lokal.

### Pengujian dan pemeriksaan kode

Linux/macOS:

```bash
(cd ms_01_gateaway && pun composer run test)    # API, seeder, dan UI (SQLite di memori)
(cd ms_07_supplyer && pun composer run test)    # alur purchase order
(cd ms_01_gateaway && pun format --test && pun analyse)
```

Windows (PowerShell):

```powershell
composer run test -d ms_01_gateaway
composer run test -d ms_07_supplyer
```

`pun format` dan `pun analyse` hanya tersedia di Linux/macOS (atau WSL).

Semua file PHP memakai `declare(strict_types=1);`.

### Batasan saat ini

- Antarmuka web hanya ada di Gateway dan memanggil API tiap service secara langsung. Rute proxy `/api/<service>/*` Gateway belum cocok dengan path dan autentikasi sebagian besar service.
- Event antar service (RabbitMQ/outbox) belum tersambung; tiap service diuji dengan data contohnya sendiri.
- API Payment, Retail, dan Distribution tidak memiliki autentikasi sendiri. Jalankan hanya di `127.0.0.1` atau jaringan tepercaya.
- `pun analyse` masih melaporkan 5 temuan lama di `AuthService` dan tesnya.

## Dokumentasi

Mulailah dari dokumen global, lalu lanjut ke service yang relevan.

- **Global**: [documentation/software_requirement_specification.md](documentation/software_requirement_specification.md) berisi skenario, aktor, arsitektur, kebutuhan, katalog event, panduan pembuatan, dan strategi pengembangan paralel. Versi PDF gabungan seluruh dokumen: [documentation/supply_chain_microservice_SRS_lengkap.pdf](documentation/supply_chain_microservice_SRS_lengkap.pdf).
- **Per service** (fungsi, endpoint, model data, event, dan cara pembuatan):
  - [ms_01_gateaway](ms_01_gateaway/documentation/software_requirement_specification.md)
  - [ms_02_commodity](ms_02_commodity/documentation/software_requirement_specification.md)
  - [ms_03_payment](ms_03_payment/documentation/software_requirement_specification.md)
  - [ms_04_retail](ms_04_retail/documentation/software_requirement_specification.md)
  - [ms_05_distribution](ms_05_distribution/documentation/software_requirement_specification.md)
  - [ms_06_warehouse](ms_06_warehouse/documentation/software_requirement_specification.md)
  - [ms_07_supplyer](ms_07_supplyer/documentation/software_requirement_specification.md)

Diagram (use case, ER, sequence, activity, state, komponen, deployment) ditulis dalam PlantUML (`.puml`) dan dirender ke `.svg` di folder `documentation` masing-masing. Setiap SRS juga memuat gambar diagramnya di bagian "Lampiran Gambar Diagram".

## Membuat ulang diagram

Setelah mengubah file `.puml`, render ulang dengan [PlantUML](https://plantuml.com):

```
plantuml -tsvg <file>.puml
```

Untuk memeriksa sintaks saja: `plantuml -checkonly <file>.puml`. File `.svg` dan PDF tidak diperbarui otomatis, jadi buat ulang keduanya setelah dokumen berubah.

## Nilai Kelompok

|Kelompok         |P1|P2|P3|P4|P5|P6|P7|P8|P9|P10|
|-----------------|--|--|--|--|--|--|--|--|--|---|   
|Naga Hitam       |10|  |10|  |  |  |  |  |  |   |
|Mawar Beracun    |10|  |10|  |  |  |  |  |  |   |
|Penampungan Ummat|  |  |10|  |  |  |  |  |  |   |
|Gas Pol          |10|  |10|  |  |  |  |  |  |   |
