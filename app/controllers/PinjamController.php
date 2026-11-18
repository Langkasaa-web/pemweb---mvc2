<?php

require_once dirname(__DIR__) . '/helpers/ui.php';

class PinjamController
{
    public function index(): void
    {
        $pageTitle = 'Peminjaman';
        $content = dirname(__DIR__) . '/views/pinjam/data_pinjam.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }
}
