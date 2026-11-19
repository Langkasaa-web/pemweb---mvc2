<?php

require_once __DIR__ . '/storage.php';

/**
 * Session handler untuk Vercel.
 *
 * PHP menyimpan session sebagai string berserialisasi. Handler ini
 * menaruh string tersebut di Vercel Blob dengan kunci
 * app-data/sessions/sess_<id session>.
 */
class BlobSessionHandler implements SessionHandlerInterface
{
    /** @var array<string, string> Data awal supaya tidak menulis ulang tanpa perubahan. */
    private array $dataAwal = [];

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $kunci = $this->kunci($id);
        $isi = ds_storage_read($kunci);

        $this->dataAwal[$id] = $isi;

        return $isi;
    }

    public function write(string $id, string $data): bool
    {
        if (($this->dataAwal[$id] ?? null) === $data) {
            return true;
        }

        $kunci = $this->kunci($id);

        if (!ds_storage_write($kunci, $data)) {
            return false;
        }

        // Blob bisa sedikit lambat menampilkan object yang baru ditulis.
        // Tunggu sebentar agar request berikutnya tidak membaca session lama.
        for ($i = 0; $i < 5; $i++) {
            if (ds_storage_read($kunci) === $data) {
                break;
            }

            usleep(100000);
        }

        return true;
    }

    public function destroy(string $id): bool
    {
        unset($this->dataAwal[$id]);

        return ds_storage_delete($this->kunci($id));
    }

    public function gc(int $max_lifetime): int|false
    {
        // Session lama dibiarkan; Blob tidak perlu dibersihkan tiap request.
        return 0;
    }

    /** Nama kunci dibatasi karakter aman. */
    private function kunci(string $id): string
    {
        $aman = preg_replace('/[^A-Za-z0-9,-]/', '', $id) ?? '';

        return 'sessions/sess_' . $aman;
    }
}
