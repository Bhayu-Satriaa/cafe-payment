# ☕ Cafe Santuy — POS & Ordering System

Sistem kasir & pemesanan cafe berbasis web untuk bisnis menengah ke atas. Mendukung pemesanan mandiri pelanggan via QR meja/takeaway, kitchen display (KDS) dengan **multi-staff & station**, open bill dine-in, pembayaran QRIS dinamis & tunai, manajemen menu/meja/karyawan, laporan keuangan, dan tagihan platform — dengan **4 role**: **Kasir, Dapur, Owner, Superadmin**.

> Single-tenant (satu cafe). Dibangun dengan Laravel 13 + Blade + Tailwind.

---

## 📑 Daftar Isi

1. [Fitur](#-fitur)
2. [Sistem Kitchen Station](#-sistem-kitchen-station)
3. [Alur Pemesanan & Pembayaran](#-alur-pemesanan--pembayaran)
4. [Tech Stack](#️-tech-stack)
5. [Quick Start (Docker)](#-quick-start-docker)
6. [Instalasi Manual](#-instalasi-manual-tanpa-docker)
7. [Akun & Data Awal (Seed)](#-akun--data-awal-seed)
8. [Konfigurasi Penting](#-konfigurasi-penting)
9. [Sistem Notifikasi Suara](#-sistem-notifikasi-suara)
10. [Hak Akses per Role](#-hak-akses-per-role)
11. [Perintah CLI](#-perintah-cli-manajemen-akun)
12. [Struktur Proyek](#-struktur-proyek)
13. [Deploy Produksi](#-deploy-produksi)
14. [Testing](#-testing)

---

## ✨ Fitur

### 🧑‍🍳 Pelanggan (Tanpa Login)
- **Scan QR meja** → buka menu → pesan → bayar. Atau **Takeaway** lewat halaman `/takeaway`.
- Tampilan menu kartu modern, filter kategori (pill), gambar dengan hover.
- **Wajib isi nama & nomor HP** (disimpan di `localStorage` untuk auto-isi berikutnya).
- Kustomisasi per item: **ukuran** (selisih harga otomatis), level gula, hot/cold, rasa, **add-ons**.
- Modal **Konfirmasi Pesanan** menampilkan batas waktu auto-batal sesuai pengaturan owner.
- Pilihan bayar:
  - **QRIS** → bayar lewat aplikasi (scan QR dinamis dengan nominal unik), lalu menunggu verifikasi kasir.
  - **Bayar di kasir (tunai)** → tunjukkan nomor pesanan ke kasir.
- **Verifikasi nomor HP** sebelum melihat status (cegah akses pesanan orang lain).
- **Status realtime** (polling 5 detik), countdown batas pembayaran (jika diatur).
- **Cek Pesanan** (`/cek-pesanan`): lihat semua pesanan 7 hari terakhir cukup dengan nomor HP.
- **Simpan struk** (gambar PNG) untuk pesanan yang sudah selesai.

### 🏪 Kasir
- **Dashboard "Pesanan Aktif"** realtime dengan rincian harga per item (dasar → ukuran → add-on → total).
- **Verifikasi pembayaran QRIS** (cek keabsahan transaksi) — disertai **notifikasi suara**.
- **Terima pembayaran tunai** untuk pesanan meja/takeaway (pesanan masuk antrian *Siapkan* setelah dibayar).
- Alur status: *Siapkan → Tandai Siap → Selesai*.
- **Open Bill** dine-in: buat bill per meja, tambah item kapan saja, bayar saat *close* (langsung selesai).
- **Order langsung** (walk-in) tanpa meja.
- **CRUD Menu, Kategori & Add-on** (termasuk ukuran/size, gula, hot/cold, rasa, upload gambar).
- **Kelola Meja**: tambah/edit/hapus + cetak QR.
- **Riwayat** transaksi (filter tanggal, sembunyikan yang dibatalkan, cetak resi).

### 🍳 Dapur (Kitchen Display) — Multi-Staff & Station
- **Multi-staff** dengan sistem station: **Bar (Minuman)**, **Kitchen (Makanan)**, **All (Helper)**.
- **Batch cooking queue** — tampil per item (bukan per order), diurutkan berdasarkan jumlah terbanyak.
- **Filter otomatis per station**:
  - **Bar staff** → hanya lihat item minuman (Kopi, Non Coffee, Teh)
  - **Kitchen staff** → hanya lihat item makanan (Makanan Utama, Snack)
  - **Helper (All)** → lihat semua item dari semua station
- **Tombol "Selesai xN"** untuk mark batch sekaligus (misal: "Selesai x4" untuk semua Nasi Uduk).
- **Breakdown per meja** → tampil asal item (contoh: "Meja 01: 3 · Meja 02: 1").
- **Timer elapsed** per batch (warna: hitam < 5 menit, kuning < 10 menit, merah > 10 menit).
- **Notifikasi suara** saat batch baru masuk ke station.
- **Order status** otomatis ke `ready` ketika SEMUA item (lintas station) sudah selesai.

### 👑 Owner
- **Dashboard**: pendapatan hari ini/minggu/bulan + fee, grafik 7 hari, metode pembayaran, pesanan hari ini (dengan fee).
- **Laporan keuangan**: filter tanggal, **tombol Detail per transaksi** (rincian item lengkap), export CSV.
- **Trend Menu**: menu & add-on terlaris, jam sibuk, breakdown kategori.
- **Tagihan Platform**: riwayat tagihan bulanan + **preview bulan berjalan** (belum bisa dibayar sampai bulan berikutnya).
- **Kelola Karyawan**:
  - Tambah Kasir/Dapur, edit, toggle aktif, reset password, hapus (setelah dinonaktifkan).
  - **Assign station** untuk staff dapur: Bar (Minuman), Kitchen (Makanan), atau All (Helper).
- **Kelola Menu / Meja** (sama seperti kasir).
- **Upload QRIS**: auto-decode payload dari gambar QR.
- **Pengaturan Cafe**: nama cafe, logo, alamat, WiFi, warna tema, teks landing, desain & ukuran QR, nada notifikasi, jam operasional, **batas waktu auto-batal (QRIS & tunai)**.

### 🔐 Superadmin
- **Dashboard global**: total owner, kasir, pesanan, pendapatan.
- **Kelola owner**: buat/edit, toggle aktif, reset password.
- **Transaksi semua** (filter, **modal detail rincian**, export CSV).
- **Tagihan**: verifikasi pembayaran owner + **preview bulan berjalan** tiap owner; atur QRIS billing platform.
- **Audit Log**: filter aksi & entitas (menyimpan nilai lama & baru).

---

## 🍳 Sistem Kitchen Station

### Konsep

Sistem dapur menggunakan **batch cooking queue** — setiap staff dapur hanya melihat item yang relevan dengan station-nya, dan item dikelompokkan berdasarkan nama (bukan per order).

### Station Assignment

Station ditentukan otomatis berdasarkan `menu_categories.type`:

| `menu_categories.type` | Station | Contoh Menu |
|------------------------|---------|-------------|
| `drinks` | Bar | Es Kopi Susu, Americano, Matcha Latte, Es Teh Manis |
| `food` | Kitchen | Nasi Goreng, Mie Ayam, Roti Bakar, Pisang Goreng |

### Staff Assignment

Owner mengatur station setiap staff dapur via **Owner → Karyawan**:

| Station | Fungsi | Yang Dilihat di KDS |
|---------|--------|---------------------|
| `bar` | Barista | Hanya item minuman |
| `kitchen` | Cook | Hanya item makanan |
| `all` | Helper | Semua item |

### Alur Batch Cooking

**Contoh Pesanan:**
- Meja 01: 1 Americano, 2 Nasi Goreng, 3 Roti Bakar
- Meja 02: 1 Nasi Goreng, 1 Mie Ayam

**Yang dilihat Bar staff:**
```
Americano x1
🪑 Meja 01: 1
[✓ Selesai x1]
```

**Yang dilihat Kitchen staff:**
```
Nasi Goreng x3          ← Qty terbanyak, di atas
🪑 Meja 01: 2 · Meja 02: 1
[✓ Selesai x3]

Roti Bakar x1
🪑 Meja 01: 1
[✓ Selesai x1]

Mie Ayam x1
🪑 Meja 02: 1
[✓ Selesai x1]
```

### Prioritas

1. **Qty terbanyak** duluan (3 Nasi Goreng > 1 Roti Bakar > 1 Mie Ayam)
2. **Qty sama** → FIFO (order yang pesan duluan di atas)

### Order Status Transition

- Bar staff mark Americano selesai → order Meja 01 **masih `preparing`** (ada item lain belum selesai)
- Kitchen staff mark semua item selesai → order Meja 01 **berubah `ready`**
- Order hanya jadi `ready` ketika **SEMUA item** (dari Bar DAN Kitchen) sudah `is_done=true`

---

## 🔄 Alur Pemesanan & Pembayaran

```
Pelanggan (QR meja):  Scan QR → Isi Nama+HP → Pilih Menu → Konfirmasi →
                      ├─ QRIS  → bayar di aplikasi → "Verifikasi" → kasir verifikasi → Lunas
                      └─ Tunai → "Bayar di kasir" → kasir terima tunai → Lunas

Takeaway:             /takeaway → sama seperti di atas

Open Bill (dine-in):  Kasir buka bill meja → tambah item → close & bayar → langsung Selesai

Status order:         pending → preparing → ready → completed
Status bayar:         unpaid → awaiting_verification (QRIS) → paid
```

**Aturan auto-batal** (dari Pengaturan Owner):
- **QRIS** batal otomatis bila tak dibayar dalam `qris_timeout` menit (0 = tidak pernah).
- **Tunai (meja/takeaway)** batal otomatis bila tak dibayar dalam `cash_timeout` menit (0 = tidak pernah).
- Pesanan yang **dibuat lewat kasir** tidak pernah auto-batal.

**Aturan notifikasi suara kasir:** hanya berbunyi untuk **QRIS yang menunggu verifikasi** (pelanggan sudah bayar). Pembayaran tunai tidak berbunyi karena pelanggannya datang langsung.

---

## 🏗️ Tech Stack

- **Backend:** Laravel 13, PHP 8.3+ (diuji di 8.4)
- **Database:** MySQL 8 (produksi) / SQLite (local dev)
- **Frontend:** Blade + Tailwind CSS 4, JavaScript vanilla (polling)
- **QR Code:** `simplesoftwareio/simple-qrcode` (generate) + `khanamiryan/qrcode-detector-decoder` (decode QRIS)
- **Container:** Docker Compose

---

## 🚀 Quick Start (Docker)

Cara tercepat untuk dev lokal (SQLite). Entrypoint otomatis: copy `.env`, install dependency, `key:generate`, migrate, **seed**, build aset, lalu `serve`.

```bash
git clone https://github.com/farrasrayhand/Cafe-Payment.git
cd Cafe-Payment

docker compose -f docker-compose.local.yml up -d --build

# Tunggu sampai healthy, lalu buka:
#   http://localhost:8000
```

Perintah berguna:

```bash
# Lihat log
docker logs -f qrcode-app-local

# Reset database (hapus semua + seed ulang)
docker exec qrcode-app-local php artisan migrate:fresh --seed

# Bersihkan cache config (setelah ubah .env)
docker exec qrcode-app-local php artisan config:clear

# Masuk shell container
docker exec -it qrcode-app-local bash
```

---

## 🔧 Instalasi Manual (tanpa Docker)

Prasyarat: PHP 8.3+, Composer, Node.js + npm.

```bash
git clone https://github.com/farrasrayhand/Cafe-Payment.git
cd Cafe-Payment

cp .env.example .env
# Untuk SQLite: set DB_CONNECTION=sqlite lalu:
touch database/database.sqlite

composer install
php artisan key:generate
php artisan migrate --seed

npm install
npm run build          # atau: npm run dev (mode watch)

php artisan serve      # http://localhost:8000
```

---

## 👥 Akun & Data Awal (Seed)

Setelah `migrate --seed`, tersedia akun berikut:

| Role | Email | Password | Station | Dashboard |
|------|-------|----------|---------|-----------|
| Superadmin | `admin@cafe.com` | `Admin@123` | - | `/superadmin/dashboard` |
| Owner | `owner@cafe.com` | `owner123` | - | `/owner/dashboard` |
| Kasir | `kasir@cafe.com` | `kasir123` | - | `/cashier/dashboard` |
| Kasir 2 | `kasir2@cafe.com` | `kasir123` | - | `/cashier/dashboard` |
| Dapur (Makanan) | `dapur@cafe.com` | `dapur123` | Kitchen | `/kitchen` |
| Bar (Minuman) | `bar@cafe.com` | `bar123` | Bar | `/kitchen` |
| Helper | `helper@cafe.com` | `helper123` | All | `/kitchen` |

**Data contoh yang ikut ter-seed:**
- Cafe: **Cafe Santuy**
- Meja: beberapa kode meja + `VIP` + `TAKEAWAY`
- Menu minuman & makanan (Es Kopi Susu, Cappuccino, Matcha Latte, Nasi Goreng, dll) lengkap dengan **ukuran** (Regular/Large, Normal/Jumbo) & **add-ons**
- 5 kategori menu: Coffee, Non Coffee, Tea & Minuman, Makanan Utama, Snack
- Transaksi & tagihan contoh (via `TransactionSeeder`)
- Order test untuk Kitchen Station (preparing status)

**URL publik untuk uji coba:**
- Landing: `http://localhost:8000/`
- Menu meja: `http://localhost:8000/meja/{KODE}` (mis. `/meja/01`)
- Takeaway: `http://localhost:8000/takeaway`
- Cek pesanan: `http://localhost:8000/cek-pesanan`
- Login staf: `http://localhost:8000/login`

> ⚠️ Ganti semua password default sebelum dipakai produksi.

---

## ⚙️ Konfigurasi Penting

### Sesi (penting untuk operasional)
Kasir/dapur memantau layar lama; agar tidak ke-logout saat idle, set di `.env`:

```env
SESSION_LIFETIME=480     # menit (8 jam, sesuai shift)
```

Setelah mengubah `.env` di server, jalankan `php artisan config:clear` (atau `config:cache`).

### Batas waktu auto-batal
Diatur di **Owner → Pengaturan Cafe**:
- **QRIS (menit)** — default 30; `0` = tidak pernah batal.
- **Kasir/Tunai (menit)** — default 60; `0` = tidak pernah batal.

Pesanan kedaluwarsa dibatalkan otomatis oleh middleware `CancelExpiredOrders` saat ada request masuk.

### QRIS
- **Owner → QRIS**: upload gambar QRIS statis; payload otomatis di-decode dan dipakai untuk membuat QR dinamis ber-nominal unik per order.
- **Superadmin → Tagihan**: upload QRIS untuk pembayaran tagihan platform oleh owner.

### Kode unik (fee QRIS)
Setiap order QRIS mendapat fee acak **Rp100–200** sebagai pembeda nominal agar kasir mudah mencocokkan pembayaran. Kode dipakai ulang setelah order diverifikasi.

---

## 🔔 Sistem Notifikasi Suara

- **Aktivasi sekali**: saat pertama membuka halaman kasir/dapur, muncul banner *"Tap untuk aktifkan suara & notifikasi"*. Setelah diklik, tersimpan (`localStorage`) dan tidak muncul lagi.
- **Kebijakan autoplay browser**: audio hanya boleh diputar setelah ada interaksi pengguna di halaman. Aplikasi mencoba membuka kunci audio otomatis + lewat interaksi pertama; jika diblok, suara di-antre dan diputar saat interaksi berikutnya.
- **Background tab**: suara tetap diputar saat tab tidak aktif (selama sudah di-unlock). Catatan: browser memperlambat timer tab yang lama di background, jadi deteksi bisa sedikit telat — **notifikasi desktop** (jika diizinkan) jadi pendukung.
- **Kasir** berbunyi hanya untuk **QRIS menunggu verifikasi**. **Dapur** berbunyi untuk batch baru yang masuk ke station.
- Nada bisa dipilih owner (atau "Tanpa Suara") di Pengaturan Cafe.

---

## 🧭 Hak Akses per Role

| Halaman | Kasir | Dapur | Owner | Superadmin |
|---------|:---:|:---:|:---:|:---:|
| Dashboard Kasir | ✅ | — | ✅ | ✅ |
| Open Bill | ✅ | — | ✅ | ✅ |
| Order (Walk-in/Takeaway) | ✅ | — | ✅ | ✅ |
| Menu & Kategori & Add-on | ✅ | — | ✅ | ✅ |
| Kelola Meja + QR | ✅ | — | ✅ | ✅ |
| Riwayat | ✅ | — | ✅ | ✅ |
| Kitchen Display | — | ✅* | ✅ | ✅ |
| Owner Dashboard / Laporan / Trend | — | — | ✅ | — |
| Karyawan / QRIS / Pengaturan / Tagihan | — | — | ✅ | — |
| Superadmin Dashboard / Owners | — | — | — | ✅ |
| Transaksi / Audit Log / Billing | — | — | — | ✅ |

> \* Dapur hanya melihat item sesuai station-nya (Bar/Kitchen/All).

> Route kasir memakai middleware `role:cashier,kitchen,owner,superadmin`; route dapur `role:kitchen,owner,superadmin`. Owner & superadmin punya akses lintas area di atas.

---

## 🛠 Perintah CLI (Manajemen Akun)

```bash
php artisan account:create           # buat akun (prompt: nama, email, password, role)
php artisan account:list             # daftar akun
php artisan account:reset-password   # reset password akun
php artisan account:toggle           # aktif/nonaktif akun
php artisan account:log              # lihat audit log
```

---

## 📁 Struktur Proyek

```
app/Http/Controllers/
├── Auth/LoginController.php      # Login/logout + redirect sesuai role
├── HomeController.php            # Landing page
├── MenuController.php            # Menu pelanggan + jam operasional
├── OrderController.php           # Order pelanggan, pembayaran, QR, status, struk publik
├── CashierController.php         # Dashboard, open bill, walk-in, menu/meja, riwayat
├── KitchenController.php         # KDS batch queue + station filter + mark done
├── OwnerController.php           # Dashboard, laporan, trend, QRIS, karyawan+station, pengaturan, tagihan
└── SuperAdminController.php      # Owners, transaksi, audit log, billing

app/Models/
├── User.php            # 4 role + station (bar/kitchen/all) + pengaturan cafe (owner)
├── Order.php           # bill + pembayaran + customer_name/phone + kode unik + isFullyDone()
├── OrderItem.php       # item_name, size, sugar, temperature, is_done, is_served + station accessor
├── OrderItemAddon.php  # snapshot nama+harga add-on saat order
├── Menu.php / MenuCategory.php (type: drinks/food) / AddOn.php
├── Table.php           # soft-delete; route binding via code
├── QrisSetting.php · PlatformInvoice.php · SuperadminBillingSetting.php · AuditLog.php

resources/views/
├── layouts/admin.blade.php           # Sidebar + poller & notifikasi global
├── partials/item-breakdown*.blade.php # Rincian harga item (kartu & struk) — dipakai bersama
├── cashier/ · kitchen/ · owner/ · superadmin/ · order/ · menu/ · home/

database/
├── migrations/         # 40+ migrasi (termasuk add_station_to_users_table)
├── seeders/
│   ├── DatabaseSeeder.php      # Users, tables, menus, addons
│   └── TransactionSeeder.php   # Categories, history, active orders, kitchen test orders
```

---

## 🚢 Deploy Produksi

Tersedia `docker-compose.yml` (MySQL). Garis besar:

```bash
cp .env.example .env
# Set: APP_ENV=production, APP_DEBUG=false, APP_URL=https://domain-anda,
#      DB_CONNECTION=mysql + kredensial DB, SESSION_LIFETIME=480

docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
```

Checklist produksi:
- Ganti semua password akun default.
- `APP_DEBUG=false`.
- Pastikan `storage` & `bootstrap/cache` writable; jalankan `php artisan storage:link`.
- Atur `SESSION_LIFETIME` dan `php artisan config:clear`/`config:cache`.
- Konfigurasi QRIS (owner) & QRIS billing (superadmin).

> Aplikasi mendukung berjalan di belakang reverse proxy dengan prefix path (lihat `App\Http\Middleware\ProxyPrefix` dan `APP_URL`).

---

## 🧪 Testing

```bash
php artisan test
# atau lewat docker:
docker exec qrcode-app-local php artisan test
```

---

## 📄 Lisensi

Proyek privat/internal. Hubungi pemilik repo untuk penggunaan.
