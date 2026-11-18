<?php

require_once dirname(__DIR__) . '/models/AlatModel.php';
require_once dirname(__DIR__) . '/helpers/ui.php';

class DashboardController
{
    public function index(): void
    {
        $model = new AlatModel();

        $jumlahAlat = $model->getJumlah();
        $jumlahTersedia = $model->getJumlahTersedia();
        $jumlahDipinjam = $model->getJumlahDipinjam();

        // Lima data terakhir; urutan tampil dari yang paling baru.
        $alatTerbaru = array_slice(array_reverse($model->getAll()), 0, 5);

        $pageTitle = 'Dashboard';
        $content = dirname(__DIR__) . '/views/dashboard/dashboard.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }
}
