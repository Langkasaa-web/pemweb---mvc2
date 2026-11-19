<?php

/**
 * Model data alat.
 * Penyimpanan: satu berkas JSON di folder data/.
 * Semua penulisan memakai berkas sementara + rename agar JSON
 * tidak pernah setengah tertulis saat proses berhenti.
 */
class AlatModel
{
    private string $file;

    public function __construct()
    {
        $this->file = dirname(__DIR__, 2) . '/data/alat.json';
    }

    /** Mengambil semua data alat. */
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

    /** Mengambil alat yang tersedia saja. */
    public function getTersedia(): array
    {
        return array_values(array_filter($this->getAll(), function (array $item): bool {
            return ($item['status'] ?? '') === 'tersedia';
        }));
    }

    /** Menghitung jumlah alat. */
    public function getJumlah(): int
    {
        return count($this->getAll());
    }

    /** Menghitung jumlah alat yang tersedia. */
    public function getJumlahTersedia(): int
    {
        return count($this->getTersedia());
    }

    /** Menghitung jumlah alat yang dipinjam. */
    public function getJumlahDipinjam(): int
    {
        $jumlah = 0;

        foreach ($this->getAll() as $item) {
            if (($item['status'] ?? '') === 'dipinjam') {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /** Mencari satu alat berdasarkan kode. */
    public function find(string $kode): ?array
    {
        $kode = $this->normalizeKode($kode);

        foreach ($this->getAll() as $item) {
            if ($this->normalizeKode((string) ($item['kode_alat'] ?? '')) === $kode) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Menambah alat baru.
     * Mengembalikan false bila kode sudah dipakai atau data tidak valid.
     */
    public function save(array $data): bool
    {
        $kode = $this->normalizeKode((string) ($data['kode_alat'] ?? ''));
        $nama = trim((string) ($data['nama_alat'] ?? ''));

        if ($kode === '' || $nama === '') {
            return false;
        }

        if ($this->find($kode) !== null) {
            return false;
        }

        $alat = $this->getAll();
        $alat[] = [
            'kode_alat' => $kode,
            'nama_alat' => $nama,
            'status' => 'tersedia',
        ];

        return $this->write($alat);
    }

    /** Memperbarui nama alat berdasarkan kode. */
    public function update(array $data): bool
    {
        $kode = $this->normalizeKode((string) ($data['kode_alat'] ?? ''));
        $nama = trim((string) ($data['nama_alat'] ?? ''));

        if ($kode === '' || $nama === '') {
            return false;
        }

        $alat = $this->getAll();
        $ditemukan = false;

        foreach ($alat as $index => $item) {
            if ($this->normalizeKode((string) ($item['kode_alat'] ?? '')) !== $kode) {
                continue;
            }

            $alat[$index]['nama_alat'] = $nama;
            $ditemukan = true;
            break;
        }

        if (!$ditemukan) {
            return false;
        }

        return $this->write($alat);
    }

    /** Menghapus alat berdasarkan kode. */
    public function delete(string $kode): bool
    {
        $kode = $this->normalizeKode($kode);
        $alat = $this->getAll();
        $sisa = array_values(array_filter($alat, function (array $item) use ($kode): bool {
            return $this->normalizeKode((string) ($item['kode_alat'] ?? '')) !== $kode;
        }));

        if (count($sisa) === count($alat)) {
            return false;
        }

        return $this->write($sisa);
    }

    /**
     * Mengubah status alat. Dipakai modul peminjaman saat alat
     * dipinjamkan ('dipinjam') atau dikembalikan ('tersedia').
     */
    public function setStatus(string $kode, string $status): bool
    {
        $kode = $this->normalizeKode($kode);
        $alat = $this->getAll();
        $ditemukan = false;

        foreach ($alat as $index => $item) {
            if ($this->normalizeKode((string) ($item['kode_alat'] ?? '')) !== $kode) {
                continue;
            }

            $alat[$index]['status'] = $status;
            $ditemukan = true;
            break;
        }

        if (!$ditemukan) {
            return false;
        }

        return $this->write($alat);
    }

    /** Kode alat disimpan dalam huruf kapital tanpa spasi di tepi. */
    private function normalizeKode(string $kode): string
    {
        return strtoupper(trim($kode));
    }

    /**
     * Menulis seluruh koleksi ke berkas JSON.
     * Gagal dengan aman: berkas asli tetap utuh bila rename gagal.
     */
    private function write(array $alat): bool
    {
        $json = json_encode($alat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return false;
        }

        $dir = dirname($this->file);

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $tmp = tempnam($dir, 'alat-');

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
