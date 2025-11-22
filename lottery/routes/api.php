<?php

use App\Http\Controllers\Api\HintController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ResultControllerApi;
use App\Http\Controllers\Api\YesterdayController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::get('/live', [ResultControllerApi::class, 'showLive']);

Route::get('/calendar-view', [ResultControllerApi::class, 'calendarView']);

Route::apiResource('results', ResultControllerApi::class);

Route::get('live/yesterday', [YesterdayController::class, 'yesterday']);

Route::get('hints/yesterday', [HintController::class, 'yesterday']);
