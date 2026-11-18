<?php
$total = (int) ($jumlahAlat ?? 0);
$tersedia = (int) ($jumlahTersedia ?? 0);
$dipinjam = (int) ($jumlahDipinjam ?? 0);
$usernameValue = $username ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Masuk — Peminjaman Alat</title>

    <link rel="stylesheet" type="text/css" href="aset/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="aset/css/style.css">
</head>

<body>

<main class="container">
    <div class="row justify-content-center align-items-center min-vh-100 py-4">
        <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">

            <div class="text-center mb-4">
                <span class="brand-mark brand-mark--lg mb-3" aria-hidden="true">PA</span>
                <h1 class="h4 mb-1">Peminjaman Alat</h1>
                <p class="text-body-secondary mb-0">Silakan masuk untuk melanjutkan.</p>
            </div>

            <div class="card auth-card mx-auto shadow-sm">
                <div class="card-body p-4">

                    <?php if (!empty($pesan)) : ?>
                        <div class="alert alert-danger" role="alert">
                            <?= ds_e($pesan) ?>
                        </div>
                    <?php endif; ?>

                    <form action="index.php?page=login&method=login" method="post">

                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input type="text"
                                   class="form-control"
                                   id="username"
                                   name="username"
                                   value="<?= ds_e($usernameValue) ?>"
                                   placeholder="admin"
                                   autocomplete="username"
                                   required
                                   autofocus>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-group">
                                <input type="password"
                                       class="form-control"
                                       id="password"
                                       name="password"
                                       placeholder="Password"
                                       autocomplete="current-password"
                                       required>
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        id="togglePassword"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false">
                                    Lihat
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Masuk</button>

                    </form>
                </div>
            </div>

            <p class="text-center text-body-secondary small mt-3 mb-0">
                Total alat: <?= $total ?> &middot; Tersedia: <?= $tersedia ?> &middot; Dipinjam: <?= $dipinjam ?>
            </p>
            <p class="text-center text-body-secondary small mb-0">
                &copy; <?= date('Y') ?> Peminjaman Alat
            </p>

        </div>
    </div>
</main>

<script src="aset/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="aset/js/app.js" defer></script>

</body>

</html>
