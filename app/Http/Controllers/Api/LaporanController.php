<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GajiService;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function __construct(
        protected GajiService $gajiService
    ) {}

    /**
     * GET /laporan/gaji?bulan=MM&tahun=YYYY
     */
    public function gajiBulanan(Request $request)
    {
        try {

            $bulan = (int) $request->query('bulan', now()->month);
            $tahun = (int) $request->query('tahun', now()->year);

            $rekapPegawai = $this->gajiService
                ->rekapSemuaPegawai($bulan, $tahun);

            $jumlahPegawai = count($rekapPegawai);

            $totalPotongan = collect($rekapPegawai)
                ->sum('total_potongan');

            $totalLembur = collect($rekapPegawai)
                ->sum('total_lembur');

            return response()->json([
                'success' => true,
                'message' => "Berhasil mengambil laporan gaji bulan {$bulan} tahun {$tahun}",
                'data' => [
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'jumlah_pegawai' => $jumlahPegawai,
                    'total_potongan' => $totalPotongan,
                    'total_lembur' => $totalLembur,
                    'rekap_gaji' => $rekapPegawai,
                ]
            ]);
        } catch (\Exception $ex) {

            return response()->json([
                'success' => false,
                'message' => $ex->getMessage(),
            ], 500);
        }
    }
}
