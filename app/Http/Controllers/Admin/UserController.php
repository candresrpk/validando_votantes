<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Electoral\HistoryElectoralController;
use App\Models\ConfigHistoryElectoral;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanUser;
use App\Models\User;
use App\Services\HistoryElectoralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request){
        $search = $request->query('search');
        $users = User::query()
        ->when($search, fn ($query) => $query->where('name','ilike',"%{$search}%"))
        ->paginate(5)
        ->withQueryString();
        return Inertia::render('admin/users/Index',[
            'users' => $users,
            'filters' => $request->only(['search'])
        ]);
    }

    public function create(Request $request){
        $roles = Role::all();
        $HistoryElectoralController = new HistoryElectoralController();
        $candidates = $HistoryElectoralController->searchCandidates($request);

        $subscriptionPlans = SubscriptionPlan::where('status', true)->get();
        
        return Inertia::render('admin/users/Create',[
            'roles' => $roles,
            'configHistoryElectoral' => $HistoryElectoralController->configHistoryElectoral,
            'candidates' => $candidates,
            'electoralCategories' => $HistoryElectoralController->electoralCategories,
            'subscriptionPlans' => $subscriptionPlans
        ]);
    }

    public function store(Request $request){
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required',Rule::exists('roles','name')],
            'candidate_code' => ['nullable','string','max:255'],
            'candidate_anio' => ['nullable','date_format:Y'],
            'candidate_name' => ['nullable','string','max:255'],
            'subscription_plan_id' => ['required',Rule::exists('subscription_plans','id')],
            'years' => ['nullable','array'],
            'years.*' => ['nullable',Rule::exists('config_history_electoral','year')],
            'start_date' => ['nullable','date_format:Y-m-d'],
            'expiration_date' => ['nullable','date_format:Y-m-d'],
        ]);

        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->candidate_code = $request->candidate_code;
        $user->candidate_anio = $request->candidate_anio;
        $user->candidate_name = $request->candidate_name;
        $user->save();
        $user->assignRole($request->role);

        $plan = SubscriptionPlan::find($request->subscription_plan_id);
        if($plan->access_type == 'free' && $request->candidate_code){
            $request->merge(['candidates' => [
                ['candidate_code' => $user->candidate_code,'candidate_name' => $user->candidate_name]
            ]]);
        }

        SubscriptionPlanUser::updateOrCreate(['user_id' => $user->id],[
            'subscription_plan_id' => $request->subscription_plan_id,
            'user_id' => $user->id,
            'years' => $request->years,
            'electoral_categories_id' => ($request->electoral_categories_id) ? $request->electoral_categories_id : null,
            'departments_id' => ($request->departments_id) ? $request->departments_id : null,
            'cities_id' => ($request->cities_id) ? $request->cities_id : null,
            'candidates' => ($request->candidates) ? $request->candidates : null,
            'active' => true,//($request->active) ? true : false,
            'start_date' => ($request->start_date) ? $request->start_date : null,
            'expiration_date' => ($request->expiration_date) ? $request->expiration_date : null
        ]);

        return to_route('admin.users.index');
    }

    public function edit(Request $request,User $user){
        
        $HistoryElectoralController = new HistoryElectoralController();
        $user->getRoleNames();
        $user->plan;
        $roles = Role::all();
        $candidates = $HistoryElectoralController->searchCandidates($request);

        $subscriptionPlans = SubscriptionPlan::where('status', true)->get();
        return Inertia::render('admin/users/Edit',[
            'roles' => $roles,
            'user' => $user,
            'configHistoryElectoral' => $HistoryElectoralController->configHistoryElectoral,
            'candidates' => $candidates,
            'electoralCategories' => $HistoryElectoralController->electoralCategories,
            'subscriptionPlans' => $subscriptionPlans
        ]);
    }

    public function update(Request $request, User $user){
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required','string','lowercase','email',
                'max:255',Rule::unique('users')->ignore($user->id)
            ],
            'password' => ['nullable','confirmed', Rules\Password::defaults()],
            'role' => ['required',Rule::exists('roles','name')],
            'candidate_code' => ['nullable','string','max:255'],
            'candidate_anio' => ['nullable','date_format:Y'],
            'candidate_name' => ['nullable','string','max:255'],
        ]);
        $user->name = $request->name;
        $user->email = $request->email;
        $user->candidate_code = $request->candidate_code;
        $user->candidate_anio = $request->candidate_anio;
        $user->candidate_name = $request->candidate_name;
        if($request->password){
            $user->password = Hash::make($request->password);
        }
        $user->syncRoles([$request->role]);
        $user->save();

        SubscriptionPlanUser::updateOrCreate(['user_id' => $user->id],[
            'subscription_plan_id' => $request->subscription_plan_id,
            'user_id' => $user->id,
            'years' => $request->years,
            'electoral_categories_id' => ($request->electoral_categories_id) ? $request->electoral_categories_id : null,
            'departments_id' => ($request->departments_id) ? $request->departments_id : null,
            'cities_id' => ($request->cities_id) ? $request->cities_id : null,
            'candidates' => ($request->candidates) ? $request->candidates : null,
            'active' => true,//($request->active) ? true : false,
            'start_date' => ($request->start_date) ? $request->start_date : null,
            'expiration_date' => ($request->expiration_date) ? $request->expiration_date : null
        ]);

        return to_route('admin.users.index');
    }

    public function destroy(User $user){
        SubscriptionPlanUser::where('user_id',$user->id)->delete();
        $user->delete();
    }
}
