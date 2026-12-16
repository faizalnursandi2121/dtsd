<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'region_id', 'is_active', 'must_change_password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function locations()
    {
        return $this->belongsToMany(Location::class, 'user_locations');
    }

    private ?array $locationIdCache = null;

    /** Daftar id lokasi yang boleh dikelola. null berarti semua lokasi (Super Admin). */
    public function allowedLocationIds(): ?array
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        return $this->locationIdCache ??= $this->locations()->where('locations.region_id', $this->region_id)->pluck('locations.id')->map(fn ($x) => (int) $x)->all();
    }

    public function canUseLocation(int $locationId): bool
    {
        $ids = $this->allowedLocationIds();

        return $ids === null || in_array($locationId, $ids, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function roleLabel(): string
    {
        return $this->isSuperAdmin() ? 'Super Admin' : 'Admin';
    }
}
