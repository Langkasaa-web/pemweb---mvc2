<?php

require_once dirname(__DIR__) . '/models/AlatModel.php';
require_once dirname(__DIR__) . '/models/PinjamModel.php';
require_once dirname(__DIR__) . '/helpers/ui.php';
require_once dirname(__DIR__) . '/helpers/flash.php';

class AlatController
{
    /** Menampilkan daftar alat. */
    public function index(): void
    {
        $model = new AlatModel();
        $pinjam = new PinjamModel();

        // Lengkapi tiap alat dengan jumlah unit yang sedang dipinjam
        // dan sisa stok, supaya view tidak perlu menghitung sendiri.
        $dipakai = $pinjam->jumlahDipinjamPerAlat();
        $data = $model->getAll();

        foreach ($data as $index => $item) {
            $kode = (string) ($item['kode_alat'] ?? '');
            $dipinjam = (int) ($dipakai[$kode] ?? 0);
            $data[$index]['dipinjam'] = $dipinjam;
            $data[$index]['sisa'] = max(0, (int) ($item['jumlah'] ?? 0) - $dipinjam);
        }

        $pageTitle = 'Data Alat';
        $content = dirname(__DIR__) . '/views/alat/data_alat.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menampilkan formulir tambah alat. */
    public function create(): void
    {
        $model = new AlatModel();
        $saranKode = ds_next_code($model->getAll());

        $pageTitle = 'Tambah Alat';
        $content = dirname(__DIR__) . '/views/alat/tambah_alat.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menyimpan alat baru. */
    public function save(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php?page=alat');
        }

        $kode = ds_str($_POST, 'kode_alat');
        $nama = ds_str($_POST, 'nama_alat');
        $jumlah = ds_int($_POST, 'jumlah', 0, 100000);

        if ($kode === '' || $nama === '') {
            ds_flash_set('error', 'Kode dan nama alat wajib diisi.');
            $this->redirect('index.php?page=alat&method=create');
        }

        if ($jumlah < 1) {
            ds_flash_set('error', 'Jumlah alat minimal 1 unit.');
            $this->redirect('index.php?page=alat&method=create');
        }

        $model = new AlatModel();

        if ($model->find($kode) !== null) {
            ds_flash_set('error', 'Kode alat "' . $kode . '" sudah dipakai. Gunakan kode lain.');
            $this->redirect('index.php?page=alat&method=create');
        }

        if (!$model->save(['kode_alat' => $kode, 'nama_alat' => $nama, 'jumlah' => $jumlah])) {
            ds_flash_set('error', 'Data alat gagal disimpan. Periksa isian lalu coba lagi.');
            $this->redirect('index.php?page=alat&method=create');
        }

        ds_flash_set('success', 'Alat "' . $nama . '" berhasil ditambahkan.');
        $this->redirect('index.php?page=alat');
    }

    /** Menampilkan formulir edit. */
    public function edit(): void
    {
        $kode = ds_str($_GET, 'kode_alat');
        $model = new AlatModel();
        $alat = $model->find($kode);

        if ($alat === null) {
            ds_flash_set('error', 'Alat dengan kode "' . $kode . '" tidak ditemukan.');
            $this->redirect('index.php?page=alat');
        }

        $pinjam = new PinjamModel();
        $kodeNormal = (string) ($alat['kode_alat'] ?? $kode);
        $dipinjamUnit = (int) ($pinjam->jumlahDipinjamPerAlat()[$kodeNormal] ?? 0);
        $sisaUnit = max(0, (int) ($alat['jumlah'] ?? 0) - $dipinjamUnit);

        $pageTitle = 'Edit Alat';
        $content = dirname(__DIR__) . '/views/alat/edit_alat.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }

    /** Menyimpan perubahan data alat. */
    public function update(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php?page=alat');
        }

        $kode = ds_str($_POST, 'kode_alat');
        $nama = ds_str($_POST, 'nama_alat');
        $jumlah = ds_int($_POST, 'jumlah', 0, 100000);

        if ($kode === '' || $nama === '') {
            ds_flash_set('error', 'Nama alat tidak boleh kosong.');
            $this->redirect('index.php?page=alat&method=edit&kode_alat=' . urlencode($kode));
        }

        if ($jumlah < 1) {
            ds_flash_set('error', 'Jumlah alat minimal 1 unit.');
            $this->redirect('index.php?page=alat&method=edit&kode_alat=' . urlencode($kode));
        }

        $pinjam = new PinjamModel();
        $kodeNormal = strtoupper(trim($kode));
        $dipinjamUnit = (int) ($pinjam->jumlahDipinjamPerAlat()[$kodeNormal] ?? 0);

        if ($jumlah < $dipinjamUnit) {
            ds_flash_set('error', 'Jumlah tidak boleh kurang dari ' . $dipinjamUnit . ' unit yang sedang dipinjam.');
            $this->redirect('index.php?page=alat&method=edit&kode_alat=' . urlencode($kode));
        }

        $model = new AlatModel();

        if (!$model->update(['kode_alat' => $kode, 'nama_alat' => $nama, 'jumlah' => $jumlah])) {
            ds_flash_set('error', 'Perubahan gagal disimpan. Alat mungkin sudah dihapus.');
            $this->redirect('index.php?page=alat');
        }

        ds_flash_set('success', 'Data alat "' . $nama . '" berhasil diperbarui.');
        $this->redirect('index.php?page=alat');
    }

    /** Menghapus alat. */
    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->redirect('index.php?page=alat');
        }

        $kode = ds_str($_POST, 'kode_alat');
        $model = new AlatModel();
        $alat = $model->find($kode);

        if ($alat === null) {
            ds_flash_set('error', 'Alat tidak ditemukan atau sudah dihapus.');
            $this->redirect('index.php?page=alat');
        }

        // Alat yang masih punya unit di luar tidak boleh dihapus agar
        // transaksi aktifnya tidak kehilangan data inventaris.
        $pinjam = new PinjamModel();

        if ($pinjam->findAktifByAlat($kode) !== null) {
            ds_flash_set('error', 'Alat "' . ($alat['nama_alat'] ?? $kode) . '" tidak bisa dihapus karena masih dipinjam.');
            $this->redirect('index.php?page=alat');
        }

        if (!$model->delete($kode)) {
            ds_flash_set('error', 'Alat gagal dihapus. Coba lagi.');
            $this->redirect('index.php?page=alat');
        }

        ds_flash_set('success', 'Alat "' . ($alat['nama_alat'] ?? $kode) . '" telah dihapus.');
        $this->redirect('index.php?page=alat');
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
