<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Electoral\HistoryElectoralController;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function plan(Request $request): Response
    {
        $HistoryElectoralController = new HistoryElectoralController();
        $subscriptionPlans = SubscriptionPlan::where('status', true)->get();
        return Inertia::render('settings/Plan',[
            'configHistoryElectoral' => $HistoryElectoralController->configHistoryElectoral,
            'electoralCategories' => $HistoryElectoralController->electoralCategories,
            'subscriptionPlans' => $subscriptionPlans
        ]);
    }

    public function purchaseHistory(Request $request){

        $user = Auth::user();
        $transactions = Transaction::join('subscription_plans', 'subscription_plans.id', '=', 'transactions.subscription_plan_id')
        ->where('transactions.user_id', $user->id)
        ->select('transactions.id','transactions.created_at','transactions.payment_total','transactions.link_payment','transactions.payment_id','transactions.payment_status','transactions.status','subscription_plans.name as plan_name')
        ->paginate(25)
        ->withQueryString();

        return Inertia::render('settings/PurchaseHistory',[
            'transactions' => $transactions,
        ]);
    }
}
