<?php

require_once dirname(__DIR__) . '/models/AlatModel.php';
require_once dirname(__DIR__) . '/models/PinjamModel.php';
require_once dirname(__DIR__) . '/helpers/ui.php';
require_once dirname(__DIR__) . '/helpers/flash.php';

class PinjamController
{
    /** Menampilkan daftar transaksi peminjaman. */
    public function index(): void
    {
        $pinjam = new PinjamModel();
        $hariIni = ds_hari_ini();

        $filterStatus = ds_str($_GET, 'status');

        if (!in_array($filterStatus, ['dipinjam', 'kembali'], true)) {
            $filterStatus = '';
        }

        $semua = $pinjam->getAll();

        $data = $filterStatus === ''
            ? $semua
            : array_values(array_filter($semua, function (array $item) use ($filterStatus): bool {
                return ($item['status'] ?? '') === $filterStatus;
            }));

        // Urutan tampil: transaksi terbaru di atas.
        $data = array_reverse($data);

        $jumlahAktif = count($pinjam->getAktif());
        $jumlahTerlambat = $pinjam->getJumlahTerlambat($hariIni);
        $jumlahKembali = count($semua) - $jumlahAktif;

        $pageTitle = 'Peminjaman';
        $content = dirname(__DIR__) . '/views/pinjam/data_pinjam.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menampilkan formulir peminjaman baru. */
    public function create(): void
    {
        $alat = new AlatModel();
        $pinjam = new PinjamModel();

        $alatTersedia = $alat->getTersedia();
        $saranId = $pinjam->nextId();
        $hariIni = ds_hari_ini();

        // Default tenggat: tiga hari setelah tanggal pinjam.
        $tenggatAwal = date('Y-m-d', strtotime($hariIni . ' +3 days'));

        $pageTitle = 'Catat Peminjaman';
        $content = dirname(__DIR__) . '/views/pinjam/tambah_pinjam.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menyimpan peminjaman baru lalu menandai alat sebagai dipinjam. */
    public function save(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php?page=pinjam');
        }

        $kode = ds_str($_POST, 'kode_alat');
        $peminjam = ds_str($_POST, 'nama_peminjam');
        $tanggalPinjam = ds_str($_POST, 'tanggal_pinjam');
        $tanggalTenggat = ds_str($_POST, 'tanggal_tenggat');

        if ($kode === '' || $peminjam === '') {
            ds_flash_set('error', 'Alat dan nama peminjam wajib diisi.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        if (!ds_valid_tanggal($tanggalPinjam) || !ds_valid_tanggal($tanggalTenggat)) {
            ds_flash_set('error', 'Tanggal pinjam dan tenggat harus diisi dengan benar.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        if ($tanggalTenggat < $tanggalPinjam) {
            ds_flash_set('error', 'Tanggal tenggat tidak boleh lebih awal dari tanggal pinjam.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        $alat = new AlatModel();
        $item = $alat->find($kode);

        if ($item === null) {
            ds_flash_set('error', 'Alat dengan kode "' . $kode . '" tidak ditemukan.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        if (($item['status'] ?? '') !== 'tersedia') {
            ds_flash_set('error', 'Alat "' . ($item['nama_alat'] ?? $kode) . '" sedang dipinjam.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        $namaAlat = (string) ($item['nama_alat'] ?? '');
        $pinjam = new PinjamModel();

        $tercatat = $pinjam->save([
            'kode_alat' => $kode,
            'nama_alat' => $namaAlat,
            'nama_peminjam' => $peminjam,
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_tenggat' => $tanggalTenggat,
        ]);

        if (!$tercatat) {
            ds_flash_set('error', 'Peminjaman gagal dicatat. Periksa isian lalu coba lagi.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        $alat->setStatus($kode, 'dipinjam');

        ds_flash_set('success', 'Alat "' . $namaAlat . '" dipinjamkan kepada ' . $peminjam . '.');
        $this->redirect('index.php?page=pinjam');
    }

    /** Menandai alat sudah dikembalikan dan mengembalikan statusnya. */
    public function kembalikan(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php?page=pinjam');
        }

        $id = ds_str($_POST, 'id_pinjam');
        $hariIni = ds_hari_ini();

        $pinjam = new PinjamModel();
        $transaksi = $pinjam->find($id);

        if ($transaksi === null) {
            ds_flash_set('error', 'Transaksi tidak ditemukan.');
            $this->redirect('index.php?page=pinjam');
        }

        if (($transaksi['status'] ?? '') !== 'dipinjam') {
            ds_flash_set('error', 'Transaksi ini sudah dikembalikan sebelumnya.');
            $this->redirect('index.php?page=pinjam');
        }

        if (!$pinjam->kembalikan($id, $hariIni)) {
            ds_flash_set('error', 'Pengembalian gagal dicatat. Coba lagi.');
            $this->redirect('index.php?page=pinjam');
        }

        // Alat kembali tersedia. Bila alatnya sudah dihapus, lewati saja
        // karena transaksinya sendiri tetap tercatat.
        $alat = new AlatModel();
        $alat->setStatus((string) ($transaksi['kode_alat'] ?? ''), 'tersedia');

        $pesan = 'Alat "' . ($transaksi['nama_alat'] ?? '') . '" sudah dikembalikan oleh '
            . ($transaksi['nama_peminjam'] ?? '') . '.';

        $tenggat = (string) ($transaksi['tanggal_tenggat'] ?? '');

        if (ds_valid_tanggal($tenggat) && $hariIni > $tenggat) {
            $pesan .= ' Terlambat ' . ds_selisih_hari($tenggat, $hariIni) . ' hari.';
        }

        ds_flash_set('success', $pesan);
        $this->redirect('index.php?page=pinjam');
    }

    private function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
