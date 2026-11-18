<?php
$module = [
    'eyebrow' => 'Transaksi',
    'heading' => 'Peminjaman',
    'lead' => 'Pencatatan alat keluar dan kembali, lengkap dengan tanggal jatuh tempo.',
    'title' => 'Pencatatan peminjaman belum aktif',
    'description' => 'Saat ini status alat hanya bisa diubah langsung dari data inventaris. Modul peminjaman akan menangani alur keluar-masuk alat secara utuh.',
    'points' => [
        'Form peminjaman dengan peminjam dan tenggat',
        'Status alat berubah otomatis saat dipinjam',
        'Riwayat pengembalian dan keterlambatan',
        'Validasi stok sebelum transaksi disimpan',
    ],
    'icon' => 'swap',
];

require __DIR__ . '/../partials/coming_soon.php';
