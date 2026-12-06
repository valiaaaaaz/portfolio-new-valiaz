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

Route::get('/storage-debug', function () {

    $paths = [
        'base_path' => base_path(),

        'expected_file' => base_path(
            'storage/app/public/images/sponsor.png'
        ),

        'storage_path' => storage_path(
            'app/public/images/sponsor.png'
        ),

        'public_html_file' => base_path(
            '../public_html/storage/images/sponsor.png'
        ),
    ];

    $results = [];

    foreach ($paths as $key => $path) {
        $results[$key] = [
            'path' => $path,
            'exists' => file_exists($path),
            'is_file' => is_file($path),
            'readable' => is_readable($path),
            'realpath' => realpath($path) ?: null,
        ];
    }

    return response()->json($results, 200, [], JSON_PRETTY_PRINT);
});
