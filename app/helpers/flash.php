<?php
/**
 * Flash message sekali pakai.
 * Disimpan di session, ditampilkan sekali oleh layout, lalu dihapus.
 */

if (!function_exists('ds_flash_set')) {
    function ds_flash_set(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('ds_flash_get')) {
    function ds_flash_get(): ?array
    {
        if (empty($_SESSION['flash'])) {
            return null;
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }
}
