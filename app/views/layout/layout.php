<?php
require_once __DIR__ . '/../../helpers/ui.php';
require_once __DIR__ . '/../../helpers/flash.php';

$currentPage = $_GET['page'] ?? '';
$currentUser = $_SESSION['user']['username'] ?? 'Administrator';
$flash = ds_flash_get();

$navItems = [
    'dashboard' => 'Dashboard',
    'alat' => 'Data Alat',
    'pinjam' => 'Peminjaman',
    'laporan' => 'Laporan',
];

$pageTitles = [
    'dashboard' => 'Dashboard',
    'alat' => 'Data Alat',
    'pinjam' => 'Peminjaman',
    'laporan' => 'Laporan',
];

$documentTitle = isset($pageTitle)
    ? $pageTitle . ' — Peminjaman Alat'
    : ($pageTitles[$currentPage] ?? 'Peminjaman Alat') . ' — Peminjaman Alat';

$flashType = ($flash['type'] ?? '') === 'error' ? 'danger' : ($flash['type'] ?? 'info');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title><?= ds_e($documentTitle) ?></title>

    <link rel="stylesheet" type="text/css" href="aset/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="aset/css/style.css">
</head>

<body>

<a class="visually-hidden-focusable" href="#main">Lompat ke konten</a>

<div class="app-layout">

    <!-- Sidebar: menetap di layar besar, jadi offcanvas di layar kecil -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Navigasi utama">
        <div class="offcanvas-header">
            <span class="offcanvas-title h6 mb-0">Menu</span>
            <button type="button" class="btn-close"
                    data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <div class="offcanvas-body">
            <a class="sidebar__brand" href="index.php?page=dashboard">
                <span class="brand-mark" aria-hidden="true">PA</span>
                <span class="fw-semibold">Peminjaman Alat</span>
            </a>

            <ul class="nav nav-pills flex-column gap-1 mb-3">
                <?php foreach ($navItems as $slug => $label) : ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === $slug ? 'active' : '' ?>"
                           href="index.php?page=<?= ds_e($slug) ?>"
                           <?= $currentPage === $slug ? 'aria-current="page"' : '' ?>>
                            <?= ds_e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="mt-auto pt-3 border-top">
                <p class="small text-body-secondary mb-2">
                    Masuk sebagai<br>
                    <strong class="text-body"><?= ds_e($currentUser) ?></strong>
                </p>
                <a class="btn btn-outline-secondary btn-sm w-100"
                   href="index.php?page=login&method=logout">Log out</a>
            </div>
        </div>
    </aside>

    <!-- Area konten -->
    <div class="app-content">

        <!-- Bilah atas hanya tampil di layar kecil -->
        <nav class="navbar bg-white border-bottom d-lg-none sticky-top">
            <div class="container-fluid">
                <button class="navbar-toggler" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar"
                        aria-controls="sidebar" aria-label="Buka menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <span class="navbar-brand mb-0">Peminjaman Alat</span>
            </div>
        </nav>

        <main class="container-fluid p-4" id="main">

            <?php if ($flash) : ?>
                <div class="alert alert-<?= ds_e($flashType) ?> alert-dismissible fade show" role="alert">
                    <?= ds_e($flash['message'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?php require_once $content; ?>

        </main>
    </div>
</div>

<script src="aset/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="aset/js/app.js" defer></script>

</body>

</html>
