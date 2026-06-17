<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Models\Presensi;
use App\Http\Requests\PresensiRequest;

class PresensiController extends Controller
{
    public $module = 'presensi';

    public function __construct() {}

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

    public function store(PresensiRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = [
                'id_pegawai' => $request->id_pegawai,
                'tanggal' => $request->tanggal,
                'status_hadir' => $request->status_hadir,
                'jam_masuk' => $request->jam_masuk,
                'jam_keluar' => $request->jam_keluar,
                'jam_masuk_normal' => $request->jam_masuk_normal ?? '09:00:00',
                'jam_keluar_normal' => $request->jam_keluar_normal ?? '17:00:00',
                'terlambat_menit' => $request->terlambat_menit,
                'lembur_menit' => $request->lembur_menit,
            ];
            $presensi = Presensi::create($data);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil menambah data ' . $this->module . ' !',
                'data' => $presensi->only(['id_presensi', 'id_pegawai', 'tanggal', 'status_hadir', 'jam_masuk', 'jam_keluar', 'jam_masuk_normal', 'jam_keluar_normal', 'terlambat_menit', 'lembur_menit']),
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
            $presensi = Presensi::with(['pegawai:id_pegawai,nama,gelar,id_jabatan'])
                ->when($user->level != 1, function ($q) use ($user) {
                    $q->where('id_pegawai', $user->id_pegawai);
                })
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get detail ' . $this->module . ' !',
                'data' => $presensi
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get detail ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function update(PresensiRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $presensi = Presensi::findOrFail($id);

            $data = [
                'tanggal' => $request->tanggal,
                'status_hadir' => $request->status_hadir,
                'jam_masuk' => $request->jam_masuk,
                'jam_keluar' => $request->jam_keluar,
                'jam_masuk_normal' => $request->jam_masuk_normal ?? '09:00:00',
                'jam_keluar_normal' => $request->jam_keluar_normal ?? '17:00:00',
                'terlambat_menit' => $request->terlambat_menit,
                'lembur_menit' => $request->lembur_menit,
            ];
            $presensi->update($data);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengubah data ' . $this->module . ' !',
                'data' => $presensi->only(['id_presensi', 'id_pegawai', 'tanggal', 'status_hadir', 'jam_masuk', 'jam_keluar', 'jam_masuk_normal', 'jam_keluar_normal', 'terlambat_menit', 'lembur_menit']),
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
            $presensi = Presensi::findOrFail($id);
            $presensi->delete();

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
}
