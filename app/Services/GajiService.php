<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\Presensi;

class GajiService
{
    /** potongan tidak hadir, per hari */
    public const POTONGAN_ALPA_PER_HARI = 100000;

    /** potongan keterlambatan, per menit */
    public const POTONGAN_TERLAMBAT_PER_MENIT = 2000;

    /** nilai lembur, per menit */
    public const LEMBUR_PER_MENIT = 1000;

    /**
     * Soal 2 + 3 + 4: rekap gaji bersih satu pegawai untuk bulan & tahun tertentu.
     *
     * Gaji Bersih = gaji_pokok - total_potongan + total_lembur
     */
    public function rekap(int $idPegawai, int $bulan, int $tahun): array
    {
        $pegawai = Pegawai::with('jabatan')->findOrFail($idPegawai);

        $agg = Presensi::where('id_pegawai', $idPegawai)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->selectRaw("
                SUM(CASE WHEN status_hadir = 'alpa' THEN 1 ELSE 0 END) as jumlah_alpa,
                COALESCE(SUM(terlambat_menit), 0) as total_menit_terlambat,
                COALESCE(SUM(lembur_menit), 0) as total_menit_lembur
            ")
            ->first();

        $jumlahAlpa = (int) ($agg->jumlah_alpa ?? 0);
        $menitTerlambat = (int) ($agg->total_menit_terlambat ?? 0);
        $menitLembur = (int) ($agg->total_menit_lembur ?? 0);

        $potonganAlpa = $jumlahAlpa * self::POTONGAN_ALPA_PER_HARI;
        $potonganTerlambat = $menitTerlambat * self::POTONGAN_TERLAMBAT_PER_MENIT;
        $totalPotongan = $potonganAlpa + $potonganTerlambat;

        $totalLembur = $menitLembur * self::LEMBUR_PER_MENIT;

        $gajiPokok = (float) $pegawai->jabatan->gaji_pokok;
        $gajiBersih = $gajiPokok - $totalPotongan + $totalLembur;

        return [
            'id_pegawai' => $pegawai->id_pegawai,
            'pegawai' => $pegawai->nama,
            'jabatan' => $pegawai->jabatan->nama_jabatan,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'gaji_pokok' => $gajiPokok,
            'jumlah_alpa' => $jumlahAlpa,
            'total_menit_terlambat' => $menitTerlambat,
            'potongan_alpa' => $potonganAlpa,
            'potongan_terlambat' => $potonganTerlambat,
            'total_potongan' => $totalPotongan,
            'total_menit_lembur' => $menitLembur,
            'total_lembur' => $totalLembur,
            'gaji_bersih' => $gajiBersih,
        ];
    }

    /**
     * Rekap gaji seluruh pegawai untuk bulan & tahun tertentu.
     * Dipakai untuk dashboard admin (Soal 7) dan laporan (Soal 8).
     */
    public function rekapSemuaPegawai(int $bulan, int $tahun): array
    {
        return Pegawai::orderByGelar()
            ->get()
            ->map(fn(Pegawai $pegawai) => $this->rekap($pegawai->id_pegawai, $bulan, $tahun))
            ->values()
            ->toArray();
    }
}
