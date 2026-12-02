<?php

//use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AjusteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\UserController;

Route::middleware(['auth'])->group(function() {
    
    Route::resource('ajustes', AjusteController::class); 
    Route::resource('roles', RoleController::class); 
    Route::resource('permisos', PermisoController::class); 
    Route::resource('users', UserController::class);
});
?>