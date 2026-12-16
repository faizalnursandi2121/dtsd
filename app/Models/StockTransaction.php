<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $guarded = [];
    protected $casts = ['trx_date' => 'date', 'voided_at' => 'datetime'];

    public function asset() { return $this->belongsTo(Asset::class)->withTrashed(); }
    public function location() { return $this->belongsTo(Location::class); }
    public function manager() { return $this->belongsTo(User::class, 'manager_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
