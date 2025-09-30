<?php

use App\Http\Controllers\API\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\BookController;

Route::get('test_api', function () {
    return response()->json([
        'message' => 'API is working fine!'
    ]);
});
Route::get('user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('register', [AuthController::class, 'register']);
Route::post('login',    [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('logout', [AuthController::class, 'logout']);
Route::get('all_books', [BookController::class, 'all_books']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('add_edit_book', [BookController::class, 'add_edit_book']);
    Route::delete('delete_book', [BookController::class, 'delete_book']);
});
