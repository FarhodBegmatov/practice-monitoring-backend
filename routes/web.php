<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['name' => 'Practice Monitoring API', 'version' => '1.0']);
});
