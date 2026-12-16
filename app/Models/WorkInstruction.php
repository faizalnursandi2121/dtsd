<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkInstruction extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    protected $casts = ['issued_on' => 'date'];

    public function steps() { return $this->hasMany(WiStep::class)->orderBy('position'); }
    public function attachments() { return $this->hasMany(WiAttachment::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    /** Nomor tampil: urutan di antara Work Instruction yang masih ada. */
    public function number(): int
    {
        return static::where('id', '<=', $this->id)->count();
    }
}
