<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyFile extends Model
{
    protected $guarded = [];

    public function survey() { return $this->belongsTo(Survey::class); }

    public function previewable(): bool
    {
        return in_array($this->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true);
    }

    public function sizeLabel(): string
    {
        $b = $this->size_bytes;

        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : max(1, (int) round($b / 1024)).' KB';
    }
}
