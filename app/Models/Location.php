<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pelanggan (tabel locations dipertahankan agar relasi aset, survei, checklist, PM tetap terhubung). */
class Location extends Model
{
    protected $fillable = ['region_id', 'name', 'address', 'is_active', 'pm_interval_months'];
    protected $casts = ['is_active' => 'boolean'];

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function contacts() { return $this->hasMany(CustomerContact::class)->orderBy('id'); }
    public function services() { return $this->hasMany(CustomerService::class)->orderBy('id'); }
}
