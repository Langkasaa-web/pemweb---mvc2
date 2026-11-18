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
