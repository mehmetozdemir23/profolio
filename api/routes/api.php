<?php

declare(strict_types=1);
use App\Http\Controllers\StudentController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::prefix('students')->group(function (): void {
        Route::get('/', [StudentController::class, 'index']);
        Route::post('/', [StudentController::class, 'store']);
        Route::get('/{student}', [StudentController::class, 'show'])->can('view', 'student');
        Route::patch('/{student}', [StudentController::class, 'update'])->can('update', 'student');
        Route::delete('/{student}', [StudentController::class, 'destroy'])->can('delete', 'student');

        Route::get('/{student}/lessons', [StudentController::class, 'lessons'])->can('view', 'student');
    });
});
