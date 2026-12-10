<?php

/**
 * Model data alat.
 * Penyimpanan memakai ds_storage_read/write(): berkas JSON di XAMPP,
 * Vercel Blob saat di-deploy. Cara pakainya tetap sama.
 */
class AlatModel
{
    /**
     * Mengambil semua data alat dengan bentuk yang sudah dinormalisasi.
     * Data lama yang belum punya "jumlah" dianggap 1 unit, dan field
     * "status" tidak lagi dipakai karena ketersediaan dihitung dari transaksi.
     */
    public function getAll(): array
    {
        $isi = ds_storage_read('alat.json');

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

            $bersih = $this->normalisasi($item);

            if ($bersih['kode_alat'] !== '') {
                $hasil[] = $bersih;
            }
        }

        return $hasil;
    }

    /** Menghitung jumlah baris alat (bukan unit). */
    public function getJumlah(): int
    {
        return count($this->getAll());
    }

    /** Menghitung total unit dari seluruh alat. */
    public function getTotalUnit(): int
    {
        $jumlah = 0;

        foreach ($this->getAll() as $item) {
            $jumlah += (int) ($item['jumlah'] ?? 0);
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
        $jumlah = (int) ($data['jumlah'] ?? 0);

        if ($kode === '' || $nama === '' || $jumlah < 1) {
            return false;
        }

        if ($this->find($kode) !== null) {
            return false;
        }

        $alat = $this->getAll();
        $alat[] = [
            'kode_alat' => $kode,
            'nama_alat' => $nama,
            'jumlah' => $jumlah,
        ];

        return $this->write($alat);
    }

    /** Memperbarui nama dan jumlah unit alat berdasarkan kode. */
    public function update(array $data): bool
    {
        $kode = $this->normalizeKode((string) ($data['kode_alat'] ?? ''));
        $nama = trim((string) ($data['nama_alat'] ?? ''));
        $jumlah = (int) ($data['jumlah'] ?? 0);

        if ($kode === '' || $nama === '' || $jumlah < 1) {
            return false;
        }

        $alat = $this->getAll();
        $ditemukan = false;

        foreach ($alat as $index => $item) {
            if ($this->normalizeKode((string) ($item['kode_alat'] ?? '')) !== $kode) {
                continue;
            }

            $alat[$index]['nama_alat'] = $nama;
            $alat[$index]['jumlah'] = $jumlah;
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
     * Menyeragamkan satu baris alat. Hanya kode, nama, dan jumlah yang
     * disimpan; status ketersediaan tidak lagi menjadi bagian data alat.
     */
    private function normalisasi(array $item): array
    {
        $jumlah = (int) ($item['jumlah'] ?? 1);

        return [
            'kode_alat' => $this->normalizeKode((string) ($item['kode_alat'] ?? '')),
            'nama_alat' => trim((string) ($item['nama_alat'] ?? '')),
            'jumlah' => $jumlah < 1 ? 1 : $jumlah,
        ];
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
