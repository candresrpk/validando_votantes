<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Crypt;
use Sqids\Sqids;

class SubscriptionPlanUser extends Pivot
{
    protected $table = 'subscription_plan_user';

    protected $guarded = [
        'id'
    ];

    public function candidates(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value && count($value) > 0) ? $this->decryptCandidateDocuments($value) : null,
            get: fn ($value) => ($value) ? $this->encryptCandidateDocuments($value) : [],
        );
    }

    public function startDate(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value) ? date('Y-m-d 00:00:00', strtotime($value)) : null,
            get: fn ($value) => ($value) ? date('Y-m-d H:i:s', strtotime($value)) : null,
        );
    }

    public function expirationDate(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value) ? date('Y-m-d 23:59:59', strtotime($value)) : null,
            get: fn ($value) => ($value) ? date('Y-m-d H:i:s', strtotime($value)) : null,
        );
    }

    public function years(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => implode(',', $value),
            get: fn ($value) => ($value) ? explode(',', $value) : [],
        );
    }

    public function electoralCategoriesId(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value) ? implode(',', $value) : null,
            get: fn ($value) => ($value) ? array_map('intval',explode(',', $value)): [],
        );
    }

    public function departmentsId(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value) ? implode(',', $value) : null,
            get: fn ($value) => ($value) ? array_map('intval',explode(',', $value)) : [],
        );
    }

    public function citiesId(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value) ? implode(',', $value) : null,
            get: fn ($value) => ($value) ? array_map('intval',explode(',', $value)) : [],
        );
    }

    public function encryptCandidateDocuments(?string $candidates)
    {
        $sqids = new Sqids();
        $candidates = json_decode($candidates);
        if($candidates && count($candidates) > 0){
            foreach($candidates as $key => $candidate){
                $candidate = (object) $candidate;
                if(is_numeric($candidate->candidate_code)){
                    $candidates[$key]->candidate_code = $sqids->encode([$candidate->candidate_code]);
                }
            }
        }
        return $candidates;
    }

    public static function decryptDocument($candidateDocument){
        $sqids = new Sqids();
        return $sqids->decode($candidateDocument)[0];
    }

    public static function encryptCandidateDocument($candidateDocument){
        if(!$candidateDocument) return $candidateDocument;
        $sqids = new Sqids();
        return $sqids->encode([$candidateDocument]);
    }

    public function decryptCandidateDocuments(?array $candidates = []){
        $sqids = new Sqids();
        if($candidates && count($candidates) > 0){
            foreach($candidates as $key => $candidate){
                $candidate = (object) $candidate;
                $candidates[$key]['candidate_code'] = $sqids->decode($candidate->candidate_code)[0];
            }
        }
        return json_encode($candidates);
    }
}   
