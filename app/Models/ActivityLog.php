<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    /** Catat aktivitas. region_id dipakai untuk membatasi log yang dilihat Admin. */
    public static function record(string $action, string $subjectType, ?int $subjectId, string $description,
        ?int $regionId = null, ?array $old = null, ?array $new = null): void
    {
        $user = Auth::user();
        static::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Sistem',
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => mb_substr($description, 0, 500),
            'region_id' => $regionId ?? $user?->region_id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
