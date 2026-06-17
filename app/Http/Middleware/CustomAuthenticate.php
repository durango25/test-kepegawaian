<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as BaseAuthenticate;
use Illuminate\Http\Request;

class CustomAuthenticate extends BaseAuthenticate
{

    protected function redirectTo(Request $request): ?string
    {
        // if ($request->expectsJson() or collect($request->route()->middleware())->contains('api')) {
        if ($request->expectsJson()) {
            abort(
                response()->json([
                    'success' => false,
                    'message' => 'Unauthorized !',
                ], 401)
            );
        } else {
            return abort(404);
        }
    }
}
