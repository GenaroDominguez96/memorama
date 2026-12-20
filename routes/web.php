<?php

use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'index'])->name('game');

Route::get('/scores', [GameController::class, 'scores'])->name('scores.index');

Route::post('/scores', [GameController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('scores.store');
