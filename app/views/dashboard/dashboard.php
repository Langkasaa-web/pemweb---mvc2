<?php
$total = (int) ($jumlahAlat ?? 0);
$tersedia = (int) ($jumlahTersedia ?? 0);
$dipinjam = (int) ($jumlahDipinjam ?? 0);

$pctTersedia = (int) round(ds_pct($tersedia, $total));
$pctDipinjam = (int) round(ds_pct($dipinjam, $total));
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard</h1>
        <p class="text-body-secondary mb-0">Ringkasan kondisi inventaris saat ini.</p>
    </div>

    <div class="d-flex gap-2">
        <a href="index.php?page=alat" class="btn btn-outline-secondary">Kelola alat</a>
        <a href="index.php?page=alat&method=create" class="btn btn-primary">Tambah alat</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Total alat</p>
                <p class="stat-value mb-2"><?= $total ?></p>
                <p class="text-body-secondary mb-0">
                    <?= $tersedia ?> tersedia &middot; <?= $dipinjam ?> sedang dipinjam
                </p>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Tersedia</p>
                <p class="stat-value text-success mb-3"><?= $tersedia ?></p>

                <div class="progress" role="progressbar"
                     aria-label="Persentase alat tersedia"
                     aria-valuenow="<?= $pctTersedia ?>" aria-valuemin="0" aria-valuemax="100"
                     style="height: 6px">
                    <div class="progress-bar bg-success" style="width: <?= $pctTersedia ?>%"></div>
                </div>
                <p class="small text-body-secondary mt-2 mb-0"><?= $pctTersedia ?>% dari total alat</p>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Dipinjam</p>
                <p class="stat-value text-warning mb-3"><?= $dipinjam ?></p>

                <div class="progress" role="progressbar"
                     aria-label="Persentase alat dipinjam"
                     aria-valuenow="<?= $pctDipinjam ?>" aria-valuemin="0" aria-valuemax="100"
                     style="height: 6px">
                    <div class="progress-bar bg-warning" style="width: <?= $pctDipinjam ?>%"></div>
                </div>
                <p class="small text-body-secondary mt-2 mb-0"><?= $pctDipinjam ?>% dari total alat</p>
            </div>
        </div>
    </div>
</div>
