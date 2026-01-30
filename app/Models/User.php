<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Traits\HasRoles;
use Sqids\Sqids;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'candidate_code',
        'candidate_anio',
        'candidate_name'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function plan()
    {
        return $this->belongsToMany(SubscriptionPlan::class)
        ->using(SubscriptionPlanUser::class)
        ->withPivot('candidates','start_date','expiration_date','years','electoral_categories_id','departments_id','cities_id','active','created_at','updated_at');
    }

    public function candidateDocument(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value) ? $this->decryptDocument($value) : null,
            get: fn ($value) => ($value) ? $this->encryptCandidateDocument($value) : null,
        );
    }

    public static function decryptDocument($candidateDocument){
        $sqids = new Sqids();
        return $sqids->decode($candidateDocument)[0];
    }

    public function encryptCandidateDocument($candidateDocument){
        if(!$candidateDocument) return $candidateDocument;
        $sqids = new Sqids();
        return $sqids->encode([$candidateDocument]);
    }

    public function leader()
    {
        return $this->hasOne(Voter::class)->where('profile', 'leader');
    }
}
