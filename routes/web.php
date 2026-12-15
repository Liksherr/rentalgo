<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrivateRentalDocumentController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\VehicleCategoryController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleReturnController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/vehicles');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');
});

Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->whereNumber('vehicle')->name('vehicles.show');

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/categories', [VehicleCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [VehicleCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [VehicleCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [VehicleCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
});

Route::middleware(['auth', 'role:admin,staff'])->patch('/vehicles/{vehicle}/status', [VehicleController::class, 'updateStatus'])
    ->whereNumber('vehicle')
    ->name('vehicles.status');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/create', [RentalController::class, 'create'])->middleware('role:customer')->name('rentals.create');
    Route::post('/rentals', [RentalController::class, 'store'])->middleware('role:customer')->name('rentals.store');
    Route::get('/rentals/{rental}', [RentalController::class, 'show'])->whereNumber('rental')->name('rentals.show');
    Route::put('/rentals/{rental}', [RentalController::class, 'update'])->whereNumber('rental')->name('rentals.update');
    Route::delete('/rentals/{rental}', [RentalController::class, 'destroy'])->whereNumber('rental')->name('rentals.destroy');
    Route::get('/rentals/{rental}/documents/{kind}', PrivateRentalDocumentController::class)->whereNumber('rental')->name('rentals.documents');
    Route::post('/rentals/{rental}/payment', [PaymentController::class, 'store'])->whereNumber('rental')->name('rentals.payment');
    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])
        ->middleware('role:admin')
        ->name('payments.verify');

    Route::middleware('role:admin,staff')->group(function (): void {
        Route::get('/rentals/{rental}/edit', [RentalController::class, 'edit'])->whereNumber('rental')->name('rentals.edit');
        Route::post('/rentals/{rental}/return', [VehicleReturnController::class, 'store'])->whereNumber('rental')->name('rentals.return');
    });
});
