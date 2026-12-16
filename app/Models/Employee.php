<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    /** Pilihan jabatan, urut dari tertinggi. */
    public const JOB_TITLES = ['SD Manager', 'SD Supervisor', 'SD Coordinator', 'SD Staff'];

    protected $fillable = ['nrp', 'full_name', 'job_title', 'whatsapp', 'email', 'location_id', 'status'];

    public function location() { return $this->belongsTo(Location::class); }

    /** Nomor untuk tautan WhatsApp (awalan 0 diganti 62). */
    public function waNumber(): string
    {
        $d = preg_replace('/\D/', '', $this->whatsapp);

        return str_starts_with($d, '0') ? '62'.substr($d, 1) : $d;
    }
}
