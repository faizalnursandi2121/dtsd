<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function subCategory() { return $this->belongsTo(SubCategory::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function photos() { return $this->hasMany(AssetPhoto::class)->orderByDesc('taken_on')->orderByDesc('id'); }
    public function manager() { return $this->belongsTo(User::class, 'manager_id'); }

    /** Admin hanya melihat asset yang ia kelola di wilayahnya. Super Admin melihat semua. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->isSuperAdmin()) {
            return $q;
        }

        return $q->where('manager_id', $u->id)
            ->whereIn('location_id', $u->allowedLocationIds());
    }

    public function label(): string
    {
        $t = $this->type && $this->type !== '-' ? ' '.$this->type : '';
        $sn = $this->serial_number ? ' (SN '.$this->serial_number.')' : '';

        return ($this->subCategory?->name ?? '').' · '.$this->brand.$t.$sn;
    }
}
