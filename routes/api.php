<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\CamionController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FactureController;
use App\Http\Controllers\Api\MarchandiseController;
use App\Http\Controllers\Api\PaiementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Swagger documentation routes
Route::group(['middleware' => ['security.headers']], function () {
    Route::get('docs', function () {
        return response()->file(storage_path('api-docs/api-docs.json'));
    });

    Route::get('documentation', function () {
        return view('vendor.l5-swagger.index');
    });
});

// Authentication routes avec sécurité renforcée
Route::prefix('auth')->middleware(['security.headers', 'rate.limit.advanced'])->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('refresh', [AuthController::class, 'refreshToken']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('user', [AuthController::class, 'user'])->middleware('auth:sanctum');
    Route::get('sessions', [AuthController::class, 'sessions'])->middleware('auth:sanctum');
    Route::delete('tokens/{tokenId}', [AuthController::class, 'revokeToken'])->middleware('auth:sanctum');
});

Route::middleware('auth:sanctum')->group(function () {

    Route::get('dashboard', [DashboardController::class, 'index']);

    Route::apiResource('categories', CategorieController::class);
    Route::apiResource('camions', CamionController::class);

    Route::apiResource('clients', ClientController::class);
    Route::get('clients-statistics', [ClientController::class, 'statistics']);

    Route::apiResource('marchandises', MarchandiseController::class);

    Route::apiResource('factures', FactureController::class);
    Route::post('factures/{facture}/paiements', [PaiementController::class, 'store']);

    Route::apiResource('paiements', PaiementController::class)->except(['store']);
});

