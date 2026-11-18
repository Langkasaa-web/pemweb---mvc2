<?php
/**
 * Halaman penjelasan untuk modul yang belum tersedia.
 * Variabel yang diharapkan: $module = [
 *   eyebrow, heading, lead, title, description, points[]
 * ]
 */
$module = $module ?? [];
$heading = $module['heading'] ?? 'Dalam Pengembangan';
$lead = $module['lead'] ?? 'Halaman ini disiapkan untuk modul berikutnya.';
$title = $module['title'] ?? 'Modul belum tersedia';
$description = $module['description'] ?? 'Modul ini masih dalam pengembangan.';
$points = $module['points'] ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1"><?= ds_e($heading) ?></h1>
        <p class="text-body-secondary mb-0"><?= ds_e($lead) ?></p>
    </div>

    <a href="index.php?page=alat" class="btn btn-primary">Buka Data Alat</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-body p-4">
                <span class="badge text-bg-secondary mb-3">Dalam pengembangan</span>
                <h2 class="h5"><?= ds_e($title) ?></h2>
                <p class="text-body-secondary"><?= ds_e($description) ?></p>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="index.php?page=dashboard" class="btn btn-outline-secondary">Ke dashboard</a>
                    <a href="index.php?page=alat" class="btn btn-primary">Lihat inventaris</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Rencana fitur</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($points as $point) : ?>
                    <li class="list-group-item text-body-secondary small"><?= ds_e($point) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
