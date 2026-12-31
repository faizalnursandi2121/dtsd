<?php

namespace App\Models;

use App\Support\PmForms;
use Illuminate\Database\Eloquent\Model;

class PmReport extends Model
{
    protected $guarded = [];
    protected $casts = ['report_date' => 'date', 'form_data' => 'array', 'doc_data' => 'array', 'template_config' => 'array', 'finalized_at' => 'datetime'];

    public function location() { return $this->belongsTo(Location::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function finalizer() { return $this->belongsTo(User::class, 'finalized_by'); }
    public function schedule() { return $this->belongsTo(PmSchedule::class, 'pm_schedule_id'); }
    public function photos() { return $this->hasMany(PmReportPhoto::class); }

    public function template() { return $this->belongsTo(PmTemplate::class, 'pm_template_id'); }

    /** Konfigurasi template yang dipakai laporan ini (salinan saat dibuat); null = form standar lengkap. */
    public function cfg(): ?array { return $this->template_config ?: null; }

    public function isFinal(): bool { return $this->status === 'Final'; }

    /** Nama form (kunci PmForms) untuk dokumen "form" atau "dok". */
    public function formKey(string $doc): string
    {
        return PmForms::DOCS[$this->type][$doc === 'dok' ? 1 : 0];
    }

    public function dataFor(string $doc): array
    {
        return ($doc === 'dok' ? $this->doc_data : $this->form_data) ?? [];
    }

    public function typeLabel(): string { return $this->type === 'harian' ? 'PM Harian' : 'PM Bulanan'; }

    public function periodLabel(): string
    {
        return $this->type === 'harian' ? $this->report_date->format('d/m/Y') : $this->report_date->translatedFormat('F Y');
    }

    /** Boleh diubah: Admin yang mengelola lokasi ini, selama masih Draft. Super Admin hanya melihat. */
    public function editableBy(User $u): bool
    {
        return ! $u->isSuperAdmin() && ! $this->isFinal() && $u->canUseLocation((int) $this->location_id);
    }

    public function visibleTo(User $u): bool
    {
        return $u->isSuperAdmin() || $u->canUseLocation((int) $this->location_id);
    }
}
