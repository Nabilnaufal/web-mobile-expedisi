<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DriverController;
use App\Http\Controllers\Api\V1\PublicController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ==================== AUTH ====================
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/tokens', [AuthController::class, 'tokens']);
            Route::delete('/tokens/{token}', [AuthController::class, 'revokeToken']);
        });
    });

    // ==================== PUBLIC ====================
    Route::prefix('public')->group(function () {
        Route::get('/regions/search', [PublicController::class, 'searchRegions']);
        Route::get('/services', [PublicController::class, 'services']);
        Route::get('/operational-config', [PublicController::class, 'operationalConfig']);
        Route::get('/raja/provinces', [PublicController::class, 'rajaProvinces']);
        Route::get('/raja/provinces/{provinceId}/cities', [PublicController::class, 'rajaCities']);
        Route::get('/raja/cities/{cityId}/districts', [PublicController::class, 'rajaDistricts']);
        Route::get('/geocode/search', [PublicController::class, 'geocodeSearch'])->middleware('throttle:30,1');
        Route::get('/geocode/reverse', [PublicController::class, 'geocodeReverse'])->middleware('throttle:60,1');
        Route::post('/tariffs/quote', [PublicController::class, 'quoteTariff'])->middleware('throttle:60,1');
        Route::get('/tracking/{tracking_number}', [PublicController::class, 'track'])->middleware('throttle:60,1');
    });

    // ==================== SUPPLIER ====================
    Route::prefix('supplier')
        ->middleware(['auth:sanctum', 'role:supplier'])
        ->group(function () {
            Route::get('/profile', [SupplierController::class, 'profile']);
            Route::put('/profile', [SupplierController::class, 'updateProfile']);
            Route::get('/notifications', [SupplierController::class, 'notifications']);
            Route::post('/notifications/{history}/read', [SupplierController::class, 'markNotificationRead']);
        Route::post('/regions/resolve', [SupplierController::class, 'resolveDestinationRegion']);
            Route::get('/shipments', [SupplierController::class, 'shipments']);
            Route::post('/shipments', [SupplierController::class, 'createShipment']);
            Route::get('/shipments/{shipment}', [SupplierController::class, 'showShipment']);
            Route::get('/shipments/{shipment}/tracking', [SupplierController::class, 'tracking']);
            Route::get('/shipments/{shipment}/billing', [SupplierController::class, 'billing']);
        });

    // ==================== KEPALA GUDANG (ADMIN) ====================
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'role:kepala_gudang'])
        ->group(function () {
            // Users
            Route::get('/users', [AdminController::class, 'getUsers']);
            Route::post('/users', [AdminController::class, 'createUser']);
            Route::get('/users/{user}', [AdminController::class, 'showUser']);
            Route::put('/users/{user}', [AdminController::class, 'updateUser']);
            Route::patch('/users/{user}/activate', [AdminController::class, 'activateUser']);
            Route::patch('/users/{user}/deactivate', [AdminController::class, 'deactivateUser']);

            // Regions
            Route::get('/regions', [AdminController::class, 'getRegions']);
            Route::post('/regions', [AdminController::class, 'createRegion']);
            Route::put('/regions/{region}', [AdminController::class, 'updateRegion']);

            // Services
            Route::get('/services', [AdminController::class, 'getServices']);
            Route::post('/services', [AdminController::class, 'createService']);
            Route::put('/services/{service}', [AdminController::class, 'updateService']);

            // Tariffs
            Route::get('/tariffs', [AdminController::class, 'getTariffs']);
            Route::post('/tariffs', [AdminController::class, 'createTariff']);
            Route::put('/tariffs/{tariff}', [AdminController::class, 'updateTariff']);

            // Vehicles & Drivers
            Route::get('/vehicles', [AdminController::class, 'getVehicles']);
            Route::post('/vehicles', [AdminController::class, 'createVehicle']);
            Route::put('/vehicles/{vehicle}', [AdminController::class, 'updateVehicle']);
            Route::get('/drivers', [AdminController::class, 'getDrivers']);

            // Billings
            Route::get('/billings', [AdminController::class, 'getBillings']);
            Route::get('/billings/{billing}', [AdminController::class, 'showBilling']);
            Route::patch('/billings/{billing}/confirm-payment', [AdminController::class, 'confirmPayment']);

            // Reports & Exports
            Route::get('/reports/shipments', [AdminController::class, 'shipmentsReport']);
            Route::get('/reports/shipments/export-csv', [AdminController::class, 'exportShipmentsCsv']);
            Route::get('/reports/billings', [AdminController::class, 'billingsReport']);
            Route::get('/reports/billings/export-csv', [AdminController::class, 'exportBillingsCsv']);
            Route::get('/reports/delivery-performance', [AdminController::class, 'deliveryPerformanceReport']);
        });

    // ==================== WAREHOUSE STAFF ====================
    Route::prefix('warehouse')
        ->middleware(['auth:sanctum', 'role:warehouse_staff,kepala_gudang'])
        ->group(function () {
            Route::get('/resources', [WarehouseController::class, 'resources']);
            Route::post('/vehicles', [WarehouseController::class, 'createVehicle']);
            Route::get('/incoming-shipments', [WarehouseController::class, 'incomingShipments']);
            Route::get('/shipments/lookup/{tracking_number}', [WarehouseController::class, 'lookupShipment']);
            Route::post('/shipments/scan-action', [WarehouseController::class, 'scanAction']);
            Route::post('/shipments/{shipment}/receive', [WarehouseController::class, 'receiveShipment']);
            Route::post('/shipments/{shipment}/prepare', [WarehouseController::class, 'prepareShipment']);
            Route::get('/sorting-queue', [WarehouseController::class, 'sortingQueue']);
            Route::get('/preparation-queue', [WarehouseController::class, 'preparationQueue']);
            Route::post('/shipments/{shipment}/sort', [WarehouseController::class, 'sortShipment']);

            Route::get('/manifests', [WarehouseController::class, 'manifests']);
            Route::post('/manifests', [WarehouseController::class, 'createManifest']);
            Route::get('/manifests/{manifest}', [WarehouseController::class, 'showManifest']);
            Route::post('/manifests/{manifest}/items', [WarehouseController::class, 'addManifestItem']);
            Route::delete('/manifests/{manifest}/items/{item}', [WarehouseController::class, 'removeManifestItem']);

            Route::post('/scheduling/optimize', [WarehouseController::class, 'optimizeScheduling']);
            Route::post('/manifests/{manifest}/verify', [WarehouseController::class, 'verifyManifest']);
            Route::post('/manifests/{manifest}/load', [WarehouseController::class, 'loadManifest']);
            Route::post('/manifests/{manifest}/ready', [WarehouseController::class, 'readyManifest']);

            Route::get('/scan-history', [WarehouseController::class, 'scanHistory']);
        });

    // ==================== DRIVER ====================
    Route::prefix('driver')
        ->middleware(['auth:sanctum', 'role:driver'])
        ->group(function () {
            Route::get('/profile', [DriverController::class, 'profile']);
            Route::put('/profile', [DriverController::class, 'updateProfile']);
            Route::get('/assignments', [DriverController::class, 'assignments']);
            Route::get('/assignments/{manifest}', [DriverController::class, 'showAssignment']);
            Route::get('/shipments/scan/{tracking_number}', [DriverController::class, 'scanShipment']);
            Route::get('/shipments/{shipment}', [DriverController::class, 'showShipment']);
            Route::post('/shipments/{shipment}/status', [DriverController::class, 'updateShipmentStatus']);
            Route::post('/shipments/{shipment}/failed-delivery', [DriverController::class, 'reportFailedDelivery']);
        });

    // ==================== CUSTOMER ====================
    Route::prefix('customer')
        ->middleware(['auth:sanctum', 'role:customer'])
        ->group(function () {
            Route::get('/profile', [CustomerController::class, 'profile']);
            Route::put('/profile', [CustomerController::class, 'updateProfile']);
            Route::get('/tracking/{tracking_number}', [CustomerController::class, 'track']);
            Route::post('/tracking/{tracking_number}/confirm-receipt', [CustomerController::class, 'confirmReceipt']);
        });
});
