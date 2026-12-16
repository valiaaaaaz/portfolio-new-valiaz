<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

use App\Http\Controllers\Werewolf\AdminController;
use App\Http\Controllers\Werewolf\AuthController;
use App\Http\Controllers\Werewolf\GameMasterController;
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
        Route::delete('/dashboard/rooms/{code}', [AdminController::class, 'destroy'])->name('rooms.destroy');

        // Katalog role (nama, deskripsi, tugas) — di dashboard
        Route::get('/roles', [AdminController::class, 'roleCatalog'])->name('role-catalog');
        Route::post('/roles', [AdminController::class, 'saveRoleCatalog'])->name('role-catalog.save');

        // Lobby + jumlah role per room
        Route::get('/room/{code}/admin', [AdminController::class, 'lobby'])->name('lobby');
        Route::get('/room/{code}/admin/players', [AdminController::class, 'players'])->name('players');
        Route::get('/room/{code}/projector', [AdminController::class, 'projector'])->name('projector');
        Route::get('/room/{code}/projector/state', [AdminController::class, 'projectorState'])->name('projector.state');
        Route::get('/room/{code}/roles', [AdminController::class, 'roles'])->name('roles'); // redirect ke lobby
        Route::post('/room/{code}/roles', [AdminController::class, 'saveRoles'])->name('roles.save');
        Route::post('/room/{code}/roles/reset', [AdminController::class, 'resetRoles'])
            ->name('roles.reset');
        Route::post('/room/{code}/start', [AdminController::class, 'start'])->name('start');

        Route::get('/testing', [DeveloperTestingController::class, 'index'])->name('testing');
        Route::post('/testing/rooms', [DeveloperTestingController::class, 'create'])->name('testing.create');
        Route::post('/testing/room/{code}/player/{player}', [DeveloperTestingController::class, 'switchPlayer'])->name('testing.switch');
        Route::post('/testing/stop', [DeveloperTestingController::class, 'stopImpersonating'])->name('testing.stop');
        Route::delete('/testing/room/{code}', [DeveloperTestingController::class, 'destroy'])->name('testing.destroy');

        // Game Master: satu-satunya panel permainan. Nama "game" dipertahankan agar link lama tetap jalan.
        Route::controller(GameMasterController::class)->prefix('/room/{code}')->group(function () {
            Route::get('/game', 'show')->name('game');
            Route::get('/game-master', 'show')->name('game-master');
            Route::get('/game-master/votes', 'votes')->name('game-master.votes');
            Route::post('/game-master/roles-confirm', 'confirmRoles')->name('game-master.roles-confirm');
            Route::post('/game-master/intro-complete', 'finishIntro')->name('game-master.intro-complete');
            Route::post('/game-master/advance', 'advance')->name('game-master.advance');
            Route::post('/game-master/night-action', 'saveNightAction')->name('game-master.night-action');
            Route::post('/game-master/night-resolve', 'resolveNight')->name('game-master.night-resolve');
            Route::post('/game-master/hunter', 'hunterShoot')->name('game-master.hunter');
            Route::post('/game/vote/close', 'closeVoting')->name('vote.close');
            Route::post('/game/vote/confirm', 'confirmElimination')->name('vote.confirm');
            Route::post('/game/end', 'end')->name('end');
            Route::post('/game/reveal', 'reveal')->name('reveal');
        });
    });
});
