<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Storage;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/storage/{path}', function ($path) {

    abort_unless(Storage::disk('public')->exists($path), 404);

    $file = Storage::disk('public')->path($path);

    return response()->file($file);

})->where('path', '.*');
