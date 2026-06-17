<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Traits\UserTrait;

class CheckLevel
{

    use UserTrait;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$levels): Response
    {
        $userLevel = Auth::user()->level;

        if (in_array($userLevel, $levels)) {
            return $next($request);
        }

        $txtLevel = '';
        foreach ($levels as $key => $level) {
            $txtLevel .= $this->get_level($level);
            if ($key != array_key_last($levels)) {
                $txtLevel .= ' / ';
            }
        }
        $message = 'Maaf, Anda tidak mempunyai akses User yang diperbolehkan (' . $txtLevel . ') !';
        return response()->json([
            'success' => false,
            'message' => $message,
            'is_direct' => true,
        ], 401);

        return $next($request);
    }
}
