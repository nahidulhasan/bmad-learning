<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn() => response()->json(['message' => 'pong']));

    // Auth routes (Story 1.3) and protected routes go here
});
