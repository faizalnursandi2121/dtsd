<?php

namespace App\Models;

use App\Support\PmForms;
use Illuminate\Database\Eloquent\Model;

class PmTemplate extends Model
{
    protected $guarded = [];
    protected $casts = ['config' => 'array', 'is_active' => 'boolean'];

    public function locations() { return $this->belongsToMany(Location::class, 'pm_template_locations', 'pm_template_id', 'location_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    /** Pasangan form: [form utama, dokumentasi]. */
    public function forms(): array { return PmForms::DOCS[$this->type]; }

    /** Template tanpa pembatasan pelanggan berlaku untuk semua pelanggan. */
    public function appliesTo(int $locationId): bool
    {
        $ids = $this->relationLoaded('locations') ? $this->locations->pluck('id') : $this->locations()->pluck('locations.id');

        return $ids->isEmpty() || $ids->contains($locationId);
    }

    /** Template aktif bertipe $type yang boleh dipilih Admin untuk pelanggan tersebut. */
    public static function available(string $type, int $locationId)
    {
        return static::with('locations')->where('type', $type)->where('is_active', true)->orderBy('name')->get()
            ->filter(fn ($t) => $t->appliesTo($locationId))->values();
    }

    public function hiddenCount(): int
    {
        return collect($this->config['hide'] ?? [])->flatten()->count();
    }

    public function extraCount(): int
    {
        return collect($this->config['extra'] ?? [])->flatten()->count();
    }
}
