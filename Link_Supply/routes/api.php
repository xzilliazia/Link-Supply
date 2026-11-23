<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/api/auth/login', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
