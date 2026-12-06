<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BilanPdfController;

Route::middleware('admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'pages.admin.accueil')->name('accueil');
        Route::view('/jobs', 'pages.admin.jobs')->name('jobs');

        Route::prefix('projets')->name('projets.')->group(function () {
            Route::view('/', 'pages.admin.index')->name('index');
            Route::view('/{projet}', 'pages.admin.show')->name('show');
        });

        Route::view('/machines', 'pages.admin.machines')->name('machines');
        Route::view('/consos', 'pages.admin.consos')->name('consos');
        Route::view('/collabs', 'pages.admin.collabs')->name('collabs');
        Route::view('/clients', 'pages.admin.clients')->name('clients');
        Route::view('/bilan', 'pages.admin.bilan')->name('bilan');
        Route::get('/bilan/pdf', BilanPdfController::class)->name('bilan.pdf');
    });