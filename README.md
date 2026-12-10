# Aplikasi Peminjaman Alat

Aplikasi web sederhana untuk mengelola data alat dan peminjaman. Dibangun dengan **PHP native** (pola MVC) tanpa database MySQL. Data disimpan sebagai JSON: di XAMPP memakai berkas lokal, sedangkan di Vercel memakai **Vercel Blob** agar tetap awet.

Tampilan memakai **Bootstrap 5.3.8** standar (card, table, form, alert, modal) dengan menu berbentuk sidebar di sisi kiri.

## Fitur

| Fitur | Status |
| --- | --- |
| Login & Logout | Berfungsi, session diperbarui saat login |
| Dashboard | Total unit alat, jumlah tersedia/dipinjam |
| Data Alat | Tabel dengan pencarian, jumlah/dipinjam/tersedia, aksi edit/hapus |
| Tambah Alat | Berfungsi, kode duplikat ditolak, jumlah unit wajib diisi |
| Edit Alat | Berfungsi, kode dikunci, jumlah tidak boleh kurang dari unit yang dipinjam |
| Hapus Alat | Berfungsi, ditolak bila alat masih dipinjam |
| Peminjaman | Berfungsi — catat pinjam sebagian sesuai sisa stok |
| Pengembalian | Berfungsi — sisa stok bertambah otomatis saat alat kembali |
| Laporan | Berfungsi — ringkasan, rekap per alat, filter tanggal, cetak |

## Teknologi

- **PHP 8.0+** (native, tanpa framework)
- **Bootstrap 5.3.8** lokal (`aset/vendor`) — CSS dan JS bundle
- **JSON** sebagai bentuk data; penyimpanannya lokal (XAMPP) atau Vercel Blob (produksi)
- **Vanilla JavaScript** tanpa dependensi dan tanpa build step
- **Apache** (XAMPP) atau **FrankenPHP + Caddy** (container Vercel)

## Struktur Folder

```
peminjaman_alat/                  <- folder aplikasi (root repo)
├── index.php                     <- front controller & routing
├── app/
│   ├── controllers/              <- Login, Dashboard, Alat, Pinjam, Laporan
│   ├── helpers/                  <- ui.php, flash.php, storage.php, session_blob.php
│   ├── models/                   <- UserModel, AlatModel, PinjamModel
│   └── views/
│       ├── layout/layout.php     <- kerangka: sidebar kiri, alert, konten
│       ├── login/  dashboard/  alat/  pinjam/  laporan/
├── aset/
│   ├── css/style.css             <- penyesuaian kecil + gaya cetak laporan
│   ├── js/app.js                 <- pencarian tabel, modal konfirmasi, lihat password, cetak
│   └── vendor/bootstrap/         <- Bootstrap 5.3.8 (lokal)
├── data/
│   ├── alat.json                 <- data alat
│   ├── user.json                 <- data akun
│   ├── pinjam.json               <- data transaksi peminjaman
│   └── .htaccess                 <- menolak akses langsung (Apache)
├── Dockerfile                    <- image FrankenPHP untuk Vercel Container
├── Caddyfile                     <- web server di dalam container
└── vercel.json                   <- preset container + region sin1
```

## Persyaratan

- XAMPP (Apache + PHP 8.0 atau lebih baru)
- Browser modern (Chrome, Edge, Firefox, Safari)
- Folder `data/` dapat ditulis oleh PHP

## Cara Menjalankan

### 1. Menggunakan XAMPP

1. Letakkan folder proyek ini di dalam `htdocs`, misalnya:
   ```
   C:\xampp\htdocs\peminjaman_alat
   ```
2. Buka **XAMPP Control Panel**, lalu **Start** modul **Apache**.
3. Akses folder tersebut lewat browser, misalnya:
   ```
   http://localhost/peminjaman_alat/
   ```
4. Login dengan akun default:
   - **Username:** `admin`
   - **Password:** `123`

### 2. Menggunakan PHP Built-in Server

```powershell
cd C:\xampp\htdocs\peminjaman_alat
C:\xampp\php\php.exe -S localhost:8000
```

Lalu buka `http://localhost:8000`.

### 3. Deploy ke Vercel

Aplikasi di-deploy sebagai **Vercel Container** memakai FrankenPHP. Karena filesystem Vercel bersifat read-only, data JSON dan session disimpan di **Vercel Blob private**.

**URL produksi:** https://peminjaman-alat-rho.vercel.app  
Akun default tetap `admin` / `123`.

Persiapan sekali saja:

```powershell
vercel login
vercel project add peminjaman-alat
vercel link --project peminjaman-alat
vercel project update peminjaman-alat --framework container
vercel blob create-store peminjaman-blob --access private --region sin1 --yes
vercel env add BLOB_STORE_ID "production,preview,development" --value "<store-id>" --yes
```

Unggah data awal ke Blob:

```powershell
vercel blob put ./data/alat.json   --pathname app-data/alat.json   --access private --allow-overwrite true
vercel blob put ./data/user.json   --pathname app-data/user.json   --access private --allow-overwrite true
vercel blob put ./data/pinjam.json --pathname app-data/pinjam.json --access private --allow-overwrite true
```

Deploy:

```powershell
vercel deploy --prod
```

Variabel lingkungan yang dipakai aplikasi:

| Variabel | Fungsi |
| --- | --- |
| `BLOB_READ_WRITE_TOKEN` | Kredensial Vercel Blob (ditambahkan otomatis saat store dibuat dari CLI) |
| `BLOB_STORE_ID` | Id store Blob; dipakai bersama token |
| `VERCEL_OIDC_TOKEN` | Token OIDC otomatis dari Vercel (tidak perlu dibuat manual) |

`.env.local` hanya untuk pengembangan lokal dan sudah masuk `.gitignore`; jangan pernah di-commit karena berisi token.

## Routing

Semua halaman melewati `index.php` dengan parameter `page` dan `method`:

```
index.php?page=login
index.php?page=login&method=logout
index.php?page=dashboard
index.php?page=alat
index.php?page=alat&method=create
index.php?page=alat&method=edit&kode_alat=A001
index.php?page=pinjam
index.php?page=pinjam&status=dipinjam
index.php?page=pinjam&method=create
index.php?page=pinjam&method=kembalikan     (POST, dari modal)
index.php?page=laporan
index.php?page=laporan&dari=2026-11-01&sampai=2026-11-30
```

Alur request:

1. `index.php` memuat helper, memeriksa session, dan memvalidasi `page` terhadap daftar rute.
2. `method` disaring dengan pola `[A-Za-z][A-Za-z0-9_]*` sebelum dipanggil.
3. Halaman atau method yang tidak dikenal menghasilkan halaman **404** bergaya aplikasi.
4. Controller memuat model, menyiapkan data, lalu memuat view di dalam `app/views/layout/layout.php`.

## Penyimpanan Data

- `alat.json` — `kode_alat`, `nama_alat`, dan `jumlah` (total unit).
- `user.json` — akun login. Password masih teks biasa (lihat catatan).
- `pinjam.json` — transaksi peminjaman: `jumlah_pinjam`, tanggal pinjam, dan tanggal kembali.

Semua model memanggil `ds_storage_read()` dan `ds_storage_write()` dari `app/helpers/storage.php`:

- **XAMPP** — membaca/menulis berkas di `data/` memakai berkas sementara lalu `rename()`.
- **Vercel** — membaca/menulis objek `app-data/*.json` di Vercel Blob private dengan `BLOB_READ_WRITE_TOKEN`.

Session juga memakai Blob lewat `BlobSessionHandler`, karena session berbasis berkas tidak bisa dipakai pada filesystem read-only Vercel. Kode alat tetap dinormalisasi ke huruf kapital dan divalidasi unik di model.

Contoh data alat:

```json
[
  { "kode_alat": "A001", "nama_alat": "Laptop", "jumlah": 1 },
  { "kode_alat": "A002", "nama_alat": "Raket", "jumlah": 3 },
  { "kode_alat": "A003", "nama_alat": "Kamera", "jumlah": 2 }
]
```

Contoh transaksi peminjaman:

```json
[
  {
    "id_pinjam": "P001",
    "kode_alat": "A002",
    "nama_alat": "Raket",
    "nama_peminjam": "Data awal",
    "jumlah_pinjam": 1,
    "tanggal_pinjam": "2026-11-20",
    "tanggal_kembali": "2026-11-20",
    "status": "kembali"
  }
]
```

## Komponen Antarmuka

| Bagian | Kelas Bootstrap yang dipakai |
| --- | --- |
| Menu | `offcanvas-lg`, `offcanvas-start`, `nav`, `nav-pills`, `nav-link` |
| Bilah atas (mobile) | `navbar`, `navbar-toggler`, `collapse` (via offcanvas) |
| Kartu | `card`, `card-body`, `card-header`, `row`/`col` |
| Tabel | `table`, `table-hover`, `table-responsive`, `table-light` |
| Status | `badge`, `text-bg-success` / `text-bg-warning` |
| Formulir | `form-control`, `form-label`, `form-text`, `input-group` |
| Notifikasi | `alert`, `alert-dismissible`, `btn-close` |
| Konfirmasi hapus / pengembalian | `modal`, `modal-dialog`, `modal-content` |
| Formulir tanggal | `form-control` bertipe `date` |
| Filter laporan | `form-control-sm`, `btn-group`, `btn-outline-secondary` |

### Tata letak menu

Menu memakai kelas `offcanvas-lg offcanvas-start` milik Bootstrap, sehingga tidak perlu CSS khusus untuk berpindah mode:

- **Layar ≥ 992px** — sidebar menempel di kiri (sticky, setinggi layar) dan konten mengisi sisa lebar.
- **Layar < 992px** — sidebar otomatis berubah menjadi menu geser (offcanvas) yang dibuka lewat tombol di bilah atas.

`aset/css/style.css` hanya berisi penyesuaian kecil (lebar sidebar, tanda merek, ukuran angka statistik), bukan sistem desain tersendiri.

## Catatan Pengembangan

- Ketersediaan alat dihitung dari transaksi aktif di `pinjam.json`: sisa = `jumlah` alat − total `jumlah_pinjam` transaksi berstatus `dipinjam`. `alat.json` tidak lagi menyimpan status.
- Satu transaksi dapat meminjam sebagian unit, dan beberapa transaksi boleh berjalan bersamaan selama sisa stok mencukupi. Pengembalian menandai seluruh `jumlah_pinjam` transaksi sebagai kembali.
- Data lama tanpa `jumlah` atau `jumlah_pinjam` otomatis dianggap 1 unit.
- Password masih berupa teks biasa. `UserModel::login()` sudah mendukung `password_hash()`, tetapi data perlu dimigrasikan lebih dulu.
- Belum ada token CSRF pada formulir. Tambahkan bila aplikasi dipakai di luar lingkungan latihan.
- `data/` sebaiknya tidak dapat diakses langsung lewat browser. Apache memakai `.htaccess`; Vercel memakai aturan `respond @internal 404` di `Caddyfile`.

## Kredit

- Bootstrap 5.3.8 — MIT License.
- FrankenPHP dan Caddy — dipakai sebagai web server di container Vercel.
