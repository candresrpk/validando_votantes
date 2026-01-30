<?php

namespace App\Models\Scopes;

use App\Models\Voter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class VoterUserCreatedScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (!Auth::check()) {
            return;
        }
        
        $user = Auth::user();
        $user_id = null;
        
        if ($user->hasRole('admin')) {
            $user_id = $user->id;
        } else {
            // Ejecutar la consulta SIN el scope global para evitar recursión
            $voterParent = Voter::withoutGlobalScope(static::class)
                ->where('user_id', $user->id)
                ->select('user_id_created')
                ->first();
                
            if ($voterParent && $voterParent->user_id_created) {
                $user_id = $voterParent->user_id_created;
            } else {
                $user_id = $user->id;
            }
        }
        
        if (empty($user_id) || is_null($user_id)) {
            throw new \Exception('No se pudo determinar el ID del usuario creador.');
        }
        
        $builder->where('user_id_created', $user_id);
    }
}
