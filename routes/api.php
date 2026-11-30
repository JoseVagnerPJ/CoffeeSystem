<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CuppingController;
use App\Http\Controllers\LaboratoryController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\RoastController;
use App\Http\Middleware\RequireCompanyModule;
use App\Http\Middleware\RoastAccess;
use App\Support\WorkModule;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Q-App & Q-Master
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'company.active'])->group(function () {

    /*
    |----------------------------------------------------------------------
    | MÓDULO: LABORATÓRIO (Q-App / Q-Taster)
    |----------------------------------------------------------------------
    */
    Route::middleware([RequireCompanyModule::class . ':' . WorkModule::LABORATORY, 'can:use-q-taster'])->group(function () {
        
        Route::get('/cupping/sessions', [CuppingController::class, 'index']);
        Route::get('/cupping/sessions/{id}', [CuppingController::class, 'show']);
        
        Route::post('/cupping/sessions/{id}/join', [CuppingController::class, 'joinSession']);
        Route::post('/cupping/sessions/finish', [CuppingController::class, 'finishEvaluations']);
        Route::get('cupping/profiles', [CuppingController::class, 'getProfiles']);
        Route::get('cupping/sessions/{id}/pdf', [LaboratoryController::class, 'generateOwnPdf'])->whereNumber('id');
        
        Route::get('/tags', [TagController::class, 'index']);

        // A criação de mesa exige a permissão completa do laboratório.
        Route::post('/cupping/sessions', [CuppingController::class, 'startSession'])
              ->middleware('can:lab_full');
    });

    /*
    |----------------------------------------------------------------------
    | MÓDULO: TORREFAÇÃO (Q-Master)
    |----------------------------------------------------------------------
    */
    // Rotas usadas pelo Q-Master para acompanhar e operar a fila de torra.
    Route::get('/my-queue', [RoastController::class, 'apiQueue'])->middleware(RoastAccess::class);

    Route::middleware(RoastAccess::class . ':full')->group(function () {
        Route::post('/batch/{id}/start', [RoastController::class, 'apiStartBatch']);
        Route::post('/batch/{id}/finish', [RoastController::class, 'apiFinishBatch']);
        Route::post('/batch/{id}/discard', [RoastController::class, 'apiDiscardBatch']);
        
        Route::post('/machines/{id}/clean', [RoastController::class, 'apiRegisterCleaning']);
    });

});
