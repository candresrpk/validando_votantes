<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Sqids\Sqids;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $guarded = ['id'];

    public function candidates(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value && count($value) > 0) ? $this->decryptCandidateDocuments($value) : null,
            get: fn ($value) => ($value) ? $this->encryptCandidateDocuments($value) : [],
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('Y-m-d H:i:s'),
        );
    }

    protected $appends = ['created_at_formatted'];

    public function createdAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->created_at)->diffForHumans(),
        );
    }

    public function encryptCandidateDocuments(?string $candidates)
    {
        $candidates = json_decode($candidates);
        if($candidates && count($candidates) > 0){
            foreach($candidates as $key => $candidate){
                $candidate = (object) $candidate;
                $candidates[$key]->candidate_code = $this->encryptCandidateDocument($candidate->candidate_code);
            }
        }
        return $candidates;
    }

    public function decryptCandidateDocuments(?array $candidates = [])
    {
        $sqids = new Sqids();
        if($candidates && count($candidates) > 0){
            foreach($candidates as $key => $candidate){
                $candidate = (object) $candidate;
                $candidates[$key]->candidate_code = $sqids->encode([$candidate->candidate_code]);
            }
        }
        return json_encode($candidates);
    }

    public function encryptCandidateDocument($candidateDocument){
        if(!$candidateDocument) return $candidateDocument;
        $sqids = new Sqids();
        return $sqids->encode([$candidateDocument]);
    }
}
