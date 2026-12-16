<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetPhoto extends Model
{
    protected $guarded = [];
    protected $casts = ['taken_on' => 'date'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
