<?php

use App\Http\Controllers\ComplaintController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});
Route::post('/admin/login', [AdminAuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/admin/logout', [AdminAuthController::class, 'logout']);


Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::middleware('auth:sanctum')->post('/employees/register', [EmployeeController::class, 'register']);

});
Route::middleware(['auth:sanctum','role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}', [RoleController::class, 'show'])->name('roles.show');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });



Route::get('/dropbox-test', function () {
    Storage::disk('dropbox')->put('test.txt', 'Hello Dropbox Laravel 11');
    return 'OK';
});


