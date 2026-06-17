<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Support\Facades\Auth;

class UserAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // if (Auth::user()->organization_id) {
        //     $message = 'Maaf, Anda tidak mempunyai akses Sysadmin !';
        //     return response()->json([
        //         'success' => false,
        //         'message' => $message,
        //     ], 401);
        // }

        return $next($request);
    }
}
