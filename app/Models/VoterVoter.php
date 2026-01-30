<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoterVoter extends Model
{
    protected $table = 'voter_voter';

    protected $guarded = ['id'];

    public function voterParent()
    {
        return $this->belongsTo(Voter::class, 'voter_id_parent');
    }
}
