<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerService extends Model
{
    protected $guarded = [];
    protected $casts = ['details' => 'array'];

    public function type() { return $this->belongsTo(ServiceType::class, 'service_type_id'); }
}
