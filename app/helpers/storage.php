<?php

/**
 * Lapisan penyimpanan data.
 *
 * - Di komputer/XAMPP: memakai berkas JSON di folder data/ seperti biasa.
 * - Di Vercel: memakai Vercel Blob private melalui BLOB_READ_WRITE_TOKEN.
 *
 * Dengan begini model tetap memanggil ds_storage_read()/ds_storage_write(),
 * tanpa perlu tahu data sedang disimpan di mana.
 */

/** Tentukan apakah aplikasi sedang berjalan dengan Vercel Blob. */
function ds_storage_is_blob(): bool
{
    $token = getenv('BLOB_READ_WRITE_TOKEN');

    return is_string($token) && $token !== '';
}

/** Nama berkas dibatasi supaya tidak keluar dari folder data/. */
function ds_storage_nama_valid(string $nama): bool
{
    return preg_match('/^[A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)*$/', $nama) === 1
        && strpos($nama, '..') === false;
}

/** Lokal: path berkas di folder data/. */
function ds_storage_path_lokal(string $nama): string
{
    return dirname(__DIR__, 2) . '/data/' . $nama;
}

/** Ambil isi data. Mengembalikan '' bila belum ada. */
function ds_storage_read(string $nama): string
{
    if (!ds_storage_nama_valid($nama)) {
        return '';
    }

    if (!ds_storage_is_blob()) {
        $path = ds_storage_path_lokal($nama);

        return is_file($path) ? (string) @file_get_contents($path) : '';
    }

    $storeId = ds_blob_store_id();
    $token = (string) getenv('BLOB_READ_WRITE_TOKEN');

    if ($storeId === '') {
        error_log('Vercel Blob: store id tidak ditemukan dari token.');

        return '';
    }

    $url = 'https://' . $storeId . '.private.blob.vercel-storage.com/' . ds_blob_path($nama) . '?cache=0';

    return ds_blob_request($url, [
        'authorization: Bearer ' . $token,
    ], 'GET');
}

/** Tulis seluruh isi data. Mengembalikan true bila berhasil. */
function ds_storage_write(string $nama, string $isi): bool
{
    if (!ds_storage_nama_valid($nama)) {
        return false;
    }

    if (!ds_storage_is_blob()) {
        $path = ds_storage_path_lokal($nama);
        $dir = dirname($path);

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $tmp = tempnam($dir, 'ds-');

        if ($tmp === false) {
            return false;
        }

        if (@file_put_contents($tmp, $isi, LOCK_EX) === false) {
            @unlink($tmp);
            return false;
        }

        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            return false;
        }

        return true;
    }

    $storeId = ds_blob_store_id();
    $token = (string) getenv('BLOB_READ_WRITE_TOKEN');

    if ($storeId === '') {
        error_log('Vercel Blob: store id tidak ditemukan dari token.');

        return false;
    }

    // Format REST API Vercel Blob: PUT /api/blob/?pathname=<path>
    $url = 'https://vercel.com/api/blob/?pathname=' . rawurlencode(ds_blob_path($nama));
    $headers = [
        'authorization: Bearer ' . $token,
        'x-vercel-blob-store-id: ' . $storeId,
        'x-api-version: 13',
        'x-vercel-blob-access: private',
        'x-allow-overwrite: 1',
        'x-add-random-suffix: 0',
        'x-cache-control-max-age: 60',
        'x-content-type: application/json',
        'content-type: application/json; charset=utf-8',
    ];

    $hasil = ds_blob_request($url, $headers, 'PUT', $isi);

    return $hasil !== null;
}

/**
 * Kunci eksklusif untuk operasi baca-ubah-tulis pada satu berkas data.
 * Lokal: flock pada berkas <nama>.lock. Di Vercel Blob tidak ada kunci
 * lintas instance, jadi mengembalikan null dan operasi berjalan tanpa kunci.
 */
function ds_storage_lock(string $nama)
{
    if (!ds_storage_nama_valid($nama) || ds_storage_is_blob()) {
        return null;
    }

    $path = ds_storage_path_lokal($nama . '.lock');
    $dir = dirname($path);

    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }

    $handle = @fopen($path, 'c');

    if ($handle === false) {
        return null;
    }

    if (!@flock($handle, LOCK_EX)) {
        @fclose($handle);

        return null;
    }

    return $handle;
}

/** Melepas kunci dari ds_storage_lock(). Aman dipanggil dengan null. */
function ds_storage_unlock($handle): void
{
    if (is_resource($handle)) {
        @flock($handle, LOCK_UN);
        @fclose($handle);
    }
}

/** Hapus satu objek (dipakai session handler). */
function ds_storage_delete(string $nama): bool
{
    if (!ds_storage_nama_valid($nama)) {
        return false;
    }

    if (!ds_storage_is_blob()) {
        $path = ds_storage_path_lokal($nama);

        return !is_file($path) || @unlink($path);
    }

    $storeId = ds_blob_store_id();
    $token = (string) getenv('BLOB_READ_WRITE_TOKEN');

    if ($storeId === '') {
        return false;
    }

    $url = 'https://' . $storeId . '.private.blob.vercel-storage.com/' . ds_blob_path($nama);
    $body = json_encode(['urls' => [$url]], JSON_UNESCAPED_SLASHES);

    if ($body === false) {
        return false;
    }

    $hasil = ds_blob_request('https://vercel.com/api/blob/delete', [
        'authorization: Bearer ' . $token,
        'x-vercel-blob-store-id: ' . $storeId,
        'x-api-version: 13',
        'content-type: application/json',
    ], 'POST', $body);

    return $hasil !== null;
}

/**
 * Store id ada di dalam token: vercel_blob_rw_<storeId>_<rahasia>.
 * BLOB_STORE_ID juga dipakai bila tersedia.
 */
function ds_blob_store_id(): string
{
    $storeId = getenv('BLOB_STORE_ID');

    if (is_string($storeId) && $storeId !== '') {
        return preg_replace('/^store_/', '', $storeId) ?? '';
    }

    $token = (string) getenv('BLOB_READ_WRITE_TOKEN');
    $bagian = explode('_', $token);

    return $bagian[3] ?? '';
}

/** Path objek di Blob. */
function ds_blob_path(string $nama): string
{
    return 'app-data/' . str_replace('\\', '/', $nama);
}

/** Permintaan HTTP memakai cURL. null berarti gagal. */
function ds_blob_request(string $url, array $headers, string $method, string $body = ''): ?string
{
    if (!function_exists('curl_init')) {
        error_log('Vercel Blob: ekstensi cURL PHP belum aktif.');

        return null;
    }

    $ch = curl_init($url);

    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    if ($body !== '') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $hasil = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $galat = curl_error($ch);
    curl_close($ch);

    if ($hasil === false) {
        error_log('Vercel Blob gagal (' . $method . '): ' . $galat);

        return null;
    }

    if ($status === 404 && $method === 'GET') {
        return '';
    }

    if ($status < 200 || $status >= 300) {
        error_log('Vercel Blob status ' . $status . ' untuk ' . $method . ' ' . $url);

        return null;
    }

    return (string) $hasil;
}
