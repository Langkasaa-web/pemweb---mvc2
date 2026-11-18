<?php

require_once dirname(__DIR__) . '/helpers/ui.php';

class LaporanController
{
    public function index(): void
    {
        $pageTitle = 'Laporan';
        $content = dirname(__DIR__) . '/views/laporan/laporan.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }
}
