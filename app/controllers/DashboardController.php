<?php

require_once dirname(__DIR__) . '/models/AlatModel.php';
require_once dirname(__DIR__) . '/models/PinjamModel.php';
require_once dirname(__DIR__) . '/helpers/ui.php';

class DashboardController
{
    public function index(): void
    {
        $model = new AlatModel();
        $pinjam = new PinjamModel();

        $alat = $model->getAll();
        $dipakai = $pinjam->jumlahDipinjamPerAlat();

        // Ringkasan dihitung dalam satuan unit, bukan jumlah baris alat.
        $jumlahAlat = 0;
        $jumlahTersedia = 0;
        $jumlahDipinjam = 0;

        foreach ($alat as $item) {
            $total = (int) ($item['jumlah'] ?? 0);
            $keluar = (int) ($dipakai[$item['kode_alat'] ?? ''] ?? 0);

            $jumlahAlat += $total;
            $jumlahDipinjam += $keluar;
            $jumlahTersedia += max(0, $total - $keluar);
        }

        $pageTitle = 'Dashboard';
        $content = dirname(__DIR__) . '/views/dashboard/dashboard.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }
}
