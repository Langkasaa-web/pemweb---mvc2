# Aplikasi Peminjaman Alat

Aplikasi web sederhana untuk mengelola data alat dan peminjaman. Dibangun dengan **PHP native** (pola MVC) dan menyimpan data ke **file JSON** tanpa database MySQL.

Tampilan memakai **Bootstrap 5.3.8** standar (card, table, form, alert, modal) dengan menu berbentuk sidebar di sisi kiri.

## Fitur

| Fitur | Status |
| --- | --- |
| Login & Logout | Berfungsi, session diperbarui saat login |
| Dashboard | Total alat, jumlah tersedia/dipinjam, daftar alat terbaru |
| Data Alat | Tabel dengan pencarian langsung dan aksi edit/hapus |
| Tambah Alat | Berfungsi, kode duplikat ditolak |
| Edit Alat | Berfungsi, kode alat dikunci |
| Hapus Alat | Berfungsi, memakai modal konfirmasi Bootstrap |
| Peminjaman | Belum tersedia (halaman penjelasan) |
| Laporan | Belum tersedia (halaman penjelasan) |

## Teknologi

- **PHP 8.0+** (native, tanpa framework)
- **Bootstrap 5.3.8** lokal (`aset/vendor`) — CSS dan JS bundle
- **JSON** sebagai penyimpanan data
- **Vanilla JavaScript** tanpa dependensi dan tanpa build step
- **Apache** (XAMPP)

## Struktur Folder

```
peminjaman_alat/                  <- folder aplikasi (root repo)
├── index.php                     <- front controller & routing
├── app/
│   ├── controllers/              <- Login, Dashboard, Alat, Pinjam, Laporan
│   ├── helpers/                  <- ui.php (escaping, saran kode), flash.php
│   ├── models/                   <- UserModel, AlatModel
│   └── views/
│       ├── layout/layout.php     <- kerangka: sidebar kiri, alert, konten
│       ├── partials/             <- coming_soon.php
│       ├── login/  dashboard/  alat/  pinjam/  laporan/
├── aset/
│   ├── css/style.css             <- penyesuaian kecil di atas Bootstrap
│   ├── js/app.js                 <- pencarian tabel, modal hapus, lihat password
│   └── vendor/bootstrap/         <- Bootstrap 5.3.8 (lokal)
└── data/
    ├── alat.json                 <- data alat
    ├── user.json                 <- data akun
    ├── pinjam.json               <- rencana transaksi (belum dipakai)
    └── .htaccess                 <- menolak akses langsung ke berkas data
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
index.php?page=laporan
```

Alur request:

1. `index.php` memuat helper, memeriksa session, dan memvalidasi `page` terhadap daftar rute.
2. `method` disaring dengan pola `[A-Za-z][A-Za-z0-9_]*` sebelum dipanggil.
3. Halaman atau method yang tidak dikenal menghasilkan halaman **404** bergaya aplikasi.
4. Controller memuat model, menyiapkan data, lalu memuat view di dalam `app/views/layout/layout.php`.

## Penyimpanan Data

- `alat.json` — `kode_alat`, `nama_alat`, `status` (`tersedia` / `dipinjam`).
- `user.json` — akun login. Password masih teks biasa (lihat catatan).
- `pinjam.json` — masih kosong, disiapkan untuk modul peminjaman.

Penulisan data memakai berkas sementara lalu `rename()`, sehingga JSON tidak pernah setengah tertulis. Kode alat dinormalisasi ke huruf kapital dan divalidasi unik di model.

Contoh:

```json
[
  { "kode_alat": "A001", "nama_alat": "Laptop", "status": "tersedia" },
  { "kode_alat": "A002", "nama_alat": "Raket", "status": "dipinjam" },
  { "kode_alat": "A003", "nama_alat": "Kamera", "status": "tersedia" }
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
| Konfirmasi hapus | `modal`, `modal-dialog`, `modal-content` |

### Tata letak menu

Menu memakai kelas `offcanvas-lg offcanvas-start` milik Bootstrap, sehingga tidak perlu CSS khusus untuk berpindah mode:

- **Layar ≥ 992px** — sidebar menempel di kiri (sticky, setinggi layar) dan konten mengisi sisa lebar.
- **Layar < 992px** — sidebar otomatis berubah menjadi menu geser (offcanvas) yang dibuka lewat tombol di bilah atas.

`aset/css/style.css` hanya berisi penyesuaian kecil (lebar sidebar, tanda merek, ukuran angka statistik), bukan sistem desain tersendiri.

## Catatan Pengembangan

- `PinjamController` dan `LaporanController` masih menampilkan halaman penjelasan; belum ada penyimpanan transaksi.
- Password masih berupa teks biasa. `UserModel::login()` sudah mendukung `password_hash()`, tetapi data perlu dimigrasikan lebih dulu.
- Belum ada token CSRF pada formulir. Tambahkan bila aplikasi dipakai di luar lingkungan latihan.
- `data/` sebaiknya tidak dapat diakses langsung lewat browser; berkas `.htaccess` disertakan untuk Apache.

## Kredit

- Bootstrap 5.3.8 — MIT License.
