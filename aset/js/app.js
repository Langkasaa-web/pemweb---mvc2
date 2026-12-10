/* =========================================================
   Aplikasi Peminjaman Alat — perilaku antarmuka.
   Hanya berisi hal-hal yang tidak disediakan Bootstrap:
   pencarian tabel, pengisian modal konfirmasi, tombol lihat
   password, dan tombol cetak. Komponen lain memakai JavaScript
   bawaan Bootstrap (bootstrap.bundle.min.js).
   ========================================================= */
(function () {
    'use strict';

    /* ---------- 1. Pencarian tabel ---------- */
    var searchInput = document.querySelector('[data-table-search]');

    if (searchInput) {
        var table = document.getElementById(searchInput.getAttribute('data-table-search'));
        var rows = table ? Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-row]')) : [];
        var counter = document.getElementById('resultCount');
        var noResults = document.getElementById('noResults');
        var clearButton = document.getElementById('searchClear');
        var timer = null;

        var applyFilter = function () {
            var query = searchInput.value.trim().toLowerCase();
            var shown = 0;

            rows.forEach(function (row) {
                var match = query === '' || row.textContent.toLowerCase().indexOf(query) !== -1;
                row.hidden = !match;

                if (match) {
                    shown++;
                }
            });

            if (counter) {
                counter.textContent = String(shown);
            }

            if (noResults) {
                noResults.hidden = shown !== 0;
            }
        };

        searchInput.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(applyFilter, 120);
        });

        if (clearButton) {
            clearButton.addEventListener('click', function () {
                searchInput.value = '';
                applyFilter();
                searchInput.focus();
            });
        }

        applyFilter();
    }

    /* ---------- 2. Modal konfirmasi ----------
       Pemilik modal diisi dari atribut data-* pada tombol pemicu.
       Daftar ini dipakai untuk hapus alat dan pengembalian alat. */
    var konfirmasi = [
        {
            modal: 'deleteModal',
            fields: [
                { id: 'deleteKode', attr: 'data-delete-kode' },
                { id: 'deleteItem', attr: 'data-delete-name' }
            ]
        },
        {
            modal: 'kembaliModal',
            fields: [
                { id: 'kembaliId', attr: 'data-kembali-id' },
                { id: 'kembaliItem', attr: 'data-kembali-name' },
                { id: 'kembaliPeminjam', attr: 'data-kembali-peminjam' }
            ]
        }
    ];

    konfirmasi.forEach(function (pengaturan) {
        var modal = document.getElementById(pengaturan.modal);

        if (!modal) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var tombol = event.relatedTarget;

            if (!tombol) {
                return;
            }

            pengaturan.fields.forEach(function (field) {
                var target = document.getElementById(field.id);

                if (!target) {
                    return;
                }

                var nilai = tombol.getAttribute(field.attr) || '';

                if (target.tagName === 'INPUT') {
                    target.value = nilai;
                } else {
                    target.textContent = nilai;
                }
            });
        });
    });

    /* ---------- 3. Tampilkan / sembunyikan password ---------- */
    var togglePassword = document.getElementById('togglePassword');
    var passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            var show = passwordInput.type === 'password';

            passwordInput.type = show ? 'text' : 'password';
            togglePassword.textContent = show ? 'Sembunyikan' : 'Lihat';
            togglePassword.setAttribute('aria-pressed', show ? 'true' : 'false');
            togglePassword.setAttribute(
                'aria-label',
                show ? 'Sembunyikan password' : 'Tampilkan password'
            );
        });
    }

    /* ---------- 4. Cetak laporan ---------- */
    var btnCetak = document.getElementById('btnCetak');

    if (btnCetak) {
        btnCetak.addEventListener('click', function () {
            window.print();
        });
    }

    /* ---------- 5. Batas jumlah pinjam sesuai sisa stok ---------- */
    var stokSelect = document.getElementById('kode_alat');
    var stokInput = document.getElementById('jumlah_pinjam');
    var stokInfo = document.getElementById('sisaInfo');

    if (stokSelect && stokInput) {
        var syncStok = function () {
            var opsi = stokSelect.options[stokSelect.selectedIndex];
            var sisa = opsi ? parseInt(opsi.getAttribute('data-sisa'), 10) : 0;

            if (!isFinite(sisa) || sisa < 0) {
                sisa = 0;
            }

            stokInput.max = String(sisa > 0 ? sisa : 1);

            if (stokInfo) {
                stokInfo.textContent = sisa > 0
                    ? 'Sisa stok alat terpilih: ' + sisa + ' unit.'
                    : 'Pilih alat untuk melihat sisa stok.';
            }

            if (sisa > 0 && parseInt(stokInput.value, 10) > sisa) {
                stokInput.value = String(sisa);
            }
        };

        stokSelect.addEventListener('change', syncStok);
        syncStok();
    }
}());
