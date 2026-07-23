<?php

declare(strict_types=1);

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;

Route::post('login', [SessionController::class, 'store'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [SessionController::class, 'destroy']);

    Route::get('user', UserController::class);

    Route::prefix('students')->group(function (): void {
        Route::get('/', [StudentController::class, 'index']);
        Route::post('/', [StudentController::class, 'store']);
        Route::get('/{student}', [StudentController::class, 'show'])->can('view', 'student');
        Route::patch('/{student}', [StudentController::class, 'update'])->can('update', 'student');
        Route::delete('/{student}', [StudentController::class, 'destroy'])->can('delete', 'student');

        Route::get('/{student}/lessons', [StudentController::class, 'lessons'])->can('view', 'student');
        Route::post('/{student}/lessons', [LessonController::class, 'store'])->can('update', 'student');
    });

    Route::get('dashboard', DashboardController::class);

    Route::get('grades', GradeController::class);

    Route::prefix('lessons')->group(function (): void {
        Route::get('/', [LessonController::class, 'index']);
        Route::patch('/{lesson}', [LessonController::class, 'update'])->can('update', 'lesson');
        Route::patch('/{lesson}/reschedule', [LessonController::class, 'reschedule'])->can('update', 'lesson');
        Route::post('/{lesson}/renew', [LessonController::class, 'renew'])->can('update', 'lesson');
        Route::post('/{lesson}/assignments', [AssignmentController::class, 'store'])->can('update', 'lesson');
    });
});
