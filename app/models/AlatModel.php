<?php

/**
 * Model data alat.
 * Penyimpanan memakai ds_storage_read/write(): berkas JSON di XAMPP,
 * Vercel Blob saat di-deploy. Cara pakainya tetap sama.
 */
class AlatModel
{
    /** Mengambil semua data alat. */
    public function getAll(): array
    {
        $isi = ds_storage_read('alat.json');

        if (trim($isi) === '') {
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

    /** Menulis seluruh koleksi lewat lapisan penyimpanan. */
    private function write(array $alat): bool
    {
        $json = json_encode($alat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return false;
        }

        return ds_storage_write('alat.json', $json);
    }
}
