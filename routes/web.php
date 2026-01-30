<?php

use App\Http\Controllers\Admin\SubscriptionPlanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('purchase');
})->middleware('guest')->name('home');

Route::get('/comprar',[SubscriptionPlanController::class,'getPurchase'])->name('purchase');

Route::get('/dashboard', function () {
    if(Auth::user()->can('history_electoral')){
        return redirect()->route('history_electoral');
    }else{
        return Inertia::render('Dashboard');
    }
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/admin.php';
require __DIR__.'/app.php';
require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
