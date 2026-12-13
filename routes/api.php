<?php

use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('tasks', TaskController::class)
        ->only(['index', 'show'])
        ->names([
            'index' => 'api.tasks.index',
            'show' => 'api.tasks.show',
        ]);

    Route::apiResource('tasks', TaskController::class)
        ->except(['index', 'show'])
        ->middleware('can:manage-all-tasks')
        ->names([
            'store' => 'api.tasks.store',
            'update' => 'api.tasks.update',
            'destroy' => 'api.tasks.destroy',
        ]);
});
