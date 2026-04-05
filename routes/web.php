<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AnalysisHistoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ManualAnalysisController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', ProductController::class)->only(['index', 'destroy']);
    Route::post('/products/truncate', [ProductController::class, 'truncate'])->name('products.truncate');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::delete('/transactions/{no_faktur}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('/transactions/truncate', [TransactionController::class, 'truncate'])->name('transactions.truncate');

    Route::prefix('import')->name('import.')->group(function () {
        Route::get('/', [ImportController::class, 'index'])->name('index');
        Route::post('/', [ImportController::class, 'store'])->name('store');
    });

    Route::prefix('simulation')->name('simulation.')->group(function () {
        Route::get('/', [ManualAnalysisController::class, 'index'])->name('index');
        Route::post('/', [ManualAnalysisController::class, 'analyze'])->name('analyze');
    });

    Route::prefix('analysis')->name('analysis.')->group(function () {
        Route::get('/', [AnalysisController::class, 'index'])->name('index');
        Route::post('/', [AnalysisController::class, 'store'])->name('store');
        
        // History Management Routes
        Route::post('/clear-all', [AnalysisHistoryController::class, 'clearAll'])->name('clear_all');
        Route::delete('/{id}', [AnalysisHistoryController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/export', [AnalysisHistoryController::class, 'export'])->name('export');
        
        Route::get('/{analysisResult}', [AnalysisController::class, 'show'])->name('show');
    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::put('/', [SettingController::class, 'update'])->name('update');
        Route::post('/clear-cache', [SettingController::class, 'clearCache'])->name('clear_cache');
    });
});

require __DIR__.'/auth.php';
