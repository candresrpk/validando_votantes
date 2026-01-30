<?php

use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\AlliesController;
use App\Http\Controllers\Electoral\HistoryElectoralController;
use App\Http\Controllers\PotentialContactController;
use App\Http\Controllers\Statistics\ElectoralComparisonController;
use App\Http\Controllers\VoterController;
use App\Models\Voter;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
->group(function () {

    Route::get('/history_electoral/{configHistoryElectoral:year?}/{electoralCategorie?}/{department?}/{city?}/{zone?}',[HistoryElectoralController::class,'getHistoryElectoral'])
    ->name('history_electoral')
    ->middleware(['can:history_electoral','subscription']);

    Route::get('/stadistics_electoral/{year?}/{yearComparative?}/{electoralCategorie?}/{department:code?}/{city:code?}',[HistoryElectoralController::class,'getStadisticsElectoral'])
    ->name('stadistics_electoral')
    ->middleware(['can:stadistics_electoral','subscription']);

    Route::prefix('potential_contact')
    ->middleware('subscription')
    ->name('potential_contact.')
    ->controller(PotentialContactController::class)
    ->group(function () {
        
        Route::get('/','index')->name('index')->middleware('can:potential_contact.index');
        Route::post('/','store')->name('store')->middleware('can:potential_contact.create');
        Route::put('/{potential_contact}','update')->name('update')->middleware('can:potential_contact.edit');

    });

    Route::prefix('electoral_comparison')
    ->name('electoral_comparison.')
    ->controller(ElectoralComparisonController::class)
    ->middleware('subscription')
    ->group(function(){

        Route::get('/{option?}','index')->name('index')->middleware('can:electoral_comparison.index');

    });
    
    Route::post('register_purchase',[SubscriptionPlanController::class,'registerPurchase'])
    ->name('register_purchase');
    
    Route::post('notify_payment',[SubscriptionPlanController::class,'notifyPayment'])
    ->name('notify_payment');

    Route::prefix('allies')
    ->name('allies.')
    ->controller(AlliesController::class)
    ->middleware('subscription')
    ->group(function(){

        Route::get('/','myAllies')->name('my')->middleware('can:allies.my');
        Route::get('/filter-candidates','filterCandidates')->name('filterCandidates')->middleware('can:allies.my');
        Route::get('/filter-cities','filterCities')->name('filterCities')->middleware('can:allies.my');
        Route::post('/add_ally','addAlly')->name('add')->middleware('can:allies.my');
        Route::delete('/{ally}','destroy')->name('destroy')->middleware('can:allies.my');

    });

    Route::controller(VoterController::class)
    ->group(function(){
        Route::prefix('friends')
        ->name('friends.')->group(function(){
            
            Route::get('/','friendsIndex')->name('index')->middleware('can:friends.index');
            Route::get('/create','friendsCreate')->name('create')->middleware('can:friends.create');
            Route::post('/','store')->name('store')->middleware('can:friends.create');
            Route::bind('friend', function ($value) {
                return Voter::where('id', $value)
                    ->isFriend()
                    ->firstOrFail();
            });
            Route::get('/{friend}','show')->name('show')->middleware('can:friends.show');
            Route::get('/{friend}/edit','friendsEdit')->name('edit')->middleware('can:friends.edit');
            Route::put('/{friend}','update')->name('update')->middleware('can:friends.edit');
            Route::delete('/{friend}','delete')->name('delete')->middleware('can:friends.destroy');

        });

        Route::prefix('leaders')
        ->name('leaders.')->group(function(){
            
            Route::get('/','leadersIndex')->name('index')->middleware('can:leaders.index');
            Route::get('/create','leadersCreate')->name('create')->middleware('can:leaders.create');
            Route::post('/','store')->name('store')->middleware('can:leaders.create');
            Route::bind('leader', function ($value) {
                return Voter::where('id', $value)
                    ->isLeader()
                    ->firstOrFail();
            });
            Route::get('/{leader}','show')->name('show')->middleware('can:leaders.show');
            Route::get('/{leader}/edit','leadersEdit')->name('edit')->middleware('can:leaders.edit');
            Route::put('/{leader}','update')->name('update')->middleware('can:leaders.edit');
            Route::delete('/{leader}','delete')->name('delete')->middleware('can:leaders.destroy');
            
        });

        Route::prefix('dynamizers')
        ->name('dynamizers.')->group(function(){
            
            Route::get('/','dynamizersIndex')->name('index')->middleware('can:dynamizers.index');
            Route::get('/create','dynamizersCreate')->name('create')->middleware('can:dynamizers.create');
            Route::post('/','store')->name('store')->middleware('can:dynamizers.create');
            Route::bind('dynamizer', function ($value) {
                return Voter::where('id', $value)
                    ->isDynamizer()
                    ->firstOrFail();
            });
            Route::get('/{dynamizer}','show')->name('show')->middleware('can:dynamizers.show');
            Route::get('/{dynamizer}/edit','dynamizersEdit')->name('edit')->middleware('can:dynamizers.edit');
            Route::put('/{dynamizer}','update')->name('update')->middleware('can:dynamizers.edit');
            Route::delete('/{dynamizer}','delete')->name('delete')->middleware('can:dynamizers.destroy');
            
        });

        Route::prefix('voters')
        ->name('voters.')->group(function(){
            
            Route::bind('hashed_voter', fn($value) => Voter::resolveHashedRouteBinding($value));
            Route::get('/register/{hashed_voter}','register')->name('register')->withoutMiddleware(['auth']);
            Route::post('/register','storeGuest')->name('storeGuest')->withoutMiddleware(['auth']);
            Route::get('/import/download-errors/{fileName}', 'downloadErrors')->name('import.download-errors');
            Route::get('/map', 'votersMap')->name('map')->middleware('can:voters.map');

        });
    });
});

Route::post('search_candidates',[HistoryElectoralController::class,'searchCandidates'])
->name('search_candidates');

Route::get('departments_cities',[SubscriptionPlanController::class,'getDepartmentsCities'])
->name('get_departments_cities');

Route::post('communes',[VoterController::class,'getCommunesByCity'])
->name('communes_by_city');

Route::post('get_places',[VoterController::class,'getPlaces'])
->name('get_places');

Route::post('search_electoral_parties',[HistoryElectoralController::class,'searchElectoralParties'])
->name('search_electoral_parties');

Route::post('search_places_candidates',[HistoryElectoralController::class,'searchPlacesCandidates'])
->name('search_places_candidates')
->middleware(['can:history_electoral']);

Route::get('api/get_all_cc_by_status',[VoterController::class,'getVotersWithoutPlace'])
->name('get_all_cc_by_status')
->middleware(['basic.auth']);

Route::post('api/insert-multi-votantes',[VoterController::class,'updateVotersWithoutPlace'])
->name('insert_multi_votantes')
->middleware(['basic.auth']);