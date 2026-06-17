<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Models\Jabatan;
use App\Http\Requests\JabatanRequest;

class JabatanController extends Controller
{
    public $module = 'jabatan';

    public function __construct() {}

    public function index(Request $request)
    {
        try {
            $query = Jabatan::all(['id_jabatan', 'nama_jabatan', 'gaji_pokok']);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get data ' . $this->module . ' !',
                'data' => $query
            ], 200);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function store(JabatanRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = [
                'nama_jabatan' => $request->nama_jabatan,
                'gaji_pokok' => $request->gaji_pokok,
            ];
            $jabatan = Jabatan::create($data);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil menambah data ' . $this->module . ' !',
                'data' => $jabatan->only(['id_jabatan', 'nama_jabatan', 'gaji_pokok']),
            ], 200);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal menambah data ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function show(Request $request, string $id)
    {
        try {
            $jabatan = Jabatan::findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Berhasil get detail ' . $this->module . ' !',
                'data' => $jabatan
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => 'Gagal get detail ' . $this->module . ', ' . addslashes($ex->getMessage())], 500);
        }
    }

    public function update(JabatanRequest $request, string $id)
    {
        DB::beginTransaction();
        try {
            $jabatan = Jabatan::findOrFail($id);

            $data = [
                'nama_jabatan' => $request->nama_jabatan,
                'gaji_pokok' => $request->gaji_pokok,
            ];
            $jabatan->update($data);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengubah data ' . $this->module . ' !',
                'data' => $jabatan->only(['id_jabatan', 'nama_jabatan', 'gaji_pokok']),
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
            $jabatan = Jabatan::findOrFail($id);
            $jabatan->delete();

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
