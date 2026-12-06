<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Storage;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/storage/{path}', function ($path) {

    $file = base_path('storage/app/public/' . $path);

    abort_unless(is_file($file), 404);

    return response()->file($file);

})->where('path', '.*');
