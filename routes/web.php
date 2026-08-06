<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Metrics & Event Logger API',
        'status' => 'ok',
    ]);
});
