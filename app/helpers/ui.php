<?php
/**
 * Helper tampilan.
 * Fungsi kecil yang dipakai bersama oleh seluruh view.
 */

if (!function_exists('ds_e')) {
    /** Escaping keluaran. Alias pendek agar view tetap terbaca. */
    function ds_e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ds_str')) {
    /**
     * Membaca nilai string dari array superglobal dengan aman.
     * Nilai non-string (mis. `?kode_alat[]=x`) diabaikan agar tidak
     * memicu warning "Array to string conversion".
     */
    function ds_str(array $source, string $key, bool $trim = true): string
    {
        $value = $source[$key] ?? '';

        if (!is_string($value)) {
            return '';
        }

        return $trim ? trim($value) : $value;
    }
}

if (!function_exists('ds_next_code')) {
    /**
     * Menebak kode alat berikutnya dari pola A001, A002, ...
     * Hanya saran tampilan; keunikan tetap divalidasi di model.
     */
    function ds_next_code(array $alat): string
    {
        $max = 0;

        foreach ($alat as $item) {
            if (preg_match('/^([A-Za-z]+)(\d+)$/', (string) ($item['kode_alat'] ?? ''), $m)) {
                $max = max($max, (int) $m[2]);
            }
        }

        return 'A' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('ds_pct')) {
    /** Persentase aman (0-100). Mengembalikan 0 bila total nol. */
    function ds_pct(int $part, int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($part / $total) * 100, 1);
    }
}

if (!function_exists('ds_hari_ini')) {
    /** Tanggal hari ini dalam format Y-m-d (siap disimpan ke JSON). */
    function ds_hari_ini(): string
    {
        return date('Y-m-d');
    }
}

if (!function_exists('ds_valid_tanggal')) {
    /**
     * Memeriksa teks bertanggal.
     * Selain formatnya benar, tanggal juga harus ada di kalender
     * (mis. 2026-02-31 ditolak karena tidak pernah ada).
     */
    function ds_valid_tanggal(string $tanggal): bool
    {
        $hasil = DateTime::createFromFormat('Y-m-d', $tanggal);

        return $hasil !== false && $hasil->format('Y-m-d') === $tanggal;
    }
}

if (!function_exists('ds_tanggal')) {
    /** Menampilkan tanggal Y-m-d menjadi bentuk singkat, mis. "19 Nov 2026". */
    function ds_tanggal(?string $tanggal, string $kosong = '-'): string
    {
        if (!is_string($tanggal) || !ds_valid_tanggal($tanggal)) {
            return $kosong;
        }

        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        [$tahun, $nomorBulan, $hari] = explode('-', $tanggal);

        return (int) $hari . ' ' . $bulan[(int) $nomorBulan] . ' ' . $tahun;
    }
}

if (!function_exists('ds_selisih_hari')) {
    /**
     * Jumlah hari dari $dari ke $ke.
     * Hasil positif berarti $ke lebih baru, negatif berarti sebaliknya.
     */
    function ds_selisih_hari(string $dari, string $ke): int
    {
        $awal = strtotime($dari);
        $akhir = strtotime($ke);

        if ($awal === false || $akhir === false) {
            return 0;
        }

        return (int) floor(($akhir - $awal) / 86400);
    }
}

if (!function_exists('ds_terlambat')) {
    /** Apakah transaksi masih berjalan tetapi sudah melewati tenggat. */
    function ds_terlambat(array $transaksi, string $hariIni): bool
    {
        $tenggat = (string) ($transaksi['tanggal_tenggat'] ?? '');

        return ($transaksi['status'] ?? '') === 'dipinjam'
            && ds_valid_tanggal($tenggat)
            && $tenggat < $hariIni;
    }
}
