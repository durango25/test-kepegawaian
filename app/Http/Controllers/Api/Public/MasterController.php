<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Traits\AppTrait;
use App\Traits\ImageTrait;

class MasterController extends Controller
{

    use AppTrait;
    use ImageTrait;

    public function __construct() {}

    // GET DATA CORE
    public function get_data_core(Request $request)
    {
        $withSite = $request->site == 1 ? true : false;
        $withLogo = $request->logo == 1 ? true : false;
        $withOperatingHours = $request->operating_hours == 1 ? true : false;
        $withLocation = $request->location == 1 ? true : false;
        $withContact = $request->contact == 1 ? true : false;
        $withSocmed = $request->socmed == 1 ? true : false;
        $withVisitor = $request->visitor == 1 ? true : false;

        try {
            return response()->json([
                'success' => true,
                'message' => 'Berhasil get data core aplikasi !',
                'data' => $this->appSetup($withSite, $withLogo, $withLocation, $withContact, $withSocmed, $withOperatingHours, $withVisitor)
            ], 200);
        } catch (ModelNotFoundException $ex) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan !'], 404);
        } catch (\Exception $ex) {
            return response()->json(['success' => false, 'message' => addslashes($ex->getMessage())], 500);
        }
    }
}
