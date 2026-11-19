<?php
$laporan = $data ?? [];
$ringkas = $ringkasan ?? ['total' => 0, 'dipinjam' => 0, 'kembali' => 0, 'terlambat' => 0];
$perAlat = $rekapAlat ?? [];
$dari = $dari ?? '';
$sampai = $sampai ?? '';
$hariIni = $hariIni ?? ds_hari_ini();

$adaFilter = $dari !== '' || $sampai !== '';
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Laporan</h1>
        <p class="text-body-secondary mb-0">
            Rekap transaksi peminjaman<?= $adaFilter ? ' untuk rentang tanggal yang dipilih' : '' ?>.
        </p>
    </div>

    <button type="button" class="btn btn-outline-secondary no-print" id="btnCetak">Cetak laporan</button>
</div>

<!-- Filter rentang tanggal -->
<form class="row g-2 align-items-end mb-4 no-print" method="get" action="index.php">
    <input type="hidden" name="page" value="laporan">

    <div class="col-sm-5 col-md-4">
        <label class="form-label small fw-semibold" for="dari">Dari tanggal</label>
        <input type="date" class="form-control form-control-sm" id="dari" name="dari"
               value="<?= ds_e($dari) ?>">
    </div>

    <div class="col-sm-5 col-md-4">
        <label class="form-label small fw-semibold" for="sampai">Sampai tanggal</label>
        <input type="date" class="form-control form-control-sm" id="sampai" name="sampai"
               value="<?= ds_e($sampai) ?>">
    </div>

    <div class="col-sm-2 col-md-4 col-lg-3">
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            <?php if ($adaFilter) : ?>
                <a href="index.php?page=laporan" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if ($adaFilter) : ?>
    <p class="small text-body-secondary mb-3">
        Rentang: <strong><?= ds_e(ds_tanggal($dari)) ?></strong>
        sampai <strong><?= ds_e(ds_tanggal($sampai)) ?></strong>.
        Filter menggunakan tanggal pinjam.
    </p>
<?php endif; ?>

<!-- Ringkasan -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Total transaksi</p>
                <p class="stat-value mb-0"><?= (int) $ringkas['total'] ?></p>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Sedang dipinjam</p>
                <p class="stat-value text-warning mb-0"><?= (int) $ringkas['dipinjam'] ?></p>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Sudah kembali</p>
                <p class="stat-value text-success mb-0"><?= (int) $ringkas['kembali'] ?></p>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Terlambat</p>
                <p class="stat-value text-danger mb-0"><?= (int) $ringkas['terlambat'] ?></p>
            </div>
        </div>
    </div>
</div>

<?php if (empty($laporan)) : ?>

    <div class="card">
        <div class="card-body text-center py-5">
            <h2 class="h5 mb-2">Belum ada transaksi</h2>
            <p class="text-body-secondary mb-3">
                <?= $adaFilter
                    ? 'Tidak ada transaksi pada rentang tanggal ini. Coba ubah filter atau reset.'
                    : 'Laporan akan terisi setelah ada peminjaman yang dicatat.' ?>
            </p>
            <a href="index.php?page=pinjam" class="btn btn-primary">Buka data peminjaman</a>
        </div>
    </div>

<?php else : ?>

    <?php if (!empty($perAlat)) : ?>
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Rekap per alat</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Nama alat</th>
                            <th scope="col" class="text-end">Total pinjam</th>
                            <th scope="col" class="text-end">Belum kembali</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perAlat as $item) : ?>
                            <tr>
                                <td><span class="font-monospace"><?= ds_e($item['kode_alat'] ?? '') ?></span></td>
                                <td><?= ds_e($item['nama_alat'] ?? '') ?></td>
                                <td class="text-end"><?= (int) ($item['total'] ?? 0) ?></td>
                                <td class="text-end"><?= (int) ($item['dipinjam'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Rincian transaksi</span>
            <span class="text-body-secondary small"><?= count($laporan) ?> transaksi</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <caption class="visually-hidden">Rincian transaksi peminjaman</caption>

                <thead class="table-light">
                    <tr>
                        <th scope="col">Id</th>
                        <th scope="col">Alat</th>
                        <th scope="col">Peminjam</th>
                        <th scope="col">Dipinjam</th>
                        <th scope="col">Tenggat</th>
                        <th scope="col">Dikembalikan</th>
                        <th scope="col" class="text-end">Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($laporan as $item) : ?>
                        <?php
                        $status = (string) ($item['status'] ?? 'dipinjam');
                        $telat = ds_terlambat($item, $hariIni);
                        ?>
                        <tr>
                            <td><span class="font-monospace"><?= ds_e($item['id_pinjam'] ?? '') ?></span></td>
                            <td>
                                <?= ds_e($item['nama_alat'] ?? '') ?>
                                <span class="text-body-secondary small d-block font-monospace">
                                    <?= ds_e($item['kode_alat'] ?? '') ?>
                                </span>
                            </td>
                            <td><?= ds_e($item['nama_peminjam'] ?? '') ?></td>
                            <td><?= ds_e(ds_tanggal($item['tanggal_pinjam'] ?? null)) ?></td>
                            <td><?= ds_e(ds_tanggal($item['tanggal_tenggat'] ?? null)) ?></td>
                            <td><?= ds_e(ds_tanggal($item['tanggal_kembali'] ?? null)) ?></td>
                            <td class="text-end">
                                <?php if ($telat) : ?>
                                    <span class="badge text-bg-danger">terlambat</span>
                                <?php elseif ($status === 'kembali') : ?>
                                    <span class="badge text-bg-success">kembali</span>
                                <?php else : ?>
                                    <span class="badge text-bg-warning">dipinjam</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<p class="text-body-secondary small mt-3 mb-0">
    Dicetak pada <?= ds_e(ds_tanggal($hariIni)) ?> &middot; Aplikasi Peminjaman Alat
</p>
