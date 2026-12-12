<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\CommandPaletteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataControlController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LoadController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TruckController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'))->middleware('guest');

/*
|--------------------------------------------------------------------------
| Auth routes (self-contained, no Breeze/Fortify dependency)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email')->middleware('throttle:5,1');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update')->middleware('throttle:5,1');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Application
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // Command palette JSON index
    Route::get('api/command-palette', [CommandPaletteController::class, 'index'])->name('command-palette.index');

    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Loads — kanban FIRST so it isn't captured by loads/{load}
    Route::get('loads/kanban', [LoadController::class, 'kanban'])->name('loads.kanban');
    Route::resource('loads', LoadController::class);
    Route::post('loads/{load}/status', [LoadController::class, 'updateStatus'])->name('loads.status');
    Route::post('loads/{load}/files', [LoadController::class, 'uploadFile'])->name('loads.files.store');
    Route::get('loads/{load}/files/{file}/download', [LoadController::class, 'downloadFile'])->name('loads.files.download');
    Route::delete('loads/{load}/files/{file}', [LoadController::class, 'deleteFile'])->name('loads.files.destroy');
    Route::post('loads/{load}/accessorials', [LoadController::class, 'storeAccessorial'])->name('loads.accessorials.store');
    Route::post('loads/{load}/generate-invoice', [LoadController::class, 'generateInvoice'])->name('loads.invoice.generate');

    // Drivers
    Route::resource('drivers', DriverController::class);
    Route::get('drivers/{driver}/settlements', [DriverController::class, 'settlements'])->name('drivers.settlements');

    // Brokers
    Route::resource('brokers', BrokerController::class);
    Route::get('brokers/{broker}/scorecard', [BrokerController::class, 'scorecard'])->name('brokers.scorecard');

    // Trucks / Trailers
    Route::resource('trucks', TruckController::class);
    Route::resource('trailers', TruckController::class)->only(['store', 'update', 'destroy']);

    // Invoices
    Route::resource('invoices', InvoiceController::class);
    Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');
    Route::post('invoices/{invoice}/factor', [InvoiceController::class, 'factor'])->name('invoices.factor');
    Route::post('invoices/{invoice}/release-reserve', [InvoiceController::class, 'releaseReserve'])->name('invoices.release-reserve');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
    Route::get('invoices/aging/export', [InvoiceController::class, 'exportAging'])->name('invoices.aging.export');

    // Expenses
    Route::resource('expenses', ExpenseController::class);

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/profit', [ReportController::class, 'profit'])->name('reports.profit');
    Route::get('reports/ifta', [ReportController::class, 'ifta'])->name('reports.ifta');
    Route::get('reports/1099', [ReportController::class, 'ten99'])->name('reports.ten99');
    Route::get('reports/settlements/{settlement}/pdf', [ReportController::class, 'settlementPdf'])->name('reports.settlements.pdf');

    // Market
    Route::get('market', [MarketController::class, 'index'])->name('market.index');
    Route::get('market/map-data', [MarketController::class, 'mapData'])->name('market.map-data');
    Route::post('market/rates', [MarketController::class, 'storeRate'])->name('market.rates.store');

    // Control Data — dataset switch, file imports, exports, backups, wipes (Owner only)
    Route::get('control-data', [DataControlController::class, 'index'])->name('control-data.index');
    Route::post('control-data/mode', [DataControlController::class, 'switchMode'])->name('control-data.mode');
    Route::post('control-data/import/rates', [DataControlController::class, 'importRates'])->name('control-data.import.rates');
    Route::post('control-data/import/diesel', [DataControlController::class, 'importDiesel'])->name('control-data.import.diesel');
    Route::post('control-data/import/loads', [DataControlController::class, 'importLoads'])->name('control-data.import.loads');
    Route::post('control-data/import/invoices', [DataControlController::class, 'importInvoices'])->name('control-data.import.invoices');
    Route::get('control-data/template/rates', [DataControlController::class, 'templateRates'])->name('control-data.template.rates');
    Route::get('control-data/template/diesel', [DataControlController::class, 'templateDiesel'])->name('control-data.template.diesel');
    Route::get('control-data/template/loads', [DataControlController::class, 'templateLoads'])->name('control-data.template.loads');
    Route::get('control-data/template/invoices', [DataControlController::class, 'templateInvoices'])->name('control-data.template.invoices');
    Route::get('control-data/export/rates', [DataControlController::class, 'exportRates'])->name('control-data.export.rates');
    Route::get('control-data/export/lanes', [DataControlController::class, 'exportLanes'])->name('control-data.export.lanes');
    Route::get('control-data/export/diesel', [DataControlController::class, 'exportDiesel'])->name('control-data.export.diesel');
    Route::get('control-data/backup/export', [DataControlController::class, 'exportBackup'])->name('control-data.backup.export');
    Route::post('control-data/backup/import', [DataControlController::class, 'importBackup'])->name('control-data.backup.import');
    Route::post('control-data/clear', [DataControlController::class, 'clear'])->name('control-data.clear');

    // Documents (polymorphic upload)
    Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Settings
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('settings/zones', [SettingsController::class, 'zones'])->name('settings.zones');
    Route::put('settings/zones', [SettingsController::class, 'updateZones'])->name('settings.zones.update');

    // Profile
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
