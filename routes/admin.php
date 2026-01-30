<?php

use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
->prefix('admin')
->name('admin.')
->group(function () {

    Route::controller(UserController::class)
    ->prefix('users')
    ->name('users.')
    ->group(function () {

        Route::get('/','index')->name('index')->middleware('can:users.index');
        Route::match(['get','post'],'/create','create')->name('create')->middleware('can:users.create');
        Route::post('/','store')->name('store')->middleware('can:users.create');
        Route::match(['get','post'],'/{user}/edit','edit')->name('edit')->middleware('can:users.edit');
        Route::put('/{user}','update')->name('update')->middleware('can:users.edit');
        Route::delete('/{user}','destroy')->name('destroy')->middleware('can:users.delete');

    });

    Route::controller(RolesController::class)
    ->prefix('roles')
    ->name('roles.')
    ->group(function () {

        Route::get('/','index')->name('index')->middleware('can:roles.index');
        Route::get('/create','create')->name('create')->middleware('can:roles.create');
        Route::get('/{role}/edit','edit')->name('edit')->middleware('can:roles.edit');
        Route::post('/store','store')->name('store')->middleware('can:roles.create');
        Route::put('/{role}/update','update')->name('update')->middleware('can:roles.edit');
        Route::delete('/{role}/delete','delete')->name('delete')->middleware('can:roles.delete');

    });

    Route::controller(PermissionController::class)
    ->prefix('permissions')
    ->name('permissions.')
    ->group(function () {

        Route::get('/','index')->name('index')->middleware('can:permissions.index');
        Route::get('/create','create')->name('create')->middleware('can:permissions.create');
        Route::get('/{permission}/edit','edit')->name('edit')->middleware('can:permissions.edit');
        Route::post('/store','store')->name('store')->middleware('can:permissions.create');
        Route::put('/{permission}/update','update')->name('update')->middleware('can:permissions.edit');
        Route::delete('/{permission}/delete','delete')->name('delete')->middleware('can:permissions.delete');

    });

});