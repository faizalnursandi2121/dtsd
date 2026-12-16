<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmReschedule extends Model
{
    protected $guarded = [];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date'];

    public function user() { return $this->belongsTo(User::class); }
}
