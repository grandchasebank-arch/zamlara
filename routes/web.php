<?php

use App\Mail\TestEmail;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/preview-mail', function () {
    abort_unless(app()->environment('local'), 404);

    return new TestEmail;
})->name('preview-mail');

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
