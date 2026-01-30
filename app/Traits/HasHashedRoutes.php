<?php

namespace App\Traits;

use App\Models\Scopes\VoterUserCreatedScope;
use Hashids\Hashids;

trait HasHashedRoutes
{
    public function getRouteKey()
    {
        return (new Hashids(config('app.key'), 6))->encode($this->id);
    }
    
    public static function resolveHashedRouteBinding($value)
    {
        $decoded = (new Hashids(config('app.key'), 6))->decode($value);
        if($decoded){
            $find = static::withoutGlobalScope(VoterUserCreatedScope::class)->findOrFail($decoded[0]);
            if($find->exists()) return $value;
        }
        abort(404);
    }

    public static function validateHashedRouteBinding($value)
    {
        $decoded = (new Hashids(config('app.key'), 6))->decode($value);
        return $decoded ? static::withoutGlobalScope(VoterUserCreatedScope::class)->findOrFail($decoded[0])->exists() : null;
    }

    public static function getRegisterHashedRouteBinding($value)
    {
        $decoded = (new Hashids(config('app.key'), 6))->decode($value);
        return $decoded ? static::withoutGlobalScope(VoterUserCreatedScope::class)->findOrFail($decoded[0]) : null;
    }

    public function getUrlHashedVoter()
    {
        return route('voters.register', [$this->getRouteKey()]);
    }
}
