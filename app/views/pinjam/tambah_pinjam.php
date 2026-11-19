<?php
$tersedia = $alatTersedia ?? [];
$saranId = $saranId ?? 'P001';
$hariIni = $hariIni ?? ds_hari_ini();
$tenggatAwal = $tenggatAwal ?? $hariIni;
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Catat Peminjaman</h1>
        <p class="text-body-secondary mb-0">Pilih alat yang tersedia, lalu isi peminjam dan tenggat pengembalian.</p>
    </div>

    <a href="index.php?page=pinjam" class="btn btn-outline-secondary">Kembali</a>
</div>

<?php if (empty($tersedia)) : ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body text-center py-5">
                    <h2 class="h5 mb-2">Tidak ada alat yang tersedia</h2>
                    <p class="text-body-secondary mb-3">
                        Semua alat sedang dipinjam atau inventaris masih kosong.
                        Tambahkan alat baru, atau kembalikan alat yang sedang keluar.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="index.php?page=alat" class="btn btn-outline-secondary">Lihat data alat</a>
                        <a href="index.php?page=alat&method=create" class="btn btn-primary">Tambah alat</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php else : ?>

    <div class="row">
        <div class="col-lg-8 col-xl-6">
            <div class="card">
                <div class="card-body p-4">
                    <form action="index.php?page=pinjam&method=save" method="post">

                        <div class="mb-3">
                            <label class="form-label" for="kode_alat">Alat yang dipinjam</label>
                            <select class="form-select" id="kode_alat" name="kode_alat" required>
                                <option value="" selected disabled>Pilih alat&hellip;</option>
                                <?php foreach ($tersedia as $item) : ?>
                                    <option value="<?= ds_e($item['kode_alat'] ?? '') ?>">
                                        <?= ds_e(($item['kode_alat'] ?? '') . ' — ' . ($item['nama_alat'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">
                                Hanya alat berstatus tersedia yang dapat dipinjam.
                                <?= count($tersedia) ?> alat tersedia saat ini.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="nama_peminjam">Nama peminjam</label>
                            <input type="text"
                                   class="form-control"
                                   id="nama_peminjam"
                                   name="nama_peminjam"
                                   placeholder="Contoh: Budi Santoso"
                                   maxlength="60"
                                   required
                                   autocomplete="off">
                            <div class="form-text">Nama orang yang membawa alat.</div>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="tanggal_pinjam">Tanggal pinjam</label>
                                <input type="date"
                                       class="form-control"
                                       id="tanggal_pinjam"
                                       name="tanggal_pinjam"
                                       value="<?= ds_e($hariIni) ?>"
                                       required>
                            </div>

                            <div class="col-sm-6 mb-3">
                                <label class="form-label" for="tanggal_tenggat">Tenggat kembali</label>
                                <input type="date"
                                       class="form-control"
                                       id="tanggal_tenggat"
                                       name="tanggal_tenggat"
                                       value="<?= ds_e($tenggatAwal) ?>"
                                       required>
                            </div>
                        </div>

                        <div class="alert alert-light border small mb-4" role="note">
                            Transaksi akan dicatat sebagai
                            <span class="font-monospace fw-semibold"><?= ds_e($saranId) ?></span>,
                            dan status alat otomatis berubah menjadi <strong>dipinjam</strong>.
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="submit" class="btn btn-primary">Simpan peminjaman</button>
                            <a href="index.php?page=pinjam" class="btn btn-outline-secondary">Batal</a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>
