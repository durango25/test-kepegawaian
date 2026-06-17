<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use App\Models\Presensi;

class PresensiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Format: [id_presensi, id_pegawai, tanggal, status_hadir, jam_masuk, jam_keluar, terlambat_menit, lembur_menit]
        $data = [
            [1, 1, '2025-01-02', 'hadir', '09:05:00', '17:30:00', 5, 30],
            [2, 1, '2025-01-03', 'hadir', '09:00:00', '16:50:00', 0, 0],
            [3, 1, '2025-01-04', 'hadir', '09:20:00', '18:00:00', 20, 60],
            [4, 1, '2025-01-05', 'alpa', null, null, 0, 0],
            [5, 1, '2025-01-06', 'hadir', '08:50:00', '17:15:00', 0, 15],

            [6, 2, '2025-01-02', 'hadir', '09:00:00', '17:00:00', 0, 0],
            [7, 2, '2025-01-03', 'hadir', '09:10:00', '17:05:00', 10, 5],
            [8, 2, '2025-01-04', 'hadir', '09:00:00', '17:00:00', 0, 0],
            [9, 2, '2025-01-05', 'hadir', '09:30:00', '17:10:00', 30, 10],
            [10, 2, '2025-01-06', 'hadir', '08:55:00', '16:55:00', 0, 0],

            [11, 3, '2025-01-02', 'hadir', '09:00:00', '19:00:00', 0, 120],
            [12, 3, '2025-01-03', 'hadir', '09:40:00', '17:20:00', 40, 20],
            [13, 3, '2025-01-04', 'alpa', null, null, 0, 0],
            [14, 3, '2025-01-05', 'hadir', '08:55:00', '17:10:00', 0, 10],

            [15, 4, '2025-01-02', 'hadir', '08:45:00', '17:30:00', 0, 30],
            [16, 4, '2025-01-03', 'hadir', '08:50:00', '17:00:00', 0, 0],
            [17, 4, '2025-01-04', 'hadir', '08:40:00', '18:00:00', 0, 60],
            [18, 4, '2025-01-05', 'hadir', '08:55:00', '16:50:00', 0, 0],

            [19, 5, '2025-01-02', 'hadir', '09:30:00', '17:05:00', 30, 5],
            [20, 5, '2025-01-03', 'hadir', '10:00:00', '17:00:00', 60, 0],
            [21, 5, '2025-01-04', 'hadir', '09:50:00', '18:00:00', 50, 60],
            [22, 5, '2025-01-05', 'alpa', null, null, 0, 0],
            [23, 5, '2025-01-06', 'hadir', '09:45:00', '17:10:00', 45, 10],
        ];

        foreach ($data as $row) {
            [$id, $idPegawai, $tanggal, $status, $jamMasuk, $jamKeluar, $terlambat, $lembur] = $row;

            Presensi::updateOrCreate(
                ['id_presensi' => $id],
                [
                    'id_pegawai' => $idPegawai,
                    'tanggal' => $tanggal,
                    'status_hadir' => $status,
                    'jam_masuk' => $jamMasuk,
                    'jam_keluar' => $jamKeluar,
                    'jam_masuk_normal' => '09:00:00',
                    'jam_keluar_normal' => '17:00:00',
                    'terlambat_menit' => $terlambat,
                    'lembur_menit' => $lembur,
                ]
            );
        }
    }
}
