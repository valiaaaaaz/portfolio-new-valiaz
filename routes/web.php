<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/storage/{path}', function ($path) {
    $base = realpath(storage_path('app/public'));

    if (!$base) {
        abort(404);
    }

    $file = realpath($base . DIRECTORY_SEPARATOR . $path);

    if (
        !$file ||
        !str_starts_with($file, $base . DIRECTORY_SEPARATOR) ||
        !is_file($file)
    ) {
        abort(404);
    }

    return response()->file($file);
})->where('path', '.*');
