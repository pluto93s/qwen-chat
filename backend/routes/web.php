<?php

use App\Http\Controllers\QwenChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/qwen'));
Route::get('/qwen/models', [QwenChatController::class, 'models']);
Route::get('/qwen', [QwenChatController::class, 'index']);
Route::get('/qwen/conversations', [QwenChatController::class, 'conversations']);
Route::get('/qwen/conversations/{id}', [QwenChatController::class, 'show']);
Route::delete('/qwen/conversations/{id}', [QwenChatController::class, 'destroy']);
Route::post('/qwen/stream', [QwenChatController::class, 'stream']);
Route::post('/qwen/unload', [QwenChatController::class, 'unload']);
Route::get('/qwen/files/{filename}', [QwenChatController::class, 'file'])
    ->where('filename', '[A-Za-z0-9._-]+');
