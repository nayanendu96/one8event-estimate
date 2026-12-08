<?php

use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstimateApiController;
use App\Http\Controllers\EstimatePageController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorMasterController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/auth/google', [GoogleLoginController::class, 'redirect'])->name('auth.google');
});

Route::get('/auth/google/sheets', [GoogleLoginController::class, 'sheets'])->name('auth.google.sheets');
Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])->name('auth.google.callback');
Route::post('/vendors/sheet-hook', [VendorMasterController::class, 'sheetHook'])->name('vendors.sheet-hook');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/impersonation/leave', [UserController::class, 'leaveImpersonation'])->name('impersonation.leave');

    Route::get('/estimates', [EstimatePageController::class, 'adminIndex'])
        ->middleware(['role:admin', 'access:estimates.list'])
        ->name('estimates.index');
    Route::get('/manager/estimates', [EstimatePageController::class, 'managerIndex'])
        ->middleware(['role:manager', 'access:estimates.list'])
        ->name('estimates.manager');

    Route::get('/estimate', [EstimatePageController::class, 'editor'])->name('estimate.editor');
    Route::get('/quotations/{id}', [EstimatePageController::class, 'show'])
        ->where('id', '[a-f0-9]+')
        ->middleware('access:estimates.list')
        ->name('quotations.show');
    Route::post('/estimates/{id}/lock', [EstimatePageController::class, 'lock'])
        ->where('id', '[a-f0-9]+')
        ->middleware('access:estimates.lock')
        ->name('estimates.lock');
    Route::post('/estimates/{id}/copy', [EstimatePageController::class, 'copy'])
        ->where('id', '[a-f0-9]+')
        ->middleware('access:estimates.copy')
        ->name('estimates.copy');
    Route::post('/estimates/{id}/delete', [EstimatePageController::class, 'destroy'])
        ->where('id', '[a-f0-9]+')
        ->middleware('access:estimates.delete')
        ->name('estimates.delete');

    Route::middleware('access:users.manage')->group(function () {
        Route::get('/settings/sign-in', [SettingsController::class, 'login'])->name('settings.login');
        Route::put('/settings/sign-in', [SettingsController::class, 'updateLogin'])->name('settings.login.update');
        Route::post('/settings/sign-in/members', [SettingsController::class, 'storeMember'])->name('settings.login.members');
        Route::get('/access', [UserController::class, 'access'])->name('access.index');
        Route::put('/users/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::post('/users/{user}/active', [UserController::class, 'active'])->name('users.active');
        Route::post('/users/{user}/login-as', [UserController::class, 'impersonate'])->name('users.impersonate');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/users/{user}/files/{kind}', [UserController::class, 'file'])
            ->where('kind', 'photo|licence|aadhaar-front|aadhaar-back|passbook')
            ->name('users.file');
    });

    Route::post('/parties/quick', [PartyController::class, 'quick'])
        ->middleware('access:estimates.create')
        ->name('parties.quick');

    Route::middleware('access:estimates.fields')->group(function () {
        Route::get('/api/parties/{party}/contacts', [PartyController::class, 'contacts'])
            ->whereNumber('party')
            ->name('api.parties.contacts');
        Route::post('/api/parties/{party}/contacts', [PartyController::class, 'addContact'])
            ->whereNumber('party')
            ->name('api.parties.contacts.store');
    });

    $partyAccess = 'parties.view,parties.add,parties.edit,parties.update,parties.delete';
    $vendorAccess = 'vendors.view,vendors.add,vendors.edit,vendors.update,vendors.delete,vendors.global_add,vendors.global_edit,vendors.global_update,vendors.global_delete';
    $categoryAccess = 'categories.view,categories.add,categories.edit,categories.update,categories.delete';
    $itemAccess = 'items.view,items.add,items.edit,items.update,items.delete';

    Route::middleware('access:'.$partyAccess)->group(function () {
        Route::get('/parties', [PartyController::class, 'index'])->name('parties.index');
        Route::get('/parties/create', [PartyController::class, 'create'])->middleware('access:parties.add')->name('parties.create');
        Route::get('/parties/{party}', [PartyController::class, 'show'])->whereNumber('party')->name('parties.show');
        Route::post('/parties', [PartyController::class, 'store'])->middleware('access:parties.add')->name('parties.store');
        Route::get('/parties/{party}/edit', [PartyController::class, 'edit'])->middleware('access:parties.edit,parties.update')->name('parties.edit');
        Route::patch('/parties/{party}', [PartyController::class, 'update'])->middleware('access:parties.update')->name('parties.update');
        Route::post('/parties/{party}/delete', [PartyController::class, 'destroy'])->middleware('access:parties.delete')->name('parties.destroy');
    });

    Route::middleware('access:'.$vendorAccess)->group(function () {
        Route::get('/vendors', [VendorMasterController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/create', [VendorMasterController::class, 'create'])->middleware('access:vendors.add')->name('vendors.create');
        Route::post('/vendors/sync-sheet', [VendorMasterController::class, 'syncSheet'])->middleware('access:vendors.global_add,vendors.global_update')->name('vendors.sync-sheet');
        Route::get('/vendors/{vendor}', [VendorMasterController::class, 'show'])->whereNumber('vendor')->name('vendors.show');
        Route::post('/vendors', [VendorMasterController::class, 'store'])->middleware('access:vendors.add')->name('vendors.store');
        Route::get('/vendors/{vendor}/edit', [VendorMasterController::class, 'edit'])->middleware('access:vendors.edit,vendors.update,vendors.global_edit,vendors.global_update')->name('vendors.edit');
        Route::patch('/vendors/{vendor}', [VendorMasterController::class, 'update'])->middleware('access:vendors.update,vendors.global_update')->name('vendors.update');
        Route::post('/vendors/{vendor}/delete', [VendorMasterController::class, 'destroy'])->middleware('access:vendors.delete,vendors.global_delete')->name('vendors.destroy');
    });

    Route::middleware('access:'.$categoryAccess)->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories/reorder', [CategoryController::class, 'reorder'])->middleware('access:categories.update')->name('categories.reorder');
        Route::get('/categories/create', [CategoryController::class, 'create'])->middleware('access:categories.add')->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->middleware('access:categories.add')->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->whereNumber('category')->middleware('access:categories.edit,categories.update')->name('categories.edit');
        Route::post('/categories/{category}', [CategoryController::class, 'update'])->whereNumber('category')->middleware('access:categories.update')->name('categories.update');
        Route::post('/categories/{category}/delete', [CategoryController::class, 'destroy'])->whereNumber('category')->middleware('access:categories.delete')->name('categories.destroy');
    });

    Route::get('/items', [ItemController::class, 'index'])->middleware('access:'.$itemAccess)->name('items.index');
    Route::get('/items/create', [ItemController::class, 'create'])->middleware('access:items.add')->name('items.create');
    Route::get('/items/{id}/edit', [ItemController::class, 'edit'])->whereNumber('id')->middleware('access:items.edit,items.update')->name('items.edit');
    Route::post('/items', [ItemController::class, 'save'])->middleware('access:items.add,items.update')->name('items.save');
    Route::post('/items/{id}/hide', [ItemController::class, 'hide'])->whereNumber('id')->middleware('access:items.delete')->name('items.hide');
    Route::post('/items/{id}/restore', [ItemController::class, 'restore'])->whereNumber('id')->middleware('access:items.delete')->name('items.restore');

    Route::middleware('access:planning.manage')->group(function () {
        Route::get('/planning', [PlanningController::class, 'index'])->name('planning.index');
        Route::post('/quotations/{id}/planning', [PlanningController::class, 'start'])
            ->where('id', '[a-f0-9]+')
            ->name('planning.start');
        Route::post('/quotations/{id}/planning/complete', [PlanningController::class, 'complete'])
            ->where('id', '[a-f0-9]+')
            ->name('planning.complete');
        Route::post('/planning/{planning}/reopen', [PlanningController::class, 'reopen'])->name('planning.reopen');
        Route::get('/planning/{planning}', [PlanningController::class, 'show'])->name('planning.show');
        Route::put('/planning/{planning}', [PlanningController::class, 'update'])->name('planning.update');
    });

    Route::post('/vendor-requirement', [VendorController::class, 'show'])->middleware('access:vendor.view')->name('vendor.show');
    Route::post('/vendor-requirement/export', [VendorController::class, 'export'])->middleware('access:vendor.view')->name('vendor.export');

    Route::post('/api/estimates/save', [EstimateApiController::class, 'save'])->name('api.estimates.save');
    Route::get('/api/estimates/get', [EstimateApiController::class, 'show'])->name('api.estimates.get');
    Route::post('/api/estimates/acquire-edit', [EstimateApiController::class, 'acquire'])->name('api.estimates.acquire');
    Route::post('/api/estimates/release-edit', [EstimateApiController::class, 'release'])->name('api.estimates.release');
    Route::get('/api/items/search', [EstimateApiController::class, 'searchItems'])->name('api.items.search');
    Route::post('/api/estimates/phone', [EstimateApiController::class, 'updatePhone'])->middleware('access:estimates.fields')->name('api.estimates.phone');
    Route::post('/api/estimates/fields', [EstimateApiController::class, 'updateFields'])->middleware('access:estimates.fields')->name('api.estimates.fields');
    Route::post('/api/estimates/status', [EstimateApiController::class, 'updateStatus'])->middleware('access:estimates.status')->name('api.estimates.status');
});
