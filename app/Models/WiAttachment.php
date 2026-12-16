<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WiAttachment extends Model
{
    protected $guarded = [];

    public function workInstruction() { return $this->belongsTo(WorkInstruction::class)->withTrashed(); }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
