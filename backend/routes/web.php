<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'application' => 'GapPilot',
        'service' => 'api',
        'status' => 'ok',
    ]);
});

Route::prefix('api/v1')->group(function () {
    Route::get('/auth/csrf', [AuthController::class, 'csrf'])
        ->middleware('throttle:30,1');

    Route::middleware('guest:web')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1');

        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');
    });

    Route::middleware('auth:web')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/organizations', [OrganizationController::class, 'index']);
        Route::post('/organizations', [OrganizationController::class, 'store'])
            ->middleware('throttle:10,1');

        Route::get('/organizations/{organization}', [
            OrganizationController::class,
            'show',
        ])->whereUuid('organization');

        Route::get('/organizations/{organization}/scans', [
            \App\Http\Controllers\Api\V1\ScanController::class,
            'organizationIndex',
        ])->whereUuid('organization');

        Route::get('/organizations/{organization}/projects', [
            \App\Http\Controllers\Api\V1\ProjectController::class,
            'index',
        ])->whereUuid('organization');

        Route::post('/organizations/{organization}/projects', [
            \App\Http\Controllers\Api\V1\ProjectController::class,
            'store',
        ])->whereUuid('organization');

        Route::get('/organizations/{organization}/projects/{project}', [
            \App\Http\Controllers\Api\V1\ProjectController::class,
            'show',
        ])->whereUuid('organization')->whereUuid('project');

        Route::get('/organizations/{organization}/projects/{project}/scans', [
            \App\Http\Controllers\Api\V1\ScanController::class,
            'index',
        ])->whereUuid('organization')->whereUuid('project');

        Route::post('/organizations/{organization}/projects/{project}/scans', [
            \App\Http\Controllers\Api\V1\ScanController::class,
            'store',
        ])->whereUuid('organization')->whereUuid('project');
    });
});
