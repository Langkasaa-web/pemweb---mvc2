<?php

require_once dirname(__DIR__) . '/models/UserModel.php';
require_once dirname(__DIR__) . '/models/AlatModel.php';
require_once dirname(__DIR__) . '/models/PinjamModel.php';
require_once dirname(__DIR__) . '/helpers/ui.php';

class LoginController
{
    /** Menampilkan halaman login. */
    public function index(): void
    {
        if (!empty($_SESSION['login'])) {
            header('Location: index.php?page=dashboard');
            exit;
        }

        $this->render();
    }

    /** Memproses login. */
    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        $username = ds_str($_POST, 'username');
        $password = ds_str($_POST, 'password', false);

        $model = new UserModel();
        $user = $model->login($username, $password);

        if ($user === null) {
            $this->render('Username atau password salah. Coba lagi.', $username);
            return;
        }

        session_regenerate_id(true);

        $_SESSION['login'] = true;
        $_SESSION['user'] = ['username' => $user['username']];
        $_SESSION['Username'] = $user['username'];

        header('Location: index.php?page=dashboard');
        exit;
    }

    /** Logout dan bersihkan session. */
    public function logout(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        header('Location: index.php?page=login');
        exit;
    }

    /** Menyiapkan data lalu memuat view login. */
    private function render(?string $pesan = null, string $username = ''): void
    {
        $model = new AlatModel();
        $pinjam = new PinjamModel();

        $dipakai = $pinjam->jumlahDipinjamPerAlat();
        $jumlahAlat = 0;
        $jumlahTersedia = 0;
        $jumlahDipinjam = 0;

        foreach ($model->getAll() as $item) {
            $total = (int) ($item['jumlah'] ?? 0);
            $keluar = (int) ($dipakai[$item['kode_alat'] ?? ''] ?? 0);

            $jumlahAlat += $total;
            $jumlahDipinjam += $keluar;
            $jumlahTersedia += max(0, $total - $keluar);
        }

        require_once dirname(__DIR__) . '/views/login/login.php';
    }
}
