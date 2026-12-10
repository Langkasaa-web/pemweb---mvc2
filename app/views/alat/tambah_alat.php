<?php
$saranKode = $saranKode ?? 'A001';
$kodeTerisi = $_POST['kode_alat'] ?? '';
$namaTerisi = $_POST['nama_alat'] ?? '';
$jumlahTerisi = $_POST['jumlah'] ?? 1;
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Tambah Alat</h1>
        <p class="text-body-secondary mb-0">Daftarkan alat baru beserta jumlah unit yang tersedia.</p>
    </div>

    <a href="index.php?page=alat" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="row">
    <div class="col-lg-8 col-xl-6">
        <div class="card">
            <div class="card-body p-4">
                <form action="index.php?page=alat&method=save" method="post">

                    <div class="mb-3">
                        <label class="form-label" for="kode_alat">Kode alat</label>
                        <input type="text"
                               class="form-control font-monospace"
                               id="kode_alat"
                               name="kode_alat"
                               value="<?= ds_e($kodeTerisi) ?>"
                               placeholder="<?= ds_e($saranKode) ?>"
                               maxlength="12"
                               required
                               autocomplete="off"
                               spellcheck="false">
                        <div class="form-text">
                            Saran kode berikutnya: <strong><?= ds_e($saranKode) ?></strong>. Kode harus unik.
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="nama_alat">Nama alat</label>
                        <input type="text"
                               class="form-control"
                               id="nama_alat"
                               name="nama_alat"
                               value="<?= ds_e($namaTerisi) ?>"
                               placeholder="Contoh: Proyektor Epson"
                               maxlength="80"
                               required
                               autocomplete="off">
                        <div class="form-text">Gunakan nama yang mudah dikenali saat pencarian.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="jumlah">Jumlah unit</label>
                        <input type="number"
                               class="form-control"
                               id="jumlah"
                               name="jumlah"
                               value="<?= ds_e($jumlahTerisi) ?>"
                               min="1"
                               step="1"
                               inputmode="numeric"
                               required>
                        <div class="form-text">Berapa unit alat ini yang bisa dipinjam.</div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" class="btn btn-primary">Simpan alat</button>
                        <a href="index.php?page=alat" class="btn btn-outline-secondary">Batal</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
