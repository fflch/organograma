<?php

use App\Http\Controllers\IndexController;
use App\Http\Controllers\PessoasController;
use Illuminate\Support\Facades\Route;

Route::get('/', [IndexController::class, 'index'])->name('home');
Route::get('/organograma/{modo}', [IndexController::class, 'index'])
    ->whereIn('modo', ['docentes', 'estagiarios'])->name('organograma');
Route::get('/setor/{sigla}', [IndexController::class, 'setor'])->name('setor');
Route::get('/pessoas/{lista}/{sigla?}', [PessoasController::class, 'lista'])
    ->whereIn('lista', array_keys(PessoasController::LISTAS))->name('pessoas');
