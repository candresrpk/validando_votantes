<?php

namespace App\Models;

use App\Traits\AppliesSubscriptionRestrictions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ConfigHistoryElectoral extends Model
{
    use AppliesSubscriptionRestrictions;

    protected $table = 'config_history_electoral';

    protected static function booted(): void
    {
        static::addGlobalScope('subscription', function (Builder $builder) {
            self::applyAccessFilters($builder,['years']);
        });
    }
}
