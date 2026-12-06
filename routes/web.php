<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Storage;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/images/{path}', function ($path) {

    $file = storage_path('app/public/images' . $path);

    if (!file_exists($file)) {
        abort(404);
    }

    return response()->file($file);

})->where('path', '.*');

Route::get('/sponsor-direct-test', function () {
    $file = storage_path('app/public/images/sponsor.png');

    return response()->file($file);
});
