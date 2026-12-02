<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GreenCoffeeLotController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\SampleController;
use App\Http\Controllers\SensoryProfileController;
use App\Http\Controllers\CuppingProfileController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\Api\CuppingController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\QTasterController;
use App\Http\Controllers\LaboratoryController;
use App\Http\Controllers\RoastController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\FarmUnitController;
use App\Http\Middleware\ActivateWorkModule;
use App\Http\Middleware\RequireCompanyModule;
use App\Http\Middleware\RoastAccess;
use App\Support\WorkModule;

Route::get('/politica-de-privacidade', function () {
    return view('privacy');
})->name('privacy');

// O UUID da mesa identifica o fluxo público aberto pelo QR code.
Route::prefix('prova/v1')->group(function () {
    Route::get('/{uuid}', [App\Http\Controllers\CuppingVisitorController::class, 'landing'])->name('visitor.landing');
    
    Route::post('/{uuid}/join', [App\Http\Controllers\CuppingVisitorController::class, 'join'])->name('visitor.join');

    Route::get('/{uuid}/evaluation', [App\Http\Controllers\CuppingVisitorController::class, 'evaluation'])->name('visitor.evaluation');
    
    Route::post('/{uuid}/submit', [App\Http\Controllers\CuppingVisitorController::class, 'submit'])->name('visitor.submit');
    
    Route::get('/{uuid}/success', [App\Http\Controllers\CuppingVisitorController::class, 'success'])->name('visitor.success');
});

/*
|--------------------------------------------------------------------------
| Rotas de Autenticação (Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Rotas Protegidas do Navegador (Web) - Q-Grader e Gestão
|--------------------------------------------------------------------------
| O middleware company.active bloqueia o acesso de unidades suspensas.
*/
Route::middleware(['auth', 'company.active'])->group(function () {
    $roastingWorkspace = ActivateWorkModule::class . ':' . WorkModule::ROASTING;
    $laboratoryWorkspace = ActivateWorkModule::class . ':' . WorkModule::LABORATORY;

    Route::get('/', [DashboardController::class, 'index'])->name('inicio');
    Route::post('/modules/{module}', [DashboardController::class, 'selectModule'])->name('modules.select');
    Route::get('/modules/{module}', [DashboardController::class, 'module'])->name('modules.show');
    Route::get('/modules/farms/{farmId}', [FarmUnitController::class, 'showModuleFarm'])
        ->whereNumber('farmId')->middleware(RequireCompanyModule::class . ':' . WorkModule::FARMS)->name('modules.farms.show');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/dashboard/movimentacao-data', [DashboardController::class, 'getMovimentacaoData'])->name('dashboard.movimentacao_data');
    Route::get('/dashboard/laboratorio-data', [DashboardController::class, 'getLaboratorioData'])->name('dashboard.laboratorio_data');

    Route::prefix('green-coffee')->name('estoque.')->middleware(RequireCompanyModule::class . ':stock')->group(function () use ($roastingWorkspace) {
        Route::get('/', [GreenCoffeeLotController::class, 'index'])->middleware($roastingWorkspace)->name('index');
        Route::post('/store', [GreenCoffeeLotController::class, 'store'])->name('store');
        Route::get('/{id}', [GreenCoffeeLotController::class, 'show'])->whereNumber('id')->name('show');
        Route::delete('/{id}', [GreenCoffeeLotController::class, 'destroy'])->name('destroy');
        Route::get('/capture/{id}', [GreenCoffeeLotController::class, 'capture'])->name('capture');
        Route::get('/clear-capture', [GreenCoffeeLotController::class, 'clearCapture'])->name('clear-capture');
        Route::post('/{id}/attach', [GreenCoffeeLotController::class, 'storeAttachment'])->name('attach');
        Route::get('/{id}/attachments', [GreenCoffeeLotController::class, 'attachments'])->name('attachments');
        Route::get('/attachment/{id}', [GreenCoffeeLotController::class, 'showAttachment'])->name('attachment.show');
        Route::delete('/attachment/{id}', [GreenCoffeeLotController::class, 'destroyAttachment'])->name('attachment.destroy');
        Route::post('/registrar-saida', [GreenCoffeeLotController::class, 'registrarSaida'])->name('registrar-saida');

        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::post('/start', [GreenCoffeeLotController::class, 'startInventory'])->name('start');
            Route::post('/store', [GreenCoffeeLotController::class, 'storeInventoryAdjustment'])->name('store');
            Route::post('/finish', [GreenCoffeeLotController::class, 'finishInventory'])->name('finish');
            Route::get('/history/{id}', [GreenCoffeeLotController::class, 'getInventoryDetail'])->name('detail');
        });
    });

    Route::prefix('laboratory')->middleware(RequireCompanyModule::class . ':' . WorkModule::LABORATORY)->group(function () use ($laboratoryWorkspace) {
        Route::get('/', [LaboratoryController::class, 'index'])->middleware($laboratoryWorkspace)->name('laboratorio');
        Route::post('/store', [LaboratoryController::class, 'store'])->name('laboratory.store');
        Route::delete('/{id}', [LaboratoryController::class, 'destroy'])->name('laboratory.destroy');
        Route::get('/cup-tech-info/{index}', [LaboratoryController::class, 'getTechInfo'])->name('laboratory.tech-info');
        Route::get('/session-info/{id}', [LaboratoryController::class, 'getSessionInfo'])->name('laboratory.session-info');
        Route::get('/cupping-info/{id}', [LaboratoryController::class, 'getCuppingInfo'])->name('laboratory.cupping-info');
        Route::get('/cupping-pdf/{id}', [LaboratoryController::class, 'generatePdf'])->name('laboratory.cupping-pdf');

        Route::prefix('q-taster')->name('laboratory.q-taster.')->middleware('can:use-q-taster')->group(function () use ($laboratoryWorkspace) {
            Route::get('/', [QTasterController::class, 'index'])->middleware($laboratoryWorkspace)->name('index');
            Route::prefix('data')->group(function () {
                Route::get('/cupping/sessions', [CuppingController::class, 'index'])->name('sessions');
                Route::get('/cupping/sessions/{id}', [CuppingController::class, 'show'])->whereNumber('id')->name('show');
                Route::post('/cupping/sessions/{id}/join', [CuppingController::class, 'joinSession'])->whereNumber('id')->name('join');
                Route::post('/cupping/sessions/finish', [CuppingController::class, 'finishEvaluations'])->name('finish');
                Route::patch('/cupping/evaluations/{id}/sca', [CuppingController::class, 'saveCupSca'])->whereNumber('id')->name('cup-sca');
                Route::patch('/cupping/evaluations/{id}', [CuppingController::class, 'editEvaluation'])->whereNumber('id')->name('evaluation.edit');
                Route::get('/cupping/profiles', [CuppingController::class, 'getProfiles'])->middleware('can:lab_full')->name('profiles');
                Route::post('/cupping/sessions', [CuppingController::class, 'startSession'])->middleware('can:lab_full')->name('store');
                Route::get('/samples/search', [SampleController::class, 'search'])->middleware('can:lab_full')->name('samples');
                Route::get('/tags', [TagController::class, 'index'])->name('tags');
            });
        });
    });

    Route::prefix('roasting')->name('roasting.')->middleware(RoastAccess::class)->group(function () use ($roastingWorkspace) {
        Route::get('/', [RoastController::class, 'index'])->middleware($roastingWorkspace)->name('index');
        Route::get('/stats', [RoastController::class, 'getStats'])->name('stats');
        Route::get('/lot-info/{id}', [RoastController::class, 'getLotInfo'])->name('lot-info');

        Route::middleware(RoastAccess::class . ':full')->group(function () {
            Route::post('/store', [RoastController::class, 'store'])->name('store');
            Route::get('/search-lots', [RoastController::class, 'searchLots'])->name('search.lots');
            Route::get('/search-profiles', [RoastController::class, 'searchProfiles'])->name('search.profiles');
            Route::get('/search-mestres', [RoastController::class, 'searchMestres'])->name('search.mestres');
            Route::post('/update-order', [RoastController::class, 'updateOrder'])->name('update-order');
            Route::post('/demands/{id}/split', [RoastController::class, 'apiConfirmSplit'])->name('demands.split');
            Route::post('/batches/{id}/start', [RoastController::class, 'apiStartBatch'])->name('batches.start');
            Route::post('/batches/{id}/finish', [RoastController::class, 'apiFinishBatch'])->name('batches.finish');
            Route::post('/batches/{id}/edit', [RoastController::class, 'apiUpdateBatch'])->name('batches.edit');
            Route::post('/batches/{id}/discard', [RoastController::class, 'apiDiscardBatch'])->name('batches.discard');
            Route::post('/machines/{id}/clean', [RoastController::class, 'apiRegisterCleaning'])->name('machines.clean');
        });
    });

    Route::view('/settings', 'settings.index')->name('settings');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::prefix('registries')->name('registries.')->group(function () {
        Route::get('/', [DashboardController::class, 'cadastros'])->name('index');
        Route::prefix('farms')->name('farm-units.')->middleware(RequireCompanyModule::class . ':' . WorkModule::FARMS)->group(function () {
            Route::get('/', [FarmUnitController::class, 'index'])->name('index');
            Route::post('/', [FarmUnitController::class, 'store'])->name('store');
            Route::post('/plots', [FarmUnitController::class, 'storePlot'])->name('plots.store');
            Route::patch('/{farmId}', [FarmUnitController::class, 'store'])->whereNumber('farmId')->name('update');
            Route::delete('/{farmId}', [FarmUnitController::class, 'destroy'])->whereNumber('farmId')->name('destroy');
            Route::patch('/plots/{plotId}', [FarmUnitController::class, 'storePlot'])->whereNumber('plotId')->name('plots.update');
            Route::delete('/plots/{plotId}', [FarmUnitController::class, 'destroyPlot'])->whereNumber('plotId')->name('plots.destroy');
        });

        Route::prefix('suppliers')->name('suppliers.')->group(function () {
            Route::get('/search', [SupplierController::class, 'search'])->name('search');
            Route::get('/', [SupplierController::class, 'index'])->name('index');
            Route::middleware('can:supplier_full')->group(function () {
                Route::get('/capture/{type}/{id}', [SupplierController::class, 'capture'])->whereNumber('id')->name('capture');
                Route::get('/clear', [SupplierController::class, 'clearCapture'])->name('clear');
                Route::post('/link/{type}/{id}', [SupplierController::class, 'link'])->whereNumber('id')->name('link');
                Route::delete('/link/{sourceType}/{sourceId}/{targetType}/{targetId}', [SupplierController::class, 'unlink'])
                    ->whereNumber(['sourceId', 'targetId'])->name('unlink');
                Route::post('/producer', [SupplierController::class, 'storeProducer'])->name('storeProducer');
                Route::post('/farm', [SupplierController::class, 'storeFarm'])->name('storeFarm');
                Route::post('/company', [SupplierController::class, 'storeCompany'])->name('storeCompany');
                Route::patch('/inactivate/{type}/{id}', [SupplierController::class, 'inactivate'])->whereNumber('id')->name('inactivate');
                Route::patch('/{type}/{id}', [SupplierController::class, 'update'])->whereNumber('id')->name('update');
            });
        });

        Route::prefix('machines')->name('machines.')->group(function () {
            Route::get('/', [MachineController::class, 'index'])->name('index');
            Route::post('/', [MachineController::class, 'store'])->name('store');
            Route::patch('/{id}/inactivate', [MachineController::class, 'inactivate'])->name('inactivate');
            Route::post('/{id}/maintenance', [MachineController::class, 'storeMaintenance'])->name('storeMaintenance');
        });

        Route::prefix('samples')->name('samples.')->group(function () {
            Route::get('/search', [LaboratoryController::class, 'searchSamples'])->name('search'); 
            Route::get('/search-origin', [SampleController::class, 'searchOrigin'])->name('search-origin');
            Route::get('/{id}/info', [SampleController::class, 'info'])->name('info');
            
            Route::resource('/', SampleController::class)->only([
                'index', 'store', 'show', 'update', 'destroy'
            ])->names([
                'index'   => 'index',
                'store'   => 'store',
                'show'    => 'show',
                'update'  => 'update',
                'destroy' => 'destroy',
            ])->parameter('', 'sample');
        });

        Route::prefix('sensory-profiles')->group(function () {
            Route::get('/', [SensoryProfileController::class, 'index'])->name('sensory-profiles.index'); 
            Route::get('/search-samples', [SensoryProfileController::class, 'searchSamples'])->name('sensory-profiles.search-samples');
            
            Route::resource('/', SensoryProfileController::class)->only([
                'index', 'store', 'show', 'update', 'destroy'
            ])->names([
                'index'   => 'sensory-profiles.index',
                'store'   => 'sensory-profiles.store',
                'show'    => 'sensory-profiles.show',
                'update'  => 'sensory-profiles.update',
                'destroy' => 'sensory-profiles.destroy',
            ])->parameter('', 'sensory_profile');
        });

        Route::prefix('cupping-profiles')->group(function () {
            Route::resource('/', CuppingProfileController::class)->only([
                'index', 'store', 'update', 'destroy'
            ])->names([
                'index'   => 'cupping-profiles.index',
                'store'   => 'cupping-profiles.store',
                'update'  => 'cupping-profiles.update',
                'destroy' => 'cupping-profiles.destroy',
            ])->parameter('', 'cupping_profile');
        });

        Route::prefix('team')->name('team.')->group(function () {
            Route::get('/', [TeamController::class, 'index'])->name('index');
            Route::patch('/company', [TeamController::class, 'updateCompany'])->name('updateCompany');
            Route::post('/profile', [TeamController::class, 'storeProfile'])->name('storeProfile');
            Route::post('/user', [TeamController::class, 'storeUser'])->name('storeUser');
            Route::patch('/user/{id}/inactivate', [TeamController::class, 'inactivateUser'])->name('inactivateUser');
            Route::delete('/profile/{id}', [TeamController::class, 'destroyProfile'])->name('destroyProfile');
            Route::patch('/user/{id}', [TeamController::class, 'updateUser'])->name('updateUser');
        });
    });
});

/*
|--------------------------------------------------------------------------
| --- ROTAS DA API MOBILE ---
|--------------------------------------------------------------------------
| Aplicado auth:sanctum e company.active para segurança do Q-App.
*/
Route::middleware(['auth:sanctum', 'company.active'])->prefix('api')->group(function () {
    
    Route::get('/samples', [SampleController::class, 'index']); 

    Route::get('/samples/search', [SampleController::class, 'search'])->name('api.samples.search');
    
    Route::prefix('cupping')->middleware(RequireCompanyModule::class . ':' . WorkModule::LABORATORY)->group(function () {
        Route::get('/sessions', [CuppingController::class, 'index'])->middleware('can:use-q-taster');
        Route::post('/sessions', [CuppingController::class, 'startSession'])->middleware('can:lab_full');
        Route::post('/evaluations', [CuppingController::class, 'finishEvaluations'])->middleware('can:use-q-taster');
        Route::get('/tags', [TagController::class, 'index'])->middleware('can:use-q-taster');
    });

    // O painel de empresas usa o prefixo /api/master-panel e exige acesso de desenvolvedor.
    Route::prefix('master-panel')->name('master.')->group(function () {
        Route::get('/companies', [App\Http\Controllers\SuperAdmin\CompanyManagerController::class, 'index'])
            ->name('companies.index')
            ->middleware('can:dev_access');

        Route::get('/companies/{id}/json', [App\Http\Controllers\SuperAdmin\CompanyManagerController::class, 'getCompanyJson'])
            ->name('companies.json')
            ->middleware('can:dev_access');

        Route::post('/companies', [App\Http\Controllers\SuperAdmin\CompanyManagerController::class, 'store'])
            ->name('companies.store')
            ->middleware('can:dev_access');

        Route::put('/companies/{id}', [App\Http\Controllers\SuperAdmin\CompanyManagerController::class, 'update'])
            ->name('companies.update')
            ->middleware('can:dev_access');

        Route::patch('/companies/{id}/payment', [App\Http\Controllers\SuperAdmin\CompanyManagerController::class, 'registerPayment'])
            ->name('companies.payment')
            ->middleware('can:dev_access');

        Route::patch('/companies/{id}/toggle', [App\Http\Controllers\SuperAdmin\CompanyManagerController::class, 'toggleStatus'])
            ->name('companies.toggle')
            ->middleware('can:dev_access');
    });
});
