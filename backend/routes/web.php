<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success' => true,
        'data' => [
            'service' => 'Nile Health API',
            'status' => 'api_only',
            'api_prefix' => '/api/v1',
        ],
    ]);
});
