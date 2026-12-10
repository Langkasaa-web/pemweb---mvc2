<?php
$jumlahUnit = (int) ($alat['jumlah'] ?? 1);
$dipinjamUnit = (int) ($dipinjamUnit ?? 0);
$sisaUnit = (int) ($sisaUnit ?? max(0, $jumlahUnit - $dipinjamUnit));
$status = $sisaUnit > 0 ? 'tersedia' : 'habis';
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Data Alat</h1>
        <p class="text-body-secondary mb-0">Perbarui nama dan jumlah unit. Kode alat dikunci agar data tetap konsisten.</p>
    </div>

    <a href="index.php?page=alat" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="row">
    <div class="col-lg-8 col-xl-6">
        <div class="card">
            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-body-secondary small text-uppercase fw-semibold">Data alat</span>
                    <span class="badge text-bg-<?= $status === 'tersedia' ? 'success' : 'warning' ?>">
                        <?= ds_e($status) ?>
                    </span>
                </div>

                <form action="index.php?page=alat&method=update" method="post">

                    <div class="mb-3">
                        <label class="form-label" for="kode_alat">Kode alat</label>
                        <input type="text"
                               class="form-control font-monospace"
                               id="kode_alat"
                               name="kode_alat"
                               value="<?= ds_e($alat['kode_alat'] ?? '') ?>"
                               readonly
                               aria-describedby="kode_hint">
                        <div class="form-text" id="kode_hint">Kode tidak dapat diubah.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="nama_alat">Nama alat</label>
                        <input type="text"
                               class="form-control"
                               id="nama_alat"
                               name="nama_alat"
                               value="<?= ds_e($alat['nama_alat'] ?? '') ?>"
                               maxlength="80"
                               required
                               autocomplete="off">
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="jumlah">Jumlah unit</label>
                        <input type="number"
                               class="form-control"
                               id="jumlah"
                               name="jumlah"
                               value="<?= ds_e($jumlahUnit) ?>"
                               min="<?= max(1, $dipinjamUnit) ?>"
                               step="1"
                               inputmode="numeric"
                               required>
                        <div class="form-text">
                            Sedang dipinjam: <strong><?= $dipinjamUnit ?></strong> unit &middot;
                            tersedia: <strong><?= $sisaUnit ?></strong> unit.
                            Jumlah tidak boleh kurang dari yang sedang dipinjam.
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                        <a href="index.php?page=alat" class="btn btn-outline-secondary">Batal</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
