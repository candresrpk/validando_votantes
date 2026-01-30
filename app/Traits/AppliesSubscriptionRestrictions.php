<?php

namespace App\Traits;

use App\Models\SubscriptionPlanUser;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;

trait AppliesSubscriptionRestrictions
{
    public static function applyAccessFilters(mixed $builder,?array $filters = null){
        $user = null;
        if(Auth::check()){
            $user = Auth::user();
        }
        if(!$user) return $builder;
        if($user->hasRole('admin')) return $builder;
        if(count($user->plan) <= 0){
            $builder->whereRaw("1=0");
            return $builder;
        }
        $access = $user->plan[0];
        if(!empty($access->pivot->start_date) && date('Y-m-d H:i:s') < $access->pivot->start_date){
            $builder->whereRaw('0=1');
        }
        if(!empty($access->pivot->expiration_date) && date('Y-m-d H:i:s') > $access->pivot->expiration_date){
            $builder->whereRaw('0=1');
        }
        if($access->access_type == 'total_access') return $builder;
        if(in_array('years',$filters ?? [])){
            if(!empty($access->pivot->years) && count($access->pivot->years) > 0){
                $builder->whereIn('year',$access->pivot->years);
            }
        }
        if(in_array('categories',$filters ?? ['categories'])){
            if(!empty($access->pivot->electoral_categories_id) && count($access->pivot->electoral_categories_id) > 0){
                $builder->whereIn('electoral_categories.id',$access->pivot->electoral_categories_id);
            }
        }
        if(in_array('departments',$filters ?? ['departments'])){
            if(!empty($access->pivot->departments_id) && count($access->pivot->departments_id) > 0){
                $builder->whereIn('departments.id',$access->pivot->departments_id);
            }
        }
        if(in_array('cities',$filters ?? ['cities'])){
            if(!empty($access->pivot->cities_id) && count($access->pivot->cities_id) > 0){
                $builder->whereIn('cities.id',$access->pivot->cities_id);
            }
        }
        if(in_array('candidates',$filters ?? ['candidates'])){
            if(!empty($access->pivot->candidates) && count($access->pivot->candidates) > 0){
                $ids = [];
                foreach($access->pivot->candidates as $candidate){
                    $candidate = (object) $candidate;
                    if(!is_numeric($candidate->candidate_code)){
                        $ids[] = SubscriptionPlanUser::decryptDocument($candidate->candidate_code);
                    }
                }
                if(count($ids) > 0) $builder->whereIn('candidate_code',$ids);
            }
        }
        return $builder;
    }
}
