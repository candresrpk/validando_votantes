<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Traits\AppliesSubscriptionRestrictions;

class ElectoralCategorie extends Model
{
    use AppliesSubscriptionRestrictions;

    protected $table = 'electoral_categories';

    protected static function booted(): void
    {
        static::addGlobalScope('subscription', function (Builder $builder) {
            self::applyAccessFilters($builder,['categories']);
        });
    }

    public function resolveChildRouteBinding($childType, $value, $field)
    {
        return Department::where('code',$value)->firstOrFail();
    }
}
