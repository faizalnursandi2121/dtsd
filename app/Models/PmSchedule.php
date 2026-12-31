<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmSchedule extends Model
{
    protected $guarded = [];
    protected $casts = ['scheduled_date' => 'date', 'planned_date' => 'date', 'realized_date' => 'date', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function location() { return $this->belongsTo(Location::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function technicians() { return $this->belongsToMany(User::class, 'pm_schedule_technicians', 'pm_schedule_id', 'user_id')->withPivot('seen_at')->orderBy('users.name'); }
    public function submitter() { return $this->belongsTo(User::class, 'submitted_by'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function pmReport() { return $this->hasOne(PmReport::class, 'pm_schedule_id'); }
    public function reschedules() { return $this->hasMany(PmReschedule::class)->orderBy('id'); }

    /** Masih terbuka: belum selesai (selesai otomatis saat Form PM Bulanan difinalisasi) dan belum dibatalkan. */
    public function isOpen(): bool { return in_array($this->status, ['Terjadwal', 'Pending', 'Ditolak'], true); }

    public function isAwaiting(): bool { return $this->status === 'Menunggu Approval'; }

    public function isLate(): bool { return $this->status === 'Terjadwal' && $this->planned_date->lt(today()); }

    public function label(): string
    {
        if ($this->isLate()) {
            return 'Terlambat';
        }

        return match ($this->status) { 'Selesai' => 'Terlaksana', 'Ditolak' => 'Perlu Revisi', default => $this->status };
    }

    public function hasTechnician(User $u): bool
    {
        return $this->technicians->contains('id', $u->id);
    }

    /** Aksi teknisi (jadwalkan ulang, pending, kirim laporan): hanya teknisi yang ditugaskan dan masih mengelola lokasinya. */
    public function actionableBy(User $u): bool
    {
        return ! $u->isSuperAdmin() && $this->hasTechnician($u) && $u->canUseLocation((int) $this->location_id);
    }
}
