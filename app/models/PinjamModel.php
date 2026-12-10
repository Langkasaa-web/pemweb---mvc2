<?php

require_once dirname(__DIR__) . '/helpers/ui.php';
require_once __DIR__ . '/AlatModel.php';

/**
 * Model transaksi peminjaman.
 * Penyimpanan memakai ds_storage_read/write(): berkas JSON di XAMPP,
 * Vercel Blob saat di-deploy.
 */
class PinjamModel
{
    /**
     * Mengambil seluruh transaksi (urutan penyimpanan).
     * Transaksi lama tanpa "jumlah_pinjam" dianggap meminjam 1 unit.
     */
    public function getAll(): array
    {
        $isi = ds_storage_read('pinjam.json');

        if (trim($isi) === '') {
            return [];
        }

        $data = json_decode($isi, true);

        if (!is_array($data)) {
            return [];
        }

        $hasil = [];

        foreach ($data as $item) {
            if (!is_array($item)) {
                continue;
            }

            $item['kode_alat'] = $this->normalizeKode((string) ($item['kode_alat'] ?? ''));
            $item['jumlah_pinjam'] = $this->qty($item);

            if (!isset($item['status']) || !is_string($item['status'])) {
                $item['status'] = 'dipinjam';
            }

            $hasil[] = $item;
        }

        return $hasil;
    }

    /** Total unit yang sedang dipinjam per kode alat. */
    public function jumlahDipinjamPerAlat(): array
    {
        $map = [];

        foreach ($this->getAktif() as $item) {
            $kode = $this->normalizeKode((string) ($item['kode_alat'] ?? ''));

            if ($kode === '') {
                continue;
            }

            $map[$kode] = ($map[$kode] ?? 0) + $this->qty($item);
        }

        return $map;
    }

    /** Sisa stok satu alat = jumlah unit - yang sedang dipinjam. */
    public function getSisaStok(string $kode): int
    {
        $kode = $this->normalizeKode($kode);
        $alat = (new AlatModel())->find($kode);

        if ($alat === null) {
            return 0;
        }

        $dipakai = $this->jumlahDipinjamPerAlat()[$kode] ?? 0;

        return max(0, (int) ($alat['jumlah'] ?? 0) - $dipakai);
    }

    /** Transaksi yang masih berjalan (alat belum dikembalikan). */
    public function getAktif(): array
    {
        return array_values(array_filter($this->getAll(), function (array $item): bool {
            return ($item['status'] ?? '') === 'dipinjam';
        }));
    }

    /** Mencari satu transaksi berdasarkan id. */
    public function find(string $id): ?array
    {
        foreach ($this->getAll() as $item) {
            if ((string) ($item['id_pinjam'] ?? '') === $id) {
                return $item;
            }
        }

        return null;
    }

    /** Transaksi aktif untuk satu kode alat, bila ada. */
    public function findAktifByAlat(string $kode): ?array
    {
        $kode = $this->normalizeKode($kode);

        foreach ($this->getAktif() as $item) {
            if ($this->normalizeKode((string) ($item['kode_alat'] ?? '')) === $kode) {
                return $item;
            }
        }

        return null;
    }

    /** Saran id berikutnya dengan pola P001, P002, ... */
    public function nextId(): string
    {
        $max = 0;

        foreach ($this->getAll() as $item) {
            if (preg_match('/^P(\d+)$/', (string) ($item['id_pinjam'] ?? ''), $cocok)) {
                $max = max($max, (int) $cocok[1]);
            }
        }

        return 'P' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Mencatat peminjaman baru.
     * Ditolak bila data tidak lengkap, tanggal tidak masuk akal, alat
     * tidak ada, atau jumlah pinjam melebihi sisa stok. Baca-ubah-tulis
     * dikunci agar dua peminjaman bersamaan tidak saling menimpa.
     */
    public function save(array $data): bool
    {
        $kode = $this->normalizeKode((string) ($data['kode_alat'] ?? ''));
        $peminjam = trim((string) ($data['nama_peminjam'] ?? ''));
        $tanggalPinjam = (string) ($data['tanggal_pinjam'] ?? '');
        $jumlahPinjam = (int) ($data['jumlah_pinjam'] ?? 0);

        if ($kode === '' || $peminjam === '' || $jumlahPinjam < 1) {
            return false;
        }

        if (!ds_valid_tanggal($tanggalPinjam)) {
            return false;
        }

        if ($tanggalPinjam > ds_hari_ini()) {
            return false;
        }

        $lock = ds_storage_lock('pinjam.json');

        try {
            $alat = (new AlatModel())->find($kode);

            if ($alat === null) {
                return false;
            }

            $dipakai = $this->jumlahDipinjamPerAlat()[$kode] ?? 0;
            $sisa = max(0, (int) ($alat['jumlah'] ?? 0) - $dipakai);

            if ($jumlahPinjam > $sisa) {
                return false;
            }

            $transaksi = $this->getAll();
            $transaksi[] = [
                'id_pinjam' => $this->nextId(),
                'kode_alat' => $kode,
                'nama_alat' => trim((string) ($data['nama_alat'] ?? ($alat['nama_alat'] ?? ''))),
                'nama_peminjam' => $peminjam,
                'jumlah_pinjam' => $jumlahPinjam,
                'tanggal_pinjam' => $tanggalPinjam,
                'tanggal_kembali' => null,
                'status' => 'dipinjam',
            ];

            return $this->write($transaksi);
        } finally {
            ds_storage_unlock($lock);
        }
    }

    /**
     * Menandai transaksi selesai (alat sudah dikembalikan).
     * Transaksi yang sudah pernah dikembalikan tidak diubah lagi.
     */
    public function kembalikan(string $id, string $tanggalKembali): bool
    {
        if (!ds_valid_tanggal($tanggalKembali)) {
            return false;
        }

        $lock = ds_storage_lock('pinjam.json');

        try {
            $transaksi = $this->getAll();
            $ditemukan = false;

            foreach ($transaksi as $index => $item) {
                if ((string) ($item['id_pinjam'] ?? '') !== $id) {
                    continue;
                }

                if (($item['status'] ?? '') !== 'dipinjam') {
                    return false;
                }

                if ($tanggalKembali < (string) ($item['tanggal_pinjam'] ?? '')) {
                    return false;
                }

                $transaksi[$index]['status'] = 'kembali';
                $transaksi[$index]['tanggal_kembali'] = $tanggalKembali;
                $ditemukan = true;
                break;
            }

            if (!$ditemukan) {
                return false;
            }

            return $this->write($transaksi);
        } finally {
            ds_storage_unlock($lock);
        }
    }

    /**
     * Menyaring transaksi berdasarkan tanggal pinjam (inklusif).
     * $dari / $sampai boleh kosong, artinya batas itu diabaikan.
     */
    public function filter(array $transaksi, string $dari, string $sampai): array
    {
        return array_values(array_filter($transaksi, function (array $item) use ($dari, $sampai): bool {
            $tanggal = (string) ($item['tanggal_pinjam'] ?? '');

            if ($dari !== '' && $tanggal < $dari) {
                return false;
            }

            if ($sampai !== '' && $tanggal > $sampai) {
                return false;
            }

            return true;
        }));
    }

    /** Jumlah unit pada satu transaksi; minimal 1. */
    private function qty(array $item): int
    {
        $qty = (int) ($item['jumlah_pinjam'] ?? 1);

        return $qty < 1 ? 1 : $qty;
    }

    /** Kode alat dibandingkan tanpa pengaruh huruf besar/kecil dan spasi tepi. */
    private function normalizeKode(string $kode): string
    {
        return strtoupper(trim($kode));
    }

    /** Menulis seluruh koleksi lewat lapisan penyimpanan. */
    private function write(array $transaksi): bool
    {
        $json = json_encode($transaksi, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return false;
        }

        return ds_storage_write('pinjam.json', $json);
    }
}
