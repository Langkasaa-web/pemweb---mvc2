<?php

/**
 * Model akun pengguna.
 * Password lama masih berupa teks biasa; kode tetap mendukung
 * password_hash() agar migrasi ke hash tidak merusak login.
 */
class UserModel
{
    private string $file;

    public function __construct()
    {
        $this->file = dirname(__DIR__, 2) . '/data/user.json';
    }

    /**
     * Memeriksa kredensial.
     * Mengembalikan data pengguna (array) bila cocok, null bila tidak.
     */
    public function login(string $username, string $password): ?array
    {
        if (!is_file($this->file)) {
            return null;
        }

        $isi = file_get_contents($this->file);
        $data = json_decode((string) $isi, true);

        if (!is_array($data)) {
            return null;
        }

        foreach ($data as $user) {
            $userUsername = (string) ($user['username'] ?? '');
            $userPassword = (string) ($user['password'] ?? '');

            if (!hash_equals($userUsername, $username)) {
                continue;
            }

            $cocok = str_starts_with($userPassword, '$2y$') || str_starts_with($userPassword, '$argon2')
                ? password_verify($password, $userPassword)
                : hash_equals($userPassword, $password);

            if ($cocok) {
                return [
                    'username' => $userUsername,
                ];
            }
        }

        return null;
    }
}
