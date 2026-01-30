<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PotentialContact extends Model
{
    protected $table = 'potential_contacts';

    protected $guarded = [
        'id'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userChecked(): BelongsTo
    {
        return $this->belongsTo(User::class,'user_id_checked');
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime:Y-m-d H:i:s',
        ];
    }

    protected $appends = ['created_at_formatted','checked_at_formatted'];

    public function createdAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->created_at)->diffForHumans(),
        );
    }

    public function checkedAtFormatted(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->checked_at)->diffForHumans(),
        );
    }
}
