<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\OrdiniController;

Route::get('/', function () {
    return auth()->check()
        ? redirect('/chat')
        : redirect('/login');
});

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store']);
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    Route::post('/api/chat/message', [ChatController::class, 'store'])->name('chat.message');
    Route::post('/api/chat/approvals', [ChatController::class, 'decideApproval'])->name('chat.approvals');
    Route::post('/api/chat/clear', [ChatController::class, 'clear'])->name('chat.clear');
    Route::resource('products', DatasetController::class)->only(['index','store']);
    Route::resource('ordini', OrdiniController::class)->only(['index']);
});
