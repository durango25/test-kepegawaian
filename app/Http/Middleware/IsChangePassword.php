<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Support\Facades\Auth;

class IsChangePassword
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::user()->is_change_password) {
            $message = 'Silahkan lakukan perubahan password terlebih dahulu, pada menu Profil !';
            return response()->json([
                'success' => false,
                'message' => $message,
                // 'is_direct' => true,
            ], 401);
        }

        return $next($request);
    }
}
