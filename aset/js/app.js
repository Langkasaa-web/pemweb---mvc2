/* =========================================================
   Aplikasi Peminjaman Alat — perilaku antarmuka.
   Hanya berisi tiga hal yang tidak disediakan Bootstrap:
   pencarian tabel, pengisian modal hapus, dan tombol lihat
   password. Komponen lain (navbar, alert, modal) memakai
   JavaScript bawaan Bootstrap (bootstrap.bundle.min.js).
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

    /* ---------- 2. Modal konfirmasi hapus ---------- */
    var deleteModal = document.getElementById('deleteModal');

    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;

            if (!button) {
                return;
            }

            var kodeField = document.getElementById('deleteKode');
            var itemField = document.getElementById('deleteItem');

            if (kodeField) {
                kodeField.value = button.getAttribute('data-delete-kode') || '';
            }

            if (itemField) {
                itemField.textContent = button.getAttribute('data-delete-name') || '';
            }
        });
    }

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
}());
