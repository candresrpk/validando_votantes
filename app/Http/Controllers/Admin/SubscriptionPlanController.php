<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Electoral\HistoryElectoralController;
use App\Models\City;
use App\Models\Department;
use Illuminate\Http\Request;
use App\Integrations\ApiPayment;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\LogApiPayment;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class SubscriptionPlanController extends Controller
{
    public $ApiPayment;
    public function __construct()
    {
        $this->ApiPayment = new ApiPayment();
    }

    public function getDepartmentsCities()
    {
        if(!Cache::has('departments_cities_departments')){
            $departments = Department::select('id AS department_id','name AS department_name')->orderBy('name')->get();
            $cities = City::join('departments','cities.department_id','=','departments.id')
            ->select('cities.id AS city_id','cities.name as city_name','departments.name as department_name','departments.id as department_id')
            ->orderBy('cities.name')->get();
            Cache::put('departments_cities_departments', $departments, now()->addDays(100));
            Cache::put('departments_cities_cities', $cities, now()->addDays(100));
        }else{
            $departments = Cache::get('departments_cities_departments');
            $cities = Cache::get('departments_cities_cities');
        }

        foreach($departments as $department){
            $department->department_name = mb_strtoupper($department->department_name);
        }

        foreach($cities as $city){
            $city->city_name = ucfirst(mb_strtolower($city->city_name));
            $city->department_name = mb_strtoupper($city->department_name);
        }

        return response()->json([
            'departments' => $departments,
            'cities' => $cities
        ]);
    }

    public function registerPurchase(Request $request){

        $validated = Validator::make($request->all(),[
            'subscription_plan_id' => ['required',Rule::exists('subscription_plans','id')],
            'years' => ['nullable','array'],
            'years.*' => ['nullable',Rule::exists('config_history_electoral','year')],
        ],[
            'subscription_plan_id.required' => 'El plan de suscripción es requerido',
            'subscription_plan_id.exists' => 'El plan de suscripción no existe',
            'years.*.exists' => 'El año no existe',
        ]);

        $user = Auth::user();

        $referenceSale = (string) Str::uuid7();
        $urlPayment = '';
        $paymentTotal = 0;

        $subscriptionPlan = SubscriptionPlan::find($request->subscription_plan_id);
        if(!$subscriptionPlan){
            $validated->errors()->add('customError', 'El plan de suscripción no existe');
            return redirect()->back()->withErrors($validated)->withInput();
        }

        if($subscriptionPlan->access_type == 'total_access'){
            $paymentTotal = $subscriptionPlan->price;
        }elseif($subscriptionPlan->access_type == 'conditional'){
            if($request->years && count($request->years) <= 0){
                $validated->errors()->add('customError', 'Debe asignar por lo menos un año electoral para poder continuar.');
                return redirect()->back()->withErrors($validated)->withInput();
            }
            if((!$request->electoral_categories_id || count($request->electoral_categories_id) <= 0) &&
            (!$request->departments_id || count($request->departments_id) <= 0) &&
            (!$request->cities_id || count($request->cities_id) <= 0) &&
            (!$request->candidates || count($request->candidates) <= 0)){
                $validated->errors()->add('customError', 'Debe asignar categorías electorales, departamentos, municipios o candidatos a su plan para poder continuar.');
                return redirect()->back()->withErrors($validated)->withInput();
            }
            
            $getConfigPurchase = (object)SubscriptionPlan::getConfigPurchase();
    
            if($request->electoral_categories_id && count($request->electoral_categories_id) > 0){
                $paymentTotal += $getConfigPurchase->priceElectoralCategorie * count($request->electoral_categories_id);
            }
    
            if($request->departments_id && count($request->departments_id) > 0){
                $paymentTotal += $getConfigPurchase->priceDepartment * count($request->departments_id);
            }
    
            if($request->cities_id && count($request->cities_id) > 0){
                $paymentTotal += $getConfigPurchase->priceCity * count($request->cities_id);
            }
    
            if($request->candidates && count($request->candidates) > 0){
                $paymentTotal += $getConfigPurchase->priceCandidate * count($request->candidates);
            }
        }else{
            $validated->errors()->add('customError', 'Ocurrió un error al procesar la transacción de pago. Por favor intente nuevamente.');
            return redirect()->back()->withErrors($validated)->withInput();
        }

        $transaction = Transaction::firstOrCreate([
            'reference_sale' => $referenceSale,
            'subscription_plan_id' => $request->subscription_plan_id,
            'user_id' => $user->id,
            'years' => $request->years,
            'electoral_categories_id' => ($request->electoral_categories_id) ? $request->electoral_categories_id : null,
            'departments_id' => ($request->departments_id) ? $request->departments_id : null,
            'cities_id' => ($request->cities_id) ? $request->cities_id : null,
            'candidates' => ($request->candidates) ? $request->candidates : null,
            'link_payment' => $urlPayment,
            'payment_total' => $paymentTotal
        ]);

        $dataPost = [
            'reference_sale' => $referenceSale,
            'value' => $paymentTotal,
        ];

        $processPayment = $this->ApiPayment->processPayment($dataPost);
        if($processPayment){
            
            return Inertia::location('https://www.google.com');

        }else{
            $validated->errors()->add('customError', 'Ocurrió un error al procesar la transacción de pago. Por favor intente nuevamente.');
            return redirect()->back()->withErrors($validated)->withInput();
        }
    }

    public function notifyPayment(Request $request){

        LogApiPayment::create([
            'reference_sale' => '',
            'payment_response' => json_encode($request->all()),
            'payment_status' => 0
        ]);

        
    }

    public function getPurchase(Request $request){

        $HistoryElectoralController = new HistoryElectoralController(validateSubscription: false);
        $subscriptionPlans = SubscriptionPlan::where('status', true)->get();
        return Inertia::render('guest/Index', [
            'configHistoryElectoral' => $HistoryElectoralController->configHistoryElectoral,
            'electoralCategories' => $HistoryElectoralController->electoralCategories,
            'subscriptionPlans' => $subscriptionPlans
        ]);
    }
}
