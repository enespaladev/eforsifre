<?php

use App\Http\Controllers\SifreModuluController;
use App\Http\Middleware\EforSecurityHeaders;
use App\Http\Middleware\EnsureSifreAuthenticated;
use Illuminate\Support\Facades\Route;

Route::middleware([EforSecurityHeaders::class])->group(function () {
    Route::get('/', [SifreModuluController::class, 'index'])->name('sifre.index');

    Route::get('/giris', [SifreModuluController::class, 'kilitDurumu'])->name('sifre.kilit');
    Route::post('/giris', [SifreModuluController::class, 'giris'])->name('sifre.giris');
    Route::get('/dogrula', [SifreModuluController::class, 'dogrula'])->name('sifre.dogrula');
    Route::post('/cikis', [SifreModuluController::class, 'cikis'])->name('sifre.cikis');

    Route::middleware([EnsureSifreAuthenticated::class])->group(function () {
        Route::post('/api/coz', [SifreModuluController::class, 'coz'])->name('sifre.coz');
        Route::post('/api/lisans', [SifreModuluController::class, 'lisansUret'])->name('sifre.lisans');
    });
});
