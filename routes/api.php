<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\WasteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SpecialOrderController;


// Public
Route::post('/login', [AuthController::class, 'login']);

// Protected
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // Categories
    Route::apiResource('categories', CategoryController::class);

    // Products
    Route::apiResource('products', ProductController::class);
    Route::apiResource('orders', OrderController::class);
    
Route::get('/orders/stats', [OrderController::class, 'stats']);
Route::get('/stock',                        [StockController::class, 'index']);
Route::post('/stock/{product}/adjust',      [StockController::class, 'adjust']);
Route::get('/stock/{product}/movements',    [StockController::class, 'movements']);
Route::get('/waste/stats', [WasteController::class, 'stats']);
Route::apiResource('waste', WasteController::class)->only(['index', 'store']);
Route::get('/reports/dashboard',  [ReportController::class, 'dashboard']);
Route::get('/reports/financial',  [ReportController::class, 'financial']);
Route::apiResource('users', UserController::class)
    ->except(['show']);
Route::get('/predictions/generate', [PredictionController::class, 'generate']);
Route::get('/predictions/latest',   [PredictionController::class, 'latest']);

Route::get('/export/pdf',             [ExportController::class, 'exportPDF']);
Route::get('/export/orders/excel',    [ExportController::class, 'exportOrdersExcel']);
Route::get('/export/products/excel',  [ExportController::class, 'exportProductsExcel']);
Route::get('/export/waste/excel',     [ExportController::class, 'exportWasteExcel']);
Route::apiResource('special-orders', SpecialOrderController::class);
});