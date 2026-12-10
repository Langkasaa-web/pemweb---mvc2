<?php

require_once dirname(__DIR__) . '/models/PinjamModel.php';
require_once dirname(__DIR__) . '/helpers/ui.php';

class LaporanController
{
    /** Menampilkan rekap peminjaman, dapat disaring per rentang tanggal. */
    public function index(): void
    {
        $pinjam = new PinjamModel();
        $hariIni = ds_hari_ini();

        $dari = ds_str($_GET, 'dari');
        $sampai = ds_str($_GET, 'sampai');

        // Tanggal yang tidak sah diabaikan agar filter tidak error.
        if (!ds_valid_tanggal($dari)) {
            $dari = '';
        }

        if (!ds_valid_tanggal($sampai)) {
            $sampai = '';
        }

        $semua = $pinjam->getAll();
        $data = $pinjam->filter($semua, $dari, $sampai);

        // Urutan tampil: transaksi terbaru di atas.
        $data = array_reverse($data);

        $ringkasan = [
            'total' => count($data),
            'dipinjam' => 0,
            'kembali' => 0,
        ];

        // Rekap per alat: transaksi, unit, dan unit yang belum kembali.
        $rekapAlat = [];

        foreach ($data as $item) {
            $status = (string) ($item['status'] ?? '');
            $qty = max(1, (int) ($item['jumlah_pinjam'] ?? 1));

            if ($status === 'kembali') {
                $ringkasan['kembali'] += $qty;
            } else {
                $ringkasan['dipinjam'] += $qty;
            }

            $kode = (string) ($item['kode_alat'] ?? '-');

            if (!isset($rekapAlat[$kode])) {
                $rekapAlat[$kode] = [
                    'kode_alat' => $kode,
                    'nama_alat' => (string) ($item['nama_alat'] ?? ''),
                    'total' => 0,
                    'unit' => 0,
                    'dipinjam' => 0,
                ];
            }

            $rekapAlat[$kode]['total']++;
            $rekapAlat[$kode]['unit'] += $qty;

            if ($status !== 'kembali') {
                $rekapAlat[$kode]['dipinjam'] += $qty;
            }
        }

        // Alat paling sering dipinjam tampil lebih dulu.
        usort($rekapAlat, function (array $a, array $b): int {
            return $b['total'] <=> $a['total'];
        });

        $pageTitle = 'Laporan';
        $content = dirname(__DIR__) . '/views/laporan/laporan.php';
        require_once dirname(__DIR__) . '/views/layout/layout.php';
    }
}
