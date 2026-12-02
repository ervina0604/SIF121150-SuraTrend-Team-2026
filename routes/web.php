<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuraTrendController;

Route::get('/', [SuraTrendController::class, 'home'])->name('home');
Route::get('/peta', [SuraTrendController::class, 'map'])->name('map');
Route::get('/sungai', [SuraTrendController::class, 'rivers'])->name('rivers');
Route::get('/sungai/{id}', [SuraTrendController::class, 'detail'])->whereNumber('id')->name('detail');
Route::get('/perkembangan', [SuraTrendController::class, 'trends'])->name('trends');
Route::get('/dokumentasi', [SuraTrendController::class, 'documentation'])->name('documentation');
Route::get('/analisis', [SuraTrendController::class, 'analysis'])->name('analysis');
