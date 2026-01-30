<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogVoter extends Model
{
    protected $table = 'log_voters';

    protected $guarded = ['id'];

    /**
     * Get the voter associated with the log.
     */
    public function voter()
    {
        return $this->belongsTo(Voter::class);
    }
}
