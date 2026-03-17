<?php

use App\Http\Controllers\Api\SubtaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    // Nested under parent task
    Route::prefix('tasks/{task}')->group(function () {
        Route::get('subtasks', [SubtaskController::class, 'index']);
        Route::post('subtasks', [SubtaskController::class, 'store']);
    });

    // Direct access by subtask ID
    Route::prefix('subtasks')->group(function () {
        Route::put('{subtask}', [SubtaskController::class, 'update']);
        Route::delete('{subtask}', [SubtaskController::class, 'destroy']);
    });
});
