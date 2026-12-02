<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\AdminUserController;

// Public authentication.
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

// Protected APIs.
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', [AuthController::class, 'me']);

    // Project APIs.
    Route::get('/projects', [ProjectController::class, 'index']);

    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    Route::middleware('role:admin,project_manager')->group(function () {

        Route::post('/projects', [ProjectController::class, 'store']);

        Route::put('/projects/{project}', [ProjectController::class, 'update']);

        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);

        Route::post(
            '/projects/{project}/members',
            [ProjectController::class, 'assignMembers']
        );
    });

    // Task listing and viewing.
    Route::get('/tasks', [TaskController::class, 'index']);

    Route::get('/tasks/{task}', [TaskController::class, 'show']);

    Route::post(
        '/tasks/{task}/comments',
        [TaskCommentController::class, 'store']
    );

    // Task creation.
    Route::post('/tasks', [TaskController::class, 'store'])
        ->middleware('role:admin,project_manager');

    // Task updates. Policy decides whether the user can update.
    Route::put('/tasks/{task}', [TaskController::class, 'update']);

    Route::patch(
        '/tasks/{task}/status',
        [TaskController::class, 'updateStatus']
    );

    // Only Admin and Project Manager can delete tasks.
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])
        ->middleware('role:admin,project_manager');

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Admin-only user management APIs.
    Route::middleware('role:admin')->group(function () {

        Route::get('/users', [AdminUserController::class, 'index']);

        Route::post('/users', [AdminUserController::class, 'store']);

        Route::get('/users/{user}', [AdminUserController::class, 'show']);

        Route::put('/users/{user}', [AdminUserController::class, 'update']);

        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);

    });
});
