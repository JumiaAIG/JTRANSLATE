<?php

use App\Http\Controllers\Api\V1\ExportController;
use App\Http\Controllers\Api\V1\KeyController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\TranslationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

// Health check endpoint (public)
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// API v1 routes (requires authentication)
Route::prefix('v1')->middleware(['api.auth', 'throttle:api'])->group(function () {

    // Project routes (read scope)
    Route::middleware('api.scope:read')->group(function () {
        Route::get('/projects/{project}', [ProjectController::class, 'show']);
        Route::get('/projects/{project}/languages', [ProjectController::class, 'languages']);
        Route::get('/projects/{project}/stats', [ProjectController::class, 'stats']);

        // Keys (read)
        Route::get('/projects/{project}/keys', [KeyController::class, 'index']);
        Route::get('/projects/{project}/keys/{key}', [KeyController::class, 'show']);

        // Translations (read)
        Route::get('/projects/{project}/translations', [TranslationController::class, 'index']);
    });

    // Keys (write scope)
    Route::middleware('api.scope:write')->group(function () {
        Route::post('/projects/{project}/keys', [KeyController::class, 'store']);
        Route::put('/projects/{project}/keys/{key}', [KeyController::class, 'update']);
        Route::patch('/projects/{project}/keys/{key}', [KeyController::class, 'update']);
        Route::delete('/projects/{project}/keys/{key}', [KeyController::class, 'destroy']);

        // Translations (write)
        Route::post('/projects/{project}/translations', [TranslationController::class, 'store']);
        Route::post('/projects/{project}/translations/bulk', [TranslationController::class, 'bulkStore']);
        Route::delete('/projects/{project}/translations/{translation}', [TranslationController::class, 'destroy']);
    });

    // Export routes (export scope, with special rate limiting)
    Route::middleware(['api.scope:export', 'throttle:api-export'])->group(function () {
        Route::get('/projects/{project}/export', [ExportController::class, 'options']);
        Route::get('/projects/{project}/export/{locale}.{format}', [ExportController::class, 'exportLanguage'])
            ->where('locale', '[a-zA-Z_]+')
            ->where('format', 'json|php|xml');
        Route::get('/projects/{project}/export/all.{format}', [ExportController::class, 'exportAll'])
            ->where('format', 'json|php|xml');
    });
});
