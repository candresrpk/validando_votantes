<?php

namespace App\Rules\Voters;

use App\Models\Voter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CreateGuestVoterRule implements ValidationRule
{
    private $hashedVoterId;
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct($hashedVoterId)
    {
        $this->hashedVoterId = $hashedVoterId;
    }
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $resolveHashedRouteBinding = Voter::validateHashedRouteBinding($this->hashedVoterId);
        if(!$resolveHashedRouteBinding) {
            $fail('No existe un votante con el identificador proporcionado.');
            return;
        }
    }
}
