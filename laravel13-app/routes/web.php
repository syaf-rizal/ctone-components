<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'menu.access'])->group(function () {
    Route::get('/reporting', fn () => view('reporting.index'))->name('reporting.index');
    Route::get('/finance', fn () => view('finance.index'))->name('finance.index');
});
