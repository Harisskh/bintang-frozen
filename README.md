<p align="center">
  <img src="public/images/logo-bintang-frozen.png" alt="Logo Bintang Frozen" width="140">
</p>

<h1 align="center">Bintang Frozen</h1>

<p align="center">
  Sistem manajemen internal berbasis web untuk usaha distribusi frozen food:<br>
  stok, barang masuk, sales order, dan piutang pelanggan dalam satu aplikasi.
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white">
  <img alt="Bootstrap" src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white">
</p>

---

## Daftar Isi

1. [Tentang Proyek](#tentang-proyek)
2. [Fitur](#fitur)
3. [Role dan Hak Akses](#role-dan-hak-akses)
4. [Alur Bisnis](#alur-bisnis)
5. [Teknologi](#teknologi)
6. [Struktur Proyek](#struktur-proyek)
7. [Skema Database](#skema-database)
8. [Instalasi Lokal](#instalasi-lokal)
9. [Konfigurasi `.env`](#konfigurasi-env)
10. [Pengujian](#pengujian)
11. [Deploy ke cPanel](#deploy-ke-cpanel)
12. [Log dan Keamanan](#log-dan-keamanan)
13. [Panduan Pengembangan](#panduan-pengembangan)
14. [Catatan dan Masalah yang Diketahui](#catatan-dan-masalah-yang-diketahui)
15. [Pengembang](#pengembang)

---

## Tentang Proyek

Bintang Frozen adalah aplikasi internal untuk satu usaha distribusi frozen food (UMKM). Aplikasi ini menggantikan pencatatan manual untuk empat hal utama:

- **Stok produk**: berapa stok tiap produk saat ini, dan dari mana perubahannya.
- **Barang masuk dari supplier**: dicatat staf gudang, disahkan Owner.
- **Sales Order (SO) ke toko pelanggan**: dari pembuatan, pengambilan, cetak faktur, sampai pembayaran.
- **Piutang pelanggan**: sisa tagihan tiap SO dan riwayat pembayarannya.

Aplikasi dipakai oleh tiga jenis pengguna (Owner, Staf Gudang, Sales) dan dirancang agar nyaman dibuka di HP, karena staf di lapangan memakai smartphone.

## Fitur

| Modul | Isi |
|---|---|
| **Dashboard** | Ringkasan untuk Owner (penjualan bulan ini, piutang aktif, antrean konfirmasi, grafik 7 hari) dan untuk staf (SO yang ditugaskan, status pembayaran yang diajukan). |
| **Barang Masuk** | Catat penerimaan barang dari supplier, konfirmasi atau tolak oleh Owner, ajukan ulang setelah ditolak. Harga beli terakhir otomatis terisi. |
| **Sales Order** | Buat SO dengan harga default atau harga khusus pelanggan, tugaskan ke petugas, ambil SO, cetak faktur PDF, ajukan pembayaran, batalkan (Owner). |
| **Piutang** | Daftar piutang aktif, antrean pembayaran yang menunggu konfirmasi, riwayat terkonfirmasi dan ditolak, cetak kwitansi PDF. |
| **Monitoring Stok** | Stok semua produk dengan pencarian, filter kategori, dan urutan stok. |
| **Penyesuaian Stok** | Koreksi stok manual (barang rusak, keperluan sendiri, selisih). Khusus Owner. |
| **Master Data** | Produk, pelanggan, supplier, dan harga khusus per pelanggan. |
| **Laporan Penjualan** | Laporan per periode, bisa dicetak ke PDF. Khusus Owner. |
| **Log Aktivitas** | Riwayat aksi bisnis penting (siapa, melakukan apa, kapan). Khusus Owner. |
| **Pengguna** | Kelola akun, role, izin tambahan, dan aktif/nonaktif. Khusus Owner. |

## Role dan Hak Akses

Ada tiga **role**: `owner`, `staf_gudang`, dan `sales`. Selain role, staf (bukan Owner) bisa diberi **izin tambahan** yang disimpan di kolom JSON `users.hak_akses_tambahan`:

| Kode izin | Fungsi |
|---|---|
| `buat_so` | Boleh membuat Sales Order. |
| `kelola_data` | Boleh menambah, mengubah, dan menghapus produk, pelanggan, dan supplier. |

Owner otomatis memiliki semua izin (lihat `User::punyaIzin()`).

| Kemampuan | Owner | Staf Gudang | Sales |
|---|:---:|:---:|:---:|
| Lihat dashboard, monitoring stok, daftar master data | ✔ | ✔ | ✔ |
| Catat dan ajukan ulang barang masuk | | ✔ | |
| Konfirmasi atau tolak barang masuk | ✔ | | |
| Lihat SO | semua | milik sendiri (yang ditugaskan) | milik sendiri (yang ditugaskan) |
| Buat SO | ✔ | butuh izin `buat_so` | butuh izin `buat_so` |
| Ambil SO, cetak faktur, ajukan pembayaran | ✔ | jika ditugaskan | jika ditugaskan |
| Batalkan SO | ✔ | | |
| Konfirmasi atau tolak pembayaran | ✔ | | |
| Kelola produk, pelanggan, supplier | ✔ | butuh izin `kelola_data` | butuh izin `kelola_data` |
| Harga khusus, penyesuaian stok | ✔ | | |
| Laporan, log aktivitas, kelola pengguna | ✔ | | |

Penegakannya ada di tiga lapis:

1. **Middleware rute** (`routes/web.php`): alias `role:` dan `izin:` (`CheckRole`, `CheckPermission`).
2. **Pemeriksaan di controller** untuk aturan yang bergantung pada data, misalnya "hanya petugas yang ditugaskan di SO ini".
3. **Form Request** (`app/Http/Requests`) untuk validasi input.

> **Penting saat menambah rute:** rute `/xxx/create` harus didaftarkan **sebelum** `/xxx/{id}`, kalau tidak `create` tertangkap sebagai `{id}`. Rute di `routes/web.php` sudah diurutkan dengan komentar penjelasan.

## Alur Bisnis

### Stok

Stok disimpan di satu kolom: `products.stok`, dalam **satuan jual** (dus, ball, atau karung; `isi_per_satuan` menyatakan jumlah pcs per satuan). Stok hanya berubah di empat tempat:

| Kejadian | Efek |
|---|---|
| SO dibuat | stok **berkurang** (dicek ulang dengan `lockForUpdate`, agar dua SO serentak tidak memakai stok yang sama) |
| SO dibatalkan Owner | stok **dikembalikan** |
| Barang masuk dikonfirmasi Owner | stok **bertambah** |
| Penyesuaian stok | stok bertambah atau berkurang sesuai jenisnya (pengurangan tidak boleh melebihi stok) |

### Barang Masuk

```mermaid
stateDiagram-v2
    [*] --> menunggu: Staf gudang mencatat
    menunggu --> dikonfirmasi: Owner konfirmasi (stok bertambah)
    menunggu --> ditolak: Owner tolak (disertai catatan alasan)
    ditolak --> menunggu: Staf gudang perbaiki dan ajukan ulang
```

Nomor barang masuk berformat `BM-2026-0001` (urut per tahun).

### Sales Order dan Pembayaran

```mermaid
stateDiagram-v2
    [*] --> menunggu: SO dibuat (stok berkurang)
    menunggu --> dibatalkan: Owner batalkan (hanya bila belum ada pembayaran)
    menunggu --> diproses: Petugas "Ambil SO" lalu cetak faktur
    diproses --> diterima: Pembayaran sebagian dikonfirmasi
    diproses --> selesai: Pembayaran lunas dikonfirmasi
    diterima --> selesai: Pelunasan dikonfirmasi
```

Langkah pembayaran:

1. Owner atau petugas yang ditugaskan **mengajukan pembayaran** (tunai atau transfer; bukti berupa gambar maks. 2 MB, wajib untuk transfer). Hanya boleh ada satu pengajuan yang berstatus `menunggu` per SO.
2. Owner **mengonfirmasi** atau **menolak**.
3. Saat dikonfirmasi, `PembayaranService::konfirmasi()` menghitung sisa piutang, lalu dalam satu transaksi memperbarui `payments`, `sales_orders` (`status_bayar`, `status_so`), dan `receivables`.

Nomor SO berformat `BF0001` (urut global). Kedua nomor (SO dan BM) dibuat di dalam `DB::transaction()` dengan `lockForUpdate()` untuk mencegah nomor ganda.

### Harga

- Tiap produk punya `harga_default`.
- Tiap pelanggan bisa punya **harga khusus** per produk (`customer_prices`). Form SO mengisinya otomatis.
- Saat membuat SO, harga hasil negosiasi bisa dijadikan harga khusus baru lewat konfirmasi di form.

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Bahasa dan framework | PHP 8.2+ (disarankan 8.4), Laravel 12 |
| Database | MySQL (SQLite dipakai hanya untuk pengujian otomatis) |
| Tampilan | Blade, Bootstrap 5.3, Bootstrap Icons, font Inter |
| Komponen UI | Flatpickr (pemilih tanggal), Choices.js (dropdown pencarian), Chart.js (grafik di Laporan Penjualan) |
| PDF | `barryvdh/laravel-dompdf` (faktur, kwitansi, laporan) |
| Pengujian | PHPUnit 11 |
| Gaya kode | Laravel Pint |

Aset tampilan (Bootstrap, ikon, Flatpickr, dan sebagainya) dimuat dari **CDN**, jadi halaman butuh koneksi internet. Vite dan Tailwind dari starter kit Laravel Breeze masih ada di `package.json`, tetapi **tidak dipakai** oleh layout utama (`resources/views/layouts/app.blade.php`).

## Struktur Proyek

```text
app/
├── Console/Commands/       KirimLogHarian: email ringkasan log harian
├── Http/
│   ├── Controllers/        satu controller per modul (BarangMasuk, SalesOrder, Piutang, ...)
│   ├── Middleware/         CheckRole, CheckPermission, EnsureUserIsActive, CatatAkses
│   └── Requests/           Form Request: validasi dan otorisasi input
├── Listeners/              CatatPeristiwaAutentikasi: login/logout ke log keamanan
├── Models/                 model Eloquent (nama tabel berbahasa Inggris, field berbahasa Indonesia)
├── Services/               PembayaranService: logika konfirmasi pembayaran dan piutang
└── Support/                SecurityLog, RingkasanLog: penulis dan perangkum log
bootstrap/app.php           alias middleware, middleware global, pencatatan error 403/419/429
config/logging.php          channel `security` dan `akses`, serta setelan laporan harian
database/
├── migrations/             skema tabel
└── seeders/                data awal dan data contoh (produk, pelanggan, supplier, SO)
resources/views/            Blade per modul; layouts/ (layout + sidebar), components/
routes/web.php              semua rute + penjelasan urutan dan grup middleware
tests/                      suite BlackBox, WhiteBox, dan Security (lokasi folder mengikuti phpunit.xml)
```

## Skema Database

```mermaid
erDiagram
    users ||--o{ stock_ins : "mencatat / mengonfirmasi"
    users ||--o{ sales_orders : "membuat / ditugaskan"
    users ||--o{ payments : "mengajukan / mengonfirmasi"
    users ||--o{ stock_adjustments : mencatat
    users ||--o{ activity_logs : melakukan
    suppliers ||--o{ stock_ins : mengirim
    stock_ins ||--|{ stock_in_items : berisi
    products ||--o{ stock_in_items : ""
    products ||--o{ so_items : ""
    products ||--o{ stock_adjustments : ""
    products ||--o{ customer_prices : ""
    customers ||--o{ customer_prices : ""
    customers ||--o{ sales_orders : memesan
    customers ||--o{ receivables : berutang
    sales_orders ||--|{ so_items : berisi
    sales_orders ||--o{ payments : dibayar
    sales_orders ||--o| receivables : ditagih

    users { string username "unik, dipakai login" string role "owner|staf_gudang|sales" json hak_akses_tambahan boolean is_active }
    products { string nama_produk string kategori enum satuan "dus|ball|karung" int isi_per_satuan int harga_default int stok }
    sales_orders { string nomor_so "BF0001" enum status_so enum status_bayar int total_harga }
    payments { int jumlah_bayar enum metode_pembayaran "tunai|transfer" enum status_konfirmasi }
    receivables { int saldo_awal int saldo_sisa enum status_piutang }
    stock_ins { string nomor_bm "BM-2026-0001" enum status_konfirmasi }
```

Catatan skema:

- Nilai uang disimpan sebagai **bilangan bulat rupiah** (tanpa desimal).
- `sales_orders.status_so`: `menunggu`, `diproses`, `diterima`, `selesai`, `dibatalkan`. `status_bayar`: `belum_lunas`, `sebagian`, `lunas`.
- `customers.is_active` dan `suppliers.is_active` dipakai untuk menonaktifkan tanpa menghapus. Pelanggan nonaktif tetap muncul di filter riwayat, tetapi tidak bisa dipilih untuk SO baru.
- `activity_logs` hanya punya `created_at` (log tidak pernah diubah).

## Instalasi Lokal

### Prasyarat

- PHP **8.2 atau lebih baru** (disarankan 8.4) dengan ekstensi `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite` (untuk pengujian), `gd`, `fileinfo`, `xml`, `curl`
- [Composer](https://getcomposer.org/) 2
- MySQL atau MariaDB
- Node.js: **tidak wajib** (lihat bagian Teknologi)

### Langkah

```bash
# 1. Ambil kode
git clone https://github.com/Harisskh/bintang-frozen.git
cd bintang-frozen

# 2. Pasang dependensi PHP
composer install

# 3. Siapkan environment
cp .env.example .env
php artisan key:generate

# 4. Buat database kosong di MySQL (mis. bintang_frozen), lalu isi DB_* di .env

# 5. Buat tabel dan isi data awal
php artisan migrate --seed

# 6. Tautkan folder upload (bukti transfer disimpan di storage/app/public)
php artisan storage:link

# 7. Jalankan
php artisan serve
```

Buka <http://127.0.0.1:8000> lalu login.

### Akun contoh dari seeder

| Username | Role |
|---|---|
| `owner` | Owner |
| `gudang1` | Staf Gudang |
| `sales1` | Sales |

Kata sandi awalnya ada di `database/seeders/DatabaseSeeder.php`.

> **Peringatan:** akun dan kata sandi ini hanya untuk pengembangan. Jika seeder pernah dijalankan di server production, **ganti kata sandi semua akun** lewat menu Pengguna, atau hapus akun contohnya. Jangan menjalankan `db:seed` pada database production yang sudah berisi data nyata.

`php artisan migrate --seed` juga mengisi data contoh (produk, pelanggan, supplier, harga khusus, barang masuk, dan SO). Untuk database kosong tanpa data contoh, jalankan `php artisan migrate` lalu buat akun Owner lewat `php artisan tinker`.

## Konfigurasi `.env`

Variabel yang paling penting (daftar lengkap ada di `.env.example`):

| Variabel | Keterangan |
|---|---|
| `APP_ENV`, `APP_DEBUG` | Lokal: `local` dan `true`. **Production: `production` dan `false`.** |
| `APP_URL` | URL aplikasi. |
| `APP_TIMEZONE` | Bawaan `Asia/Jakarta`. Mempengaruhi tanggal SO, log, dan "kemarin" di laporan log harian. |
| `DB_*` | Koneksi MySQL. |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Bawaan `database`, sehingga migrasi harus sudah dijalankan. |
| `MAIL_*` | SMTP untuk email ringkasan log harian. Di lokal biarkan `MAIL_MAILER=log`. |
| `LOG_LAPORAN_KE` | Alamat email penerima ringkasan log harian. Kosong berarti tidak dikirim. |
| `LOG_SECURITY_DAYS` / `LOG_SECURITY_MAKS_MB` | Lama simpan (hari) dan batas ukuran file harian log keamanan. Bawaan 90 hari dan 10 MB. |
| `LOG_AKSES_DAYS` / `LOG_AKSES_MAKS_MB` | Sama, untuk log akses. Bawaan 30 hari dan 25 MB. |

Jangan pernah meng-commit `.env`. File ini sudah ada di `.gitignore`.

## Pengujian

Tiga *test suite* PHPUnit (didefinisikan di `phpunit.xml`), memakai SQLite di memori sehingga tidak menyentuh database MySQL:

| Suite | Isi |
|---|---|
| `BlackBox` | Equivalence Partitioning, Boundary Value Analysis, dan negative testing. |
| `WhiteBox` | Pengujian basis path untuk barang masuk, pembayaran piutang, dan penyesuaian stok (node pada `PembayaranService` cocok dengan label CFG di komentar kode). |
| `Security` | Akses tanpa login, pembatasan role/izin, dan perilaku log keamanan. |

```bash
composer test                                   # semua suite
php artisan test --testsuite=WhiteBox           # satu suite
php artisan test --filter=PembayaranPiutang     # satu kelas
```

## Deploy ke cPanel

1. **Versi PHP**: di *MultiPHP Manager*, atur domain ke PHP 8.2 atau lebih baru (disarankan 8.4). Pastikan ekstensi yang dibutuhkan aktif.
2. **Unggah kode** ke folder di luar `public_html` (mis. `/home/USER/bintang-frozen`), lalu arahkan **document root** domain ke folder `public` aplikasi. Jika tidak bisa mengubah document root, jangan taruh seluruh proyek di `public_html` begitu saja: `.env`, `app/`, dan `storage/` tidak boleh bisa diakses dari web.
3. **Buat `.env` production**: salin dari `.env.example`, isi `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DB_*`, `MAIL_*`, dan `LOG_LAPORAN_KE`, lalu `php artisan key:generate` (hanya sekali, jangan diganti setelah ada sesi pengguna).
4. **Pasang dependensi dan database** (Terminal cPanel; gunakan path PHP eksplisit karena `php` di terminal bisa berbeda dari versi web):
```bash
   /opt/cpanel/ea-php84/root/usr/bin/php /usr/local/bin/composer install --no-dev --optimize-autoloader
   /opt/cpanel/ea-php84/root/usr/bin/php artisan migrate --force
   /opt/cpanel/ea-php84/root/usr/bin/php artisan storage:link
   /opt/cpanel/ea-php84/root/usr/bin/php artisan optimize
```
   Sesuaikan `ea-php84` dengan versi yang dipilih.
5. **Izin folder**: `storage/` dan `bootstrap/cache/` harus bisa ditulis web server.
6. **Cron job** untuk email ringkasan log harian (cPanel, *Cron Jobs*), mis. setiap hari 00:30:
```text
   30 0 * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/USER/bintang-frozen/artisan log:kirim-harian >/dev/null 2>&1
```
7. **Cek**: buka `/up` (health check; ikut memeriksa koneksi database), lalu coba login, buat transaksi uji, dan cetak PDF.

**Memperbarui aplikasi di server:**

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
```

Selalu **backup database dan file** sebelum memperbarui, terutama bila ada migrasi baru. Untuk mengganti versi PHP di server, kebijakan dukungan versinya perlu diperhatikan: versi PHP yang sudah melewati masa dukungan keamanan tidak lagi mendapat tambalan.

## Log dan Keamanan

Ada tiga jenis catatan, masing-masing untuk tujuan berbeda:

| Catatan | Lokasi | Untuk apa |
|---|---|---|
| **Log Aktivitas** | tabel `activity_logs`, dilihat Owner di menu Log Aktivitas | Jejak aksi bisnis ("Membatalkan SO BF0012, stok dikembalikan"). Dicatat manual lewat `ActivityLog::catat()`. |
| **Log Keamanan** | `storage/logs/security-YYYY-MM-DD.log` | Login berhasil/gagal, akun terkunci, akun nonaktif ditolak, akses ditolak (403), sesi kedaluwarsa (419), terlalu banyak request (429), akses tanpa login. |
| **Log Akses** | `storage/logs/access-YYYY-MM-DD.log` | Satu baris per request (IP, metode, path, status, durasi). |

Hal yang sengaja dirancang:

- Isi form dan kata sandi **tidak pernah** dicatat. Parameter query yang namanya mirip `pass`, `token`, atau `secret` disamarkan.
- Nilai dari pengguna dibersihkan (karakter kontrol dibuang, `|` diganti) agar baris log tidak bisa dipalsukan.
- Ada batas ukuran file harian (`*_MAKS_MB`). Jika tercapai, pencatatan berhenti dan satu baris `LOG_DIBATASI` ditulis, sebagai pengaman kuota hosting saat diserang.
- Command `php artisan log:kirim-harian [YYYY-MM-DD]` mengirim ringkasan (jumlah kejadian, IP paling bermasalah, kode status) ke email `LOG_LAPORAN_KE`. Subjek diberi tanda `[PERIKSA]` bila ada akun terkunci, pencatatan dibatasi, atau tidak ada file log sama sekali.
- Akun yang dinonaktifkan otomatis dikeluarkan di request berikutnya (`EnsureUserIsActive`).

Praktik keamanan lain yang dipakai: kata sandi di-*hash* (bcrypt), semua form memakai token CSRF, validasi lewat Form Request, operasi stok dan nomor dokumen dibungkus transaksi dengan `lockForUpdate()`, dan unggahan bukti transfer dibatasi ke gambar maksimum 2 MB.

## Panduan Pengembangan

### Konvensi

- **Bahasa**: nama domain memakai Bahasa Indonesia (`nomor_so`, `saldo_sisa`, `punyaIzin`); nama tabel dan class model memakai Bahasa Inggris (`SalesOrder`, `Receivable`).
- **Controller tipis, aturan di tempat yang tepat**: validasi di `Form Request`; logika yang dipakai banyak tempat atau rumit di `app/Services` (contoh: `PembayaranService`).
- **Operasi yang mengubah stok atau membuat nomor dokumen** selalu di dalam `DB::transaction()` dan mengunci baris dengan `lockForUpdate()`, lalu mengecek ulang kondisinya. Ikuti pola ini agar klik ganda atau request serentak tidak merusak data.
- **Catat aksi penting** dengan `ActivityLog::catat(modul, aksi, detail, idReferensi)` setelah transaksi berhasil.
- **Tampilan**: Bootstrap 5. Di layar di bawah 768 px, daftar berbentuk tabel ditampilkan sebagai kartu agar tidak perlu menggeser ke samping.
- **Gaya kode**: jalankan `./vendor/bin/pint` sebelum commit.

### Menambah fitur baru (urutan yang disarankan)

1. Migrasi (`php artisan make:migration ...`) dan model dengan `$fillable` dan `casts()`.
2. Form Request untuk validasi.
3. Controller, lalu **rute** di grup middleware yang tepat pada `routes/web.php` (perhatikan urutan `create` sebelum `{id}`).
4. View Blade di `resources/views/<modul>/`, dan item menu di `layouts/partials/sidebar.blade.php`.
5. `ActivityLog::catat()` untuk aksi yang perlu dilacak.
6. Test (minimal satu skenario normal dan satu skenario ditolak karena role/izin), lalu `composer test`.

### Menambah izin tambahan baru

1. Pakai di rute dengan `->middleware('izin:kode_baru')` atau di kode dengan `auth()->user()->punyaIzin('kode_baru')`.
2. Tambahkan kode itu ke pilihan izin pada form di `resources/views/pengguna/` agar Owner bisa memberikannya.

## Catatan dan Masalah yang Diketahui

Hal-hal ini perlu diketahui pengembang berikutnya:

1. **Piutang baru tercatat saat pembayaran pertama dikonfirmasi.** Tabel `receivables` diisi oleh `PembayaranService` (kecuali data seeder), jadi SO yang belum pernah ada pembayarannya belum muncul di halaman Piutang.
2. **Metode pembayaran SO** (`sales_orders.metode_pembayaran`) mengenal `kredit`, sedangkan pembayaran (`payments`) hanya `tunai` dan `transfer`.
3. **Tidak ada fitur lupa kata sandi atau verifikasi email.** Login memakai `username`, dan kata sandi diganti pengguna lewat halaman profil atau oleh Owner lewat menu Pengguna.
4. **Penjadwalan belum memakai scheduler Laravel.** Pengiriman log harian bergantung pada cron di server (lihat bagian Deploy).
5. **Ketergantungan CDN.** Tanpa internet, tampilan akan rusak. Jika perlu mode offline, unduh aset ke `public/` dan ubah tag di layout.
6. **Sisa dari starter kit Breeze**: `package.json`, `vite.config.js`, `tailwind.config.js`, dan `resources/css/app.css` belum dipakai oleh layout utama. Aman dihapus bila tidak ada rencana memakainya.

## Pengembang

Dikembangkan oleh Haris ([@Harisskh](https://github.com/Harisskh)) sebagai proyek tugas akhir Informatika, Institut Teknologi Sumatera (ITERA), untuk usaha distribusi frozen food Bintang Frozen.

Aplikasi ini dibangun di atas [Laravel](https://laravel.com) (lisensi MIT). Hak atas kode dan data aplikasi ini mengikuti kesepakatan pengembang dengan pemilik usaha.