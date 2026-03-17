<?php

use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SubcategoryController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    // Tasks
    Route::apiResource('tasks', TaskController::class);
    Route::get('/projects', [TaskController::class, 'allProjects']);
    Route::get('/categories/{category}/projects/{project}/tasks', [TaskController::class, 'projectTasks']);

    // Attachments
    Route::get('/tasks/{task}/attachments', [AttachmentController::class, 'index']);
    Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'store']);
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download']);
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy']);

    // Categories
    Route::get('/categories', [CategoryController::class, 'index']);

    // Subcategories — static routes MUST come before apiResource to avoid route conflicts
    Route::get('/subcategories/archived', [SubcategoryController::class, 'archived']);
    Route::patch('/subcategories/{subcategory}/archive', [SubcategoryController::class, 'archive']);
    Route::patch('/subcategories/{subcategory}/restore', [SubcategoryController::class, 'restore']);
    Route::apiResource('subcategories', SubcategoryController::class)->except(['create', 'edit']);

});
