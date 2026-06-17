<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class ActiveUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */

    public function handle(Request $request, Closure $next): Response
    {
        // Check User Status
        if (Auth::user()->active_status != 1) {
            $message = 'Maaf, akun Anda telah di-suspend. Silahkan hubungi Administrator !';
            // Auth::logout();
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }
        // // Check User Organization
        // elseif (Auth::user()->organization_id) {
        //     // Check Organization Status
        //     if (!Auth::user()->organization or (Auth::user()->organization && Auth::user()->organization->deleted_at)) {
        //         $message = 'Maaf, Organisasi Anda tidak ditemukan / telah di-suspend. Silahkan hubungi Administrator !';
        //         // Auth::logout();
        //         return response()->json([
        //             'success' => false,
        //             'message' => $message,
        //         ], 403);
        //     }
        // }

        return $next($request);
    }
}
