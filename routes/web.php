<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Storage;

use App\Http\Controllers\Werewolf\AdminController;
use App\Http\Controllers\Werewolf\AuthController;
use App\Http\Controllers\Werewolf\GameController;
use App\Http\Controllers\Werewolf\PlayerController;
use App\Http\Middleware\WerewolfAdmin;

use App\Http\Controllers\Werewolf\DeveloperTestingController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/images/{path}', function ($path) {

    $file = storage_path('app/public/images' . $path);

    if (!file_exists($file)) {
        abort(404);
    }

    return response()->file($file);

})->where('path', '.*');

Route::prefix('werewolf')->name('werewolf.')->group(function () {
    // Pemain
    Route::get('/', [PlayerController::class, 'home'])->name('home');
    Route::post('/enter', [PlayerController::class, 'enter'])->name('enter');
    Route::get('/join/{code}', [PlayerController::class, 'join'])->name('join');
    Route::post('/join/{code}', [PlayerController::class, 'doJoin'])->name('join.store');
    Route::get('/player', [PlayerController::class, 'show'])->name('player');
    Route::get('/player/state', [PlayerController::class, 'state'])->name('player.state');
    Route::post('/player/vote', [PlayerController::class, 'vote'])->name('player.vote');
    Route::get('/room/{code}', [PlayerController::class, 'show'])->name('room');

    // Auth admin
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Admin
    Route::middleware(WerewolfAdmin::class)->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/dashboard/rooms', [AdminController::class, 'create'])->name('rooms.store');

        Route::get('/room/{code}/admin', [AdminController::class, 'lobby'])->name('lobby');
        Route::get('/room/{code}/admin/players', [AdminController::class, 'players'])->name('players');
        Route::get('/room/{code}/roles', [AdminController::class, 'roles'])->name('roles');
        Route::post('/room/{code}/roles', [AdminController::class, 'saveRoles'])->name('roles.save');
        Route::post('/room/{code}/roles/reset', [AdminController::class, 'resetRoles'])
            ->name('roles.reset');
        Route::post('/room/{code}/start', [AdminController::class, 'start'])->name('start');

        Route::get('/room/{code}/game', [GameController::class, 'show'])->name('game');
        Route::get('/room/{code}/game/live', [GameController::class, 'live'])->name('live');
        Route::post('/room/{code}/game/phase', [GameController::class, 'phase'])->name('phase');
        Route::post('/room/{code}/game/timer', [GameController::class, 'timer'])->name('timer');
        Route::post('/room/{code}/game/night', [GameController::class, 'night'])->name('night');
        Route::post('/room/{code}/game/seer', [GameController::class, 'seer'])->name('seer');
        Route::post('/room/{code}/game/vote/close', [GameController::class, 'closeVoting'])->name('vote.close');
        Route::post('/room/{code}/game/vote/confirm', [GameController::class, 'confirmElimination'])->name('vote.confirm');
        Route::post('/room/{code}/game/end', [GameController::class, 'end'])->name('end');
        Route::post('/room/{code}/game/reveal', [GameController::class, 'reveal'])->name('reveal');

        Route::get('/testing', [DeveloperTestingController::class, 'index'])->name('testing');
        Route::post('/testing/rooms', [DeveloperTestingController::class, 'create'])->name('testing.create');
        Route::post('/testing/room/{code}/player/{player}', [DeveloperTestingController::class, 'switchPlayer'])->name('testing.switch');
        Route::post('/testing/stop', [DeveloperTestingController::class, 'stopImpersonating'])->name('testing.stop');
        Route::delete('/testing/room/{code}', [DeveloperTestingController::class, 'destroy'])->name('testing.destroy');

        Route::get('/room/{code}/game-master', [
            \App\Http\Controllers\Werewolf\GameMasterController::class,
            'show'
        ])->name('game-master');

        Route::post('/room/{code}/game-master/roles-confirm', [
            \App\Http\Controllers\Werewolf\GameMasterController::class,
            'confirmRoles'
        ])->name('game-master.roles-confirm');

        Route::post('/room/{code}/game-master/intro-complete', [
            \App\Http\Controllers\Werewolf\GameMasterController::class,
            'finishIntro'
        ])->name('game-master.intro-complete');

        Route::post('/room/{code}/game-master/advance', [
            \App\Http\Controllers\Werewolf\GameMasterController::class,
            'advance'
        ])->name('game-master.advance');

        Route::post('/room/{code}/game-master/night-action', [
            \App\Http\Controllers\Werewolf\GameMasterController::class,
            'saveNightAction'
        ])->name('game-master.night-action');

        Route::post('/room/{code}/game-master/night-resolve', [
            \App\Http\Controllers\Werewolf\GameMasterController::class,
            'resolveNight'
        ])->name('game-master.night-resolve');


    });
});
