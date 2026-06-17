<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\LoginHistory;

class LastActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // $user = Auth::user();

        // Find current token session
        $accessToken = $request->user()->currentAccessToken();
        // Update login history based on token_id
        $loginHistory = LoginHistory::where('token_id', $accessToken->id)->first();
        if ($loginHistory) {
            // Update last_active
            $loginHistory->updated_at = Carbon::now();
            $loginHistory->save();
        }

        return $next($request);
    }
}
