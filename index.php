<?php

/**
 * Front controller.
 * Semua halaman diakses lewat index.php?page=...&method=...
 */

require_once __DIR__ . '/app/helpers/storage.php';

// Di Vercel, session tidak boleh memakai berkas lokal (filesystem read-only).
// Session disimpan di Vercel Blob memakai handler di bawah ini.
if (ds_storage_is_blob()) {
    require_once __DIR__ . '/app/helpers/session_blob.php';

    session_set_save_handler(new BlobSessionHandler(), true);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_start();

require_once __DIR__ . '/app/helpers/ui.php';
require_once __DIR__ . '/app/helpers/flash.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

$page = $_GET['page'] ?? 'login';
$method = $_GET['method'] ?? 'index';

$routes = [
    'login' => 'LoginController',
    'dashboard' => 'DashboardController',
    'alat' => 'AlatController',
    'pinjam' => 'PinjamController',
    'laporan' => 'LaporanController',
];

$publicPages = ['login'];

if (!is_string($page) || !isset($routes[$page])) {
    render404('Halaman tidak ditemukan');
}

if (empty($_SESSION['login']) && !in_array($page, $publicPages, true)) {
    header('Location: index.php?page=login');
    exit;
}

if (!is_string($method) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $method)) {
    render404('Method tidak ditemukan');
}

$controllerFile = __DIR__ . '/app/controllers/' . $routes[$page] . '.php';

if (!is_file($controllerFile)) {
    render404('Controller tidak ditemukan');
}

require_once $controllerFile;

$controllerClass = $routes[$page];
$controller = new $controllerClass();

// Method internal tidak boleh dipanggil langsung dari URL.
$dilarang = ['__construct', '__destruct', 'render', 'redirect', 'ispost'];

if (!method_exists($controller, $method) || in_array(strtolower($method), $dilarang, true)) {
    render404('Method tidak ditemukan');
}

$controller->$method();

/**
 * Halaman 404 sederhana memakai komponen Bootstrap.
 */
function render404(string $pesan): void
{
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>404 — Peminjaman Alat</title>
        <link rel="stylesheet" type="text/css" href="aset/vendor/bootstrap/css/bootstrap.min.css">
        <link rel="stylesheet" type="text/css" href="aset/css/style.css">
    </head>

    <body>
        <main class="container">
            <div class="row justify-content-center align-items-center min-vh-100">
                <div class="col-md-6 text-center">
                    <span class="brand-mark brand-mark--lg mb-3" aria-hidden="true">PA</span>
                    <p class="display-4 fw-bold mb-2">404</p>
                    <h1 class="h4"><?= ds_e($pesan) ?></h1>
                    <p class="text-body-secondary">Periksa kembali alamat halaman, atau kembali ke dashboard.</p>
                    <a href="index.php?page=dashboard" class="btn btn-primary">Kembali ke dashboard</a>
                </div>
            </div>
        </main>
    </body>

    </html>
    <?php
    exit;
}
