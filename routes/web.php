<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'title'   => 'API ' . config('app.name'),
        'version' => '1.0'
    ]);
});
