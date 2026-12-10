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

        $jumlahAktif = 0;
        $jumlahKembali = 0;

        foreach ($semua as $item) {
            $qty = max(1, (int) ($item['jumlah_pinjam'] ?? 1));

            if (($item['status'] ?? '') === 'kembali') {
                $jumlahKembali += $qty;
            } else {
                $jumlahAktif += $qty;
            }
        }

        $pageTitle = 'Peminjaman';
        $content = dirname(__DIR__) . '/views/pinjam/data_pinjam.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menampilkan formulir peminjaman baru. */
    public function create(): void
    {
        $alat = new AlatModel();
        $pinjam = new PinjamModel();

        // Hanya alat yang masih punya sisa stok yang bisa dipilih.
        $dipakai = $pinjam->jumlahDipinjamPerAlat();
        $alatTersedia = [];

        foreach ($alat->getAll() as $item) {
            $kode = (string) ($item['kode_alat'] ?? '');
            $sisa = (int) ($item['jumlah'] ?? 0) - ($dipakai[$kode] ?? 0);

            if ($sisa > 0) {
                $item['sisa'] = $sisa;
                $alatTersedia[] = $item;
            }
        }

        $saranId = $pinjam->nextId();
        $hariIni = ds_hari_ini();

        $pageTitle = 'Catat Peminjaman';
        $content = dirname(__DIR__) . '/views/pinjam/tambah_pinjam.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menyimpan peminjaman baru bila stok dan tanggalnya valid. */
    public function save(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php?page=pinjam');
        }

        $kode = ds_str($_POST, 'kode_alat');
        $peminjam = ds_str($_POST, 'nama_peminjam');
        $tanggalPinjam = ds_str($_POST, 'tanggal_pinjam');
        $jumlahPinjam = ds_int($_POST, 'jumlah_pinjam', 0, 100000);
        $hariIni = ds_hari_ini();

        if ($kode === '' || $peminjam === '') {
            ds_flash_set('error', 'Alat dan nama peminjam wajib diisi.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        if ($jumlahPinjam < 1) {
            ds_flash_set('error', 'Jumlah pinjam minimal 1 unit.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        if (!ds_valid_tanggal($tanggalPinjam)) {
            ds_flash_set('error', 'Tanggal pinjam harus diisi dengan benar.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        if ($tanggalPinjam > $hariIni) {
            ds_flash_set('error', 'Tanggal pinjam tidak boleh di masa depan.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        $alat = new AlatModel();
        $item = $alat->find($kode);

        if ($item === null) {
            ds_flash_set('error', 'Alat dengan kode "' . $kode . '" tidak ditemukan.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        $pinjam = new PinjamModel();
        $sisa = $pinjam->getSisaStok((string) ($item['kode_alat'] ?? $kode));

        if ($jumlahPinjam > $sisa) {
            ds_flash_set('error', 'Stok "' . ($item['nama_alat'] ?? $kode) . '" tidak cukup. Sisa ' . $sisa . ' unit.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        $namaAlat = (string) ($item['nama_alat'] ?? '');

        $tercatat = $pinjam->save([
            'kode_alat' => $kode,
            'nama_alat' => $namaAlat,
            'nama_peminjam' => $peminjam,
            'jumlah_pinjam' => $jumlahPinjam,
            'tanggal_pinjam' => $tanggalPinjam,
        ]);

        if (!$tercatat) {
            ds_flash_set('error', 'Peminjaman gagal dicatat. Stok mungkin sudah berubah; periksa isian lalu coba lagi.');
            $this->redirect('index.php?page=pinjam&method=create');
        }

        ds_flash_set('success', $jumlahPinjam . ' unit "' . $namaAlat . '" dipinjamkan kepada ' . $peminjam . '.');
        $this->redirect('index.php?page=pinjam');
    }

    /** Menandai transaksi selesai; stok alat otomatis kembali tersedia. */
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

        $jumlah = max(1, (int) ($transaksi['jumlah_pinjam'] ?? 1));

        $pesan = $jumlah . ' unit "' . ($transaksi['nama_alat'] ?? '') . '" sudah dikembalikan oleh '
            . ($transaksi['nama_peminjam'] ?? '') . '.';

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
