<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checklist extends Model
{
    protected $guarded = [];
    protected $casts = ['check_date' => 'date'];

    public function items() { return $this->hasMany(ChecklistItem::class)->orderBy('position'); }
    public function location() { return $this->belongsTo(Location::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function workInstruction() { return $this->belongsTo(WorkInstruction::class)->withTrashed(); }
}
