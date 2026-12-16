<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetRequest extends Model
{
    protected $fillable = ['user_id', 'status', 'handled_by', 'handled_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
