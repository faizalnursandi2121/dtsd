<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmReportPhoto extends Model
{
    protected $guarded = [];

    public function report() { return $this->belongsTo(PmReport::class, 'pm_report_id'); }
}
