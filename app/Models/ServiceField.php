<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceField extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function type() { return $this->belongsTo(ServiceType::class, 'service_type_id'); }

    /** Pilihan untuk tipe select (satu per baris). */
    public function optionList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->options))));
    }
}
