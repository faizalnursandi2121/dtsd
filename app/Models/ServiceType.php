<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceType extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function fields() { return $this->hasMany(ServiceField::class)->orderBy('sort_order')->orderBy('id'); }
}
