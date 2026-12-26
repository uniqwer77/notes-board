<?php

use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('notes.index'));

Route::resource('notes', NoteController::class)
    ->only(['index', 'store', 'edit', 'update', 'destroy']);

// Эндпоинт для проверок доступности балансировщика (ALB)
Route::get('/health', function () {
    try {
        DB::select('SELECT 1');
        return response('ok', 200)->header('Content-Type', 'text/plain');
    } catch (\Throwable $e) {
        return response('db error', 503)->header('Content-Type', 'text/plain');
    }
});