<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasHashedRoutes;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Models\Scopes\VoterUserCreatedScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Support\Facades\Auth;

#[ScopedBy([VoterUserCreatedScope::class])]
class Voter extends Model
{
    use HasHashedRoutes;
    protected $table = 'voters';

    protected $guarded = ['id'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($voter) {
            if (!Auth::check()) {
                return;
            }
            
            $user = Auth::user();
            $user_id = null;
            
            if ($user->hasRole('admin')) {
                $user_id = $user->id;
            } else {
                $voterParent = self::where('user_id', $user->id)->select('user_id_created')->first();
                if ($voterParent && $voterParent->user_id_created) {
                    $user_id = $voterParent->user_id_created;
                }else{
                    $user_id = $user->id;
                }
            }
            
            // Validar que $user_id tiene un valor válido
            if (empty($user_id) || is_null($user_id)) {
                throw new \Exception('No se pudo determinar el ID del usuario creador. Verifique la configuración del usuario.');
            }
            
            $voter->user_id_created = $user_id;
        });
    }

    public function voters()
    {
        return $this->belongsToMany(Voter::class, 'voter_voter', 'voter_id_parent', 'voter_id_child')
            ->withTimestamps();
    }

    public function friends()
    {
        return $this->voters()->where('profile', 'friend');
    }

    public function leaders()
    {
        return $this->voters()->wherePivot('profile', 'leader');
    }

    public function dynamizers()
    {
        return $this->voters()->wherePivot('profile', 'dynamizer');
    }

    public function addFriend(Voter $friend)
    {
        return $this->voters()->attach($friend->id);
    }

    public function addLeader(Voter $leader)
    {
        return $this->voters()->attach($leader->id);
    }

    public function addDynamizer(Voter $dynamizer)
    {
        return $this->voters()->attach($dynamizer->id);
    }

    public function removeFriend(Voter $friend)
    {
        return $this->voters()->detach($friend->id);
    }

    public function removeLeader(Voter $leader)
    {
        return $this->voters()->detach($leader->id);
    }

    public function removeDynamizer(Voter $dynamizer)
    {
        return $this->voters()->detach($dynamizer->id);
    }

    public function place()
    {
        return $this->belongsTo(Place::class);
    }

    public function scopeSearch($query, $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('first_name', 'ilike', '%' . $searchTerm . '%')
              ->orWhere('last_name', 'ilike', '%' . $searchTerm . '%')
              ->orWhere('document', 'ilike', '%' . $searchTerm . '%')
              ->orWhere('phone', 'ilike', '%' . $searchTerm . '%');
        });
    }

    public function scopeSort($query, $sortField, $sortOrder = 'asc')
    {
        return $query->orderBy($sortField, $sortOrder);
    }

    protected $appends = ['register_url','gender_name', 'profile_name','created_at_formatted', 'updated_at_formatted'];

    public function registerUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->id ? self::getUrlHashedVoter() : null,
        );
    }

    public function genderName(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->gender) {
                'F' => 'Femenino',
                'M' => 'Masculino',
                default => 'Otro',
            },
        );
    }

    public function profileName(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->profile) {
                'friend' => 'Amigo',
                'leader' => 'Líder',
                'dynamizer' => 'Dinamizador',
                default => 'No especificado',
            },
        );
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('Y-m-d H:i:s'),
        );
    }

    public function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('Y-m-d H:i:s'),
        );
    }

    public function createdAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->created_at)->diffForHumans(),
        );
    }

    public function updatedAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->updated_at)->diffForHumans(),
        );
    }

    public function scopeIsFriend($query = null)
    {
        $self = isset($query) ? $query : $this;
        return $self->where('profile', 'friend');
    }

    public function scopeIsLeader($query = null)
    {
        $self = isset($query) ? $query : $this;
        return $self->where('profile', 'leader');
    }

    public function scopeIsDynamizer($query = null)
    {
        $self = isset($query) ? $query : $this;
        return $self->where('profile', 'dynamizer');
    }

    public function scopeCompletedNumberOfFriends()
    {
        return $this->has('friends', '>', 15);
    }

    public function scopeOnlyAssociateVoters($query,$voterParentId)
    {
        if(!$voterParentId){
            return $query;
        }
        return $query->join('voter_voter', function ($join) use ($voterParentId) {
            $join->on('voter_voter.voter_id_child', '=', 'voters.id')
                ->where('voter_voter.voter_id_parent', '=', $voterParentId);
        });
    }

    public static function createAuthUser(self $voter): User
    {
        $user = User::create([
            'name' => $voter->first_name . ' ' . $voter->last_name,
            'email' => $voter->email,
            'password' => bcrypt($voter->document),
        ]);

        $user->assignRole('leader');

        $voter->user_id = $user->id;
        $voter->save();

        return $user;
    }
}
