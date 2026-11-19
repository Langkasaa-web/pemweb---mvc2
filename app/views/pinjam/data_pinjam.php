<?php
$daftar = $data ?? [];
$aktif = (int) ($jumlahAktif ?? 0);
$terlambat = (int) ($jumlahTerlambat ?? 0);
$kembali = (int) ($jumlahKembali ?? 0);
$statusTerpilih = $filterStatus ?? '';
$hariIni = $hariIni ?? ds_hari_ini();

$tabFilter = [
    '' => 'Semua',
    'dipinjam' => 'Sedang dipinjam',
    'kembali' => 'Sudah kembali',
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Peminjaman</h1>
        <p class="text-body-secondary mb-0">Catat alat keluar dan kembali beserta tenggatnya.</p>
    </div>

    <a href="index.php?page=pinjam&method=create" class="btn btn-primary">Catat peminjaman</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Sedang dipinjam</p>
                <p class="stat-value text-warning mb-0"><?= $aktif ?></p>
            </div>
        </div>
    </div>

    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Terlambat</p>
                <p class="stat-value text-danger mb-0"><?= $terlambat ?></p>
            </div>
        </div>
    </div>

    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <p class="text-uppercase text-body-secondary small fw-semibold mb-1">Sudah kembali</p>
                <p class="stat-value text-success mb-0"><?= $kembali ?></p>
            </div>
        </div>
    </div>
</div>

<div class="row g-2 align-items-center mb-3">
    <div class="col-md-6">
        <div class="input-group">
            <label class="input-group-text bg-white" for="pinjamSearch">Cari</label>
            <input type="search"
                   class="form-control"
                   id="pinjamSearch"
                   placeholder="Id, alat, atau nama peminjam"
                   autocomplete="off"
                   data-table-search="pinjamTable">
            <button type="button" class="btn btn-outline-secondary" id="searchClear">Bersihkan</button>
        </div>
    </div>

    <div class="col-md-6 text-md-end">
        <div class="btn-group btn-group-sm" role="group" aria-label="Saring status">
            <?php foreach ($tabFilter as $nilai => $label) : ?>
                <a class="btn btn-outline-secondary <?= $statusTerpilih === $nilai ? 'active' : '' ?>"
                   href="index.php?page=pinjam<?= $nilai === '' ? '' : '&status=' . ds_e($nilai) ?>"
                   <?= $statusTerpilih === $nilai ? 'aria-current="page"' : '' ?>>
                    <?= ds_e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if (empty($daftar)) : ?>

    <div class="card">
        <div class="card-body text-center py-5">
            <h2 class="h5 mb-2">Belum ada transaksi</h2>
            <p class="text-body-secondary mb-3">
                <?= $statusTerpilih === ''
                    ? 'Catat peminjaman pertama untuk mulai melacak alat yang keluar.'
                    : 'Tidak ada transaksi dengan status ini.' ?>
            </p>
            <a href="index.php?page=pinjam&method=create" class="btn btn-primary">Catat peminjaman</a>
        </div>
    </div>

<?php else : ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="pinjamTable">
                <caption class="visually-hidden">Daftar transaksi peminjaman</caption>

                <thead class="table-light">
                    <tr>
                        <th scope="col">Id</th>
                        <th scope="col">Alat</th>
                        <th scope="col">Peminjam</th>
                        <th scope="col">Tanggal pinjam</th>
                        <th scope="col">Tenggat</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($daftar as $item) : ?>
                        <?php
                        $status = (string) ($item['status'] ?? 'dipinjam');
                        $telat = ds_terlambat($item, $hariIni);
                        ?>
                        <tr data-row>
                            <td><span class="font-monospace"><?= ds_e($item['id_pinjam'] ?? '') ?></span></td>
                            <td>
                                <?= ds_e($item['nama_alat'] ?? '') ?>
                                <span class="text-body-secondary small d-block font-monospace">
                                    <?= ds_e($item['kode_alat'] ?? '') ?>
                                </span>
                            </td>
                            <td><?= ds_e($item['nama_peminjam'] ?? '') ?></td>
                            <td><?= ds_e(ds_tanggal($item['tanggal_pinjam'] ?? null)) ?></td>
                            <td>
                                <?= ds_e(ds_tanggal($item['tanggal_tenggat'] ?? null)) ?>
                                <?php if ($telat) : ?>
                                    <span class="badge text-bg-danger d-block mt-1">
                                        Terlambat <?= ds_selisih_hari((string) $item['tanggal_tenggat'], $hariIni) ?> hari
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($status === 'kembali') : ?>
                                    <span class="badge text-bg-success">kembali</span>
                                    <span class="text-body-secondary small d-block mt-1">
                                        <?= ds_e(ds_tanggal($item['tanggal_kembali'] ?? null)) ?>
                                    </span>
                                <?php else : ?>
                                    <span class="badge text-bg-warning">dipinjam</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end table-actions">
                                <?php if ($status === 'kembali') : ?>
                                    <span class="text-body-secondary small">&mdash;</span>
                                <?php else : ?>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#kembaliModal"
                                            data-kembali-id="<?= ds_e($item['id_pinjam'] ?? '') ?>"
                                            data-kembali-name="<?= ds_e(($item['nama_alat'] ?? '') . ' (' . ($item['id_pinjam'] ?? '') . ')') ?>"
                                            data-kembali-peminjam="<?= ds_e($item['nama_peminjam'] ?? '') ?>">
                                        Kembalikan
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr id="noResults" hidden>
                        <td colspan="7" class="text-center text-body-secondary py-4">
                            Tidak ada transaksi yang cocok dengan pencarian.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal konfirmasi pengembalian (Bootstrap) -->
    <div class="modal fade" id="kembaliModal" tabindex="-1"
         aria-labelledby="kembaliModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="index.php?page=pinjam&method=kembalikan">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="kembaliModalLabel">Konfirmasi pengembalian</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-1">Tandai alat berikut sudah dikembalikan?</p>
                        <p class="fw-semibold mb-2" id="kembaliItem"></p>
                        <p class="text-body-secondary small mb-2" id="kembaliPeminjam"></p>
                        <p class="text-body-secondary small mb-0">
                            Status alat akan berubah menjadi tersedia kembali.
                        </p>
                        <input type="hidden" name="id_pinjam" id="kembaliId">
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Ya, kembalikan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php endif; ?>
