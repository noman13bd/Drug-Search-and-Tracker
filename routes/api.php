<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/search', [App\Http\Controllers\DrugSearchController::class, 'search'])->middleware('throttle:search-api');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/drugs', [App\Http\Controllers\UserDrugController::class, 'add']);
    Route::delete('/drugs', [App\Http\Controllers\UserDrugController::class, 'delete']);
    Route::get('/drugs', [App\Http\Controllers\UserDrugController::class, 'index']);
});
