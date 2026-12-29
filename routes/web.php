<?php

declare(strict_types=1);

use App\Http\Controllers\CourseController;
use App\Http\Controllers\LabController;
use App\Support\CourseCatalog;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', [CourseController::class, 'home'])->name('course.home');
Route::get('/labs', LabController::class)->name('labs.index');
Route::get('/lessons/{slug}', [CourseController::class, 'lesson'])->name('lessons.show');
Route::post('/lessons/{slug}/complete', [CourseController::class, 'complete'])->name('lessons.complete');

Volt::route('/volt-lab', 'pages.volt-lab')->name('volt-lab');

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'lessons' => count(app(CourseCatalog::class)->lessons()),
    ]);
})->name('health');
