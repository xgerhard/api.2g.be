<?php

use App\Http\Controllers\ChannelController;
use App\Http\Controllers\ConnectController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::view('/connect', 'connect')->name('connect');
Route::get('/connect/twitch', [ConnectController::class, 'redirect'])->name('connect.twitch');
Route::get('/connect/twitch/callback', [ConnectController::class, 'callback'])->name('connect.callback');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [ConnectController::class, 'logout'])->name('logout');
    Route::get('/channels', [ChannelController::class, 'index'])->name('channels');
    Route::post('/channels', [ChannelController::class, 'store'])->name('channels.store');
    Route::delete('/channels', [ChannelController::class, 'disconnect'])->name('channels.disconnect');
    Route::delete('/channels/{connection}', [ChannelController::class, 'destroy'])->name('channels.destroy');
    Route::post('/channels/{connection}/token', [ChannelController::class, 'resetToken'])->name('channels.token');
});
