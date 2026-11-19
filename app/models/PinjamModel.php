<?php

require_once dirname(__DIR__) . '/helpers/ui.php';

/**
 * Model transaksi peminjaman.
 * Penyimpanan: satu berkas JSON di folder data/.
 * Sama seperti AlatModel, penulisan memakai berkas sementara + rename
 * agar JSON tidak pernah setengah tertulis.
 */
class PinjamModel
{
    private string $file;

    public function __construct()
    {
        $this->file = dirname(__DIR__, 2) . '/data/pinjam.json';
    }

    /** Mengambil seluruh transaksi apa adanya (urutan penyimpanan). */
    public function getAll(): array
    {
        if (!is_file($this->file)) {
            return [];
        }

        $isi = file_get_contents($this->file);

        if ($isi === false || trim($isi) === '') {
            return [];
        }

        $data = json_decode($isi, true);

        return is_array($data) ? $data : [];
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

    /** Menghitung transaksi aktif yang sudah melewati tenggat. */
    public function getJumlahTerlambat(string $hariIni): int
    {
        $jumlah = 0;

        foreach ($this->getAktif() as $item) {
            if (ds_terlambat($item, $hariIni)) {
                $jumlah++;
            }
        }

        return $jumlah;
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
     * Mengembalikan false bila data tidak lengkap, tenggat lebih awal
     * dari tanggal pinjam, atau alat masih dipinjam orang lain.
     */
    public function save(array $data): bool
    {
        $kode = $this->normalizeKode((string) ($data['kode_alat'] ?? ''));
        $peminjam = trim((string) ($data['nama_peminjam'] ?? ''));
        $tanggalPinjam = (string) ($data['tanggal_pinjam'] ?? '');
        $tanggalTenggat = (string) ($data['tanggal_tenggat'] ?? '');

        if ($kode === '' || $peminjam === '') {
            return false;
        }

        if (!ds_valid_tanggal($tanggalPinjam) || !ds_valid_tanggal($tanggalTenggat)) {
            return false;
        }

        if ($tanggalTenggat < $tanggalPinjam) {
            return false;
        }

        if ($this->findAktifByAlat($kode) !== null) {
            return false;
        }

        $transaksi = $this->getAll();
        $transaksi[] = [
            'id_pinjam' => $this->nextId(),
            'kode_alat' => $kode,
            'nama_alat' => trim((string) ($data['nama_alat'] ?? '')),
            'nama_peminjam' => $peminjam,
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_tenggat' => $tanggalTenggat,
            'tanggal_kembali' => null,
            'status' => 'dipinjam',
        ];

        return $this->write($transaksi);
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

        $transaksi = $this->getAll();
        $ditemukan = false;

        foreach ($transaksi as $index => $item) {
            if ((string) ($item['id_pinjam'] ?? '') !== $id) {
                continue;
            }

            if (($item['status'] ?? '') !== 'dipinjam') {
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

    /** Kode alat dibandingkan tanpa pengaruh huruf besar/kecil dan spasi tepi. */
    private function normalizeKode(string $kode): string
    {
        return strtoupper(trim($kode));
    }

    /** Menulis seluruh koleksi ke berkas JSON. */
    private function write(array $transaksi): bool
    {
        $json = json_encode($transaksi, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return false;
        }

        $dir = dirname($this->file);

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $tmp = tempnam($dir, 'pinjam-');

        if ($tmp === false) {
            return false;
        }

        if (file_put_contents($tmp, $json, LOCK_EX) === false) {
            @unlink($tmp);
            return false;
        }

        if (!@rename($tmp, $this->file)) {
            @unlink($tmp);
            return false;
        }

        return true;
    }
}
