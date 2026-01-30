<?php

namespace App\Http\Middleware;

use App\Models\SubscriptionPlan;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $permissions = $request->user() ? $request->user()->getAllPermissions()->pluck('name') : [];

        $user = $request->user();
        if($user) $user->plan;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            // Add flash messages to Inertia shared data
            'messages' => flash()->render('array'),
            'auth' => [
                'user' => $user,
                'permissions' => $permissions,
                'isSuperAdmin' => $request->user() ? $request->user()->hasRole('admin') : false
            ],
            'ziggy' => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'configPurchase' => SubscriptionPlan::getConfigPurchase(),
            'recaptcha_site_key' => config('properties.integrations.recaptcha.site_key'),
            'csrf_token' => csrf_token(),
            'extra' => $request->session()->get('extra') ?? [], 
        ];
    }
}
