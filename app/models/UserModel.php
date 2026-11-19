<?php

/**
 * Model akun pengguna.
 * Password lama masih berupa teks biasa; kode tetap mendukung
 * password_hash() agar migrasi ke hash tidak merusak login.
 */
class UserModel
{
    /**
     * Memeriksa kredensial.
     * Mengembalikan data pengguna (array) bila cocok, null bila tidak.
     */
    public function login(string $username, string $password): ?array
    {
        $isi = ds_storage_read('user.json');
        $data = json_decode($isi, true);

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
