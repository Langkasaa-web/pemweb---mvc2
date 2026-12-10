<?php
$daftarAlat = $data ?? [];
$jumlahAlat = count($daftarAlat);
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Data Alat</h1>
        <p class="text-body-secondary mb-0">Seluruh alat yang terdaftar beserta status ketersediaannya.</p>
    </div>

    <a href="index.php?page=alat&method=create" class="btn btn-primary">Tambah alat</a>
</div>

<?php if ($jumlahAlat === 0) : ?>

    <div class="card">
        <div class="card-body text-center py-5">
            <h2 class="h5 mb-2">Inventaris masih kosong</h2>
            <p class="text-body-secondary mb-3">
                Belum ada alat yang terdaftar. Tambahkan alat pertama untuk mulai mencatat peminjaman.
            </p>
            <a href="index.php?page=alat&method=create" class="btn btn-primary">Tambah alat pertama</a>
        </div>
    </div>

<?php else : ?>

    <div class="row g-2 align-items-center mb-3">
        <div class="col-md-6">
            <div class="input-group">
                <label class="input-group-text bg-white" for="alatSearch">Cari</label>
                <input type="search"
                       class="form-control"
                       id="alatSearch"
                       placeholder="Kode atau nama alat"
                       autocomplete="off"
                       data-table-search="alatTable">
                <button type="button" class="btn btn-outline-secondary" id="searchClear">Bersihkan</button>
            </div>
        </div>

        <div class="col-md-6 text-md-end">
            <span class="text-body-secondary small" aria-live="polite">
                Menampilkan <strong id="resultCount"><?= $jumlahAlat ?></strong> dari <?= $jumlahAlat ?> alat
            </span>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="alatTable">
                <caption class="visually-hidden">Daftar alat beserta status dan aksi</caption>

                <thead class="table-light">
                    <tr>
                        <th scope="col" style="width: 60px">No</th>
                        <th scope="col">Kode</th>
                        <th scope="col">Nama alat</th>
                        <th scope="col" class="text-end">Jumlah</th>
                        <th scope="col" class="text-end">Dipinjam</th>
                        <th scope="col" class="text-end">Tersedia</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $no = 1; ?>
                    <?php foreach ($daftarAlat as $alat) : ?>
                        <?php
                        $jumlahUnit = (int) ($alat['jumlah'] ?? 0);
                        $dipinjamUnit = (int) ($alat['dipinjam'] ?? 0);
                        $sisaUnit = (int) ($alat['sisa'] ?? max(0, $jumlahUnit - $dipinjamUnit));
                        ?>
                        <tr data-row>
                            <td class="text-body-secondary"><?= $no++ ?></td>
                            <td><span class="font-monospace"><?= ds_e($alat['kode_alat'] ?? '') ?></span></td>
                            <td><?= ds_e($alat['nama_alat'] ?? '') ?></td>
                            <td class="text-end"><?= $jumlahUnit ?></td>
                            <td class="text-end"><?= $dipinjamUnit ?></td>
                            <td class="text-end">
                                <span class="badge text-bg-<?= $sisaUnit > 0 ? 'success' : 'warning' ?>">
                                    <?= $sisaUnit ?>
                                </span>
                            </td>
                            <td class="text-end table-actions">
                                <a href="index.php?page=alat&method=edit&kode_alat=<?= urlencode($alat['kode_alat'] ?? '') ?>"
                                   class="btn btn-sm btn-outline-secondary">
                                    Edit
                                </a>

                                <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-delete-kode="<?= ds_e($alat['kode_alat'] ?? '') ?>"
                                        data-delete-name="<?= ds_e(($alat['nama_alat'] ?? '') . ' (' . ($alat['kode_alat'] ?? '') . ')') ?>">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr id="noResults" hidden>
                        <td colspan="7" class="text-center text-body-secondary py-4">
                            Tidak ada alat yang cocok dengan pencarian.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal konfirmasi hapus (Bootstrap) -->
    <div class="modal fade" id="deleteModal" tabindex="-1"
         aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="index.php?page=alat&method=delete" id="deleteForm">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="deleteModalLabel">Hapus alat</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-1">Yakin ingin menghapus alat berikut?</p>
                        <p class="fw-semibold mb-2" id="deleteItem"></p>
                        <p class="text-body-secondary small mb-0">Tindakan ini tidak bisa dibatalkan.</p>
                        <input type="hidden" name="kode_alat" id="deleteKode">
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php endif; ?>
