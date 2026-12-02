<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\Session;
use App\Http\Controllers\Auth\Token;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json(['status' => 'bien']);
});

Route::post('/register', Session\RegisterController::class);
Route::post('/login', Session\LoginController::class);
Route::middleware('auth:sanctum')->post('/logout', Session\LogoutController::class);

Route::prefix('token/auth')->group(function () {
    Route::post('/register', Token\RegisterController::class);
    Route::post('/login', Token\LoginController::class);
    Route::middleware('auth:sanctum')->post('/logout', Token\LogoutController::class);
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return new UserResource($request->user());
});

Route::middleware('auth:sanctum')->apiResource('accounts', AccountController::class);

Route::middleware('auth:sanctum')->apiResource('categories', CategoryController::class);

Route::middleware('auth:sanctum')->apiResource('incomes', IncomeController::class);

Route::middleware('auth:sanctum')->apiResource('expenses', ExpenseController::class);
