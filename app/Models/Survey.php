<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = [];
    protected $casts = ['survey_date' => 'date'];

    public function location() { return $this->belongsTo(Location::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function files() { return $this->hasMany(SurveyFile::class)->orderBy('id'); }

    /** Super Admin mengelola semua laporan; Admin hanya laporan yang ia unggah sendiri. */
    public function manageableBy(User $u): bool
    {
        return $u->isSuperAdmin() || (int) $this->uploaded_by === (int) $u->id;
    }
}
