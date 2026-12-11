<?php

use App\Http\Controllers\PrintController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::middleware('auth')->prefix('print')->name('print.')->group(function () {
    Route::get('/employees', [PrintController::class, 'employees'])->name('employees');
    Route::get('/leaves', [PrintController::class, 'leaves'])->name('leaves');
    Route::get('/leave-order/{leave}', [PrintController::class, 'leaveOrder'])->name('leave-order');
});
