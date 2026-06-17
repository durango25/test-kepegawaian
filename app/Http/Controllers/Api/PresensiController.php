<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Models\Presensi;
use App\Services\GajiService;
use App\Http\Requests\PegawaiRequest;

class PresensiController extends Controller
{
    public $module = 'presensi';

    public function __construct(protected GajiService $gajiService) {}

    public function index(Request $request)
    {
        try {
            $user = $request->user();

            $query = Presensi::with(['pegawai:id_pegawai,nama,gelar,id_jabatan'])
                ->when($user->level != 1, function ($q) use ($user) {
                    $q->where('id_pegawai', $user->id_pegawai);
                })
                ->when($request->filled('id_pegawai'), function ($q) use ($request) {
                    $q->where('id_pegawai', $request->id_pegawai);
                })
                ->when($request->filled('tanggal'), function ($q) use ($request) {
                    $q->whereDate('tanggal', $request->tanggal);
                })
                ->orderBy('tanggal', 'desc')
                ->get(['id_presensi', 'id_pegawai', 'tanggal', 'status_hadir', 'jam_masuk', 'jam_keluar', 'jam_masuk_normal', 'jam_keluar_normal', 'terlambat_menit', 'lembur_menit']);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get data ' . $this->module . ' !',
                'data' => $query
            ], 200);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function store(PegawaiRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = [
                'nama' => $request->nama,
                'gelar' => $request->gelar,
                'id_jabatan' => $request->id_jabatan,
            ];
            $pegawai = Pegawai::create($data);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil menambah data ' . $this->module . ' !',
                'data' => $pegawai->only(['id_pegawai', 'nama', 'gelar', 'id_jabatan']),
            ], 200);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menambah data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function show(Request $request, string $id)
    {
        try {
            $user = $request->user();
            if ($user->level != 1 && (string) $user->id_pegawai !== $id) {
                return response()->json(['message' => 'Forbidden !'], 403);
            }

            $pegawai = Pegawai::with(['jabatan:id_jabatan,nama_jabatan'])->findOrFail($id, ['id_pegawai', 'nama', 'gelar', 'id_jabatan']);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get detail ' . $this->module . ' !',
                'data' => $pegawai
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get detail ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function update(PegawaiRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $pegawai = Pegawai::findOrFail($id);

            $data = [
                'nama' => $request->nama,
                'gelar' => $request->gelar,
                'id_jabatan' => $request->id_jabatan,
            ];
            $pegawai->update($data);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengubah data ' . $this->module . ' !',
                'data' => $pegawai->only(['id_pegawai', 'nama', 'gelar', 'id_jabatan']),
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal mengubah data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $pegawai = Pegawai::findOrFail($id);
            $pegawai->delete();

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil menghapus data ' . $this->module . ' !',
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menghapus data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    /**
     * GET /pegawai/{id}/gaji?bulan=MM&tahun=YYYY -> rekap gaji.
     */
    public function gaji(Request $request, string $id)
    {
        try {
            $user = $request->user();

            if ($user->level != 1 && (string) $user->id_pegawai !== $id) {
                return response()->json(['message' => 'Forbidden !'], 403);
            }

            $bulan = (int) $request->query('bulan', now()->month);
            $tahun = (int) $request->query('tahun', now()->year);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil data gaji ' . $this->module . ' (ID : ' . $id . ')  bulan ' . $bulan . ' tahun ' . $tahun . ' !',
                'data' => $this->gajiService->rekap((int) $id, $bulan, $tahun),
            ], 200);
        } catch (ModelNotFoundException $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal mengambil data gaji ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }
}
