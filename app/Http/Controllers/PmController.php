<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\PmReschedule;
use App\Models\PmSchedule;
use App\Models\Region;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PmController extends Controller
{
    private function visibleLocations(User $u)
    {
        return Location::with('region')->where('is_active', true)
            ->when(! $u->isSuperAdmin(), fn ($q) => $q->whereIn('id', $u->allowedLocationIds()))
            ->orderBy('region_id')->orderBy('name')->get();
    }

    /** Awal dan akhir periode kuota berjalan: bulan kalender (1) atau kuartal kalender (3). */
    private function period(int $interval, ?Carbon $ref = null): array
    {
        $n = $ref ?? now();

        return $interval === 3 ? [$n->copy()->startOfQuarter()->startOfDay(), $n->copy()->endOfQuarter()] : [$n->copy()->startOfMonth()->startOfDay(), $n->copy()->endOfMonth()];
    }

    /** Halaman Kuota PM: status Sudah/Belum pada periode berjalan per lokasi. */
    public function quota(Request $request)
    {
        $d = $this->quotaData($request);

        return view('pm.quota', ['rows' => $d['rows'], 'regions' => Region::orderBy('name')->pluck('name', 'id')->all(), 'total' => $d['total'], 'ref' => $d['ref']]);
    }

    private function quotaData(Request $request): array
    {
        $u = $request->user();
        // Hanya pelanggan yang kuota PM-nya diisi di Data Pelanggan.
        $locs = $this->visibleLocations($u)->filter(fn ($l) => $l->pm_interval_months)
            ->when($request->filled('region_id'), fn ($c) => $c->where('region_id', (int) $request->query('region_id')))
            ->when(in_array($request->query('kuota'), ['1', '3'], true), fn ($c) => $c->where('pm_interval_months', (int) $request->query('kuota')))->values();
        // Periode acuan: bulan terpilih (kuota 1 bulan = bulan itu; kuota 3 bulan = kuartal kalender yang memuat bulan itu)
        $ref = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01')->startOfDay() : now();
        $locIds = $locs->pluck('id')->all();
        $all = PmSchedule::whereIn('location_id', $locIds)->where('status', '!=', 'Dibatalkan')->get()->groupBy('location_id');
        $rows = $locs->map(function ($l) use ($all, $ref) {
            $r = ['loc' => $l, 'interval' => $l->pm_interval_months, 'sudah' => null, 'realized' => null, 'period' => null, 'open' => null];
            if (! $l->pm_interval_months) {
                return $r;
            }
            [$s, $e] = $this->period((int) $l->pm_interval_months, $ref);
            $list = $all[$l->id] ?? collect();
            $done = $list->filter(fn ($x) => $x->status === 'Selesai' && $x->realized_date->between($s, $e))->sortByDesc('realized_date')->first();
            $r['period'] = $s->format('d/m').' – '.$e->format('d/m/Y');
            $r['sudah'] = (bool) $done;
            $r['realized'] = $done?->realized_date;
            $r['open'] = $list->filter(fn ($x) => $x->isOpen() || $x->isAwaiting())->sortBy('planned_date')->first();

            return $r;
        });
        $st = $request->query('status');
        if ($st === 'Sudah') { $rows = $rows->filter(fn ($r) => $r['sudah'] === true); }
        if ($st === 'Belum') { $rows = $rows->filter(fn ($r) => $r['sudah'] === false); }

        return ['rows' => $rows->values(), 'total' => $locs->count(), 'ref' => $ref];
    }

    public function quotaExport(Request $request)
    {
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        $d = $this->quotaData($request);
        $rows = $d['rows']->map(fn ($r) => [$r['loc']->name, $r['loc']->region?->name, $r['interval'].' bulan sekali', $r['period'], $r['sudah'] ? 'Sudah' : 'Belum', $r['realized']?->format('d/m/Y') ?? '-'])->all();
        ActivityLog::record('ekspor', 'Kuota PM', null, 'Ekspor Kuota PM ('.strtoupper($fmt).')');

        return \App\Services\ExportHelper::respond($fmt, 'Kuota PM - '.$d['ref']->translatedFormat('F Y'), [[
            'title' => 'Kuota PM', 'headings' => ['Pelanggan', 'Wilayah', 'Kuota PM', 'Periode', 'Status', 'Tanggal Realisasi'], 'rows' => $rows,
        ]], 'kuota-pm');
    }

    private function scheduleQuery(Request $request)
    {
        $u = $request->user();
        $locs = $this->visibleLocations($u);
        $locIds = $locs->pluck('id')->all();

        $st = $request->query('status');
        $q = PmSchedule::with('location.region', 'technicians', 'submitter', 'reviewer')
            ->when(! $u->isSuperAdmin(), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', $u->id))->whereIn('location_id', $locIds)) // teknisi hanya melihat jadwalnya sendiri
            ->when($request->filled('location_id'), fn ($x) => $x->where('location_id', (int) $request->query('location_id')))
            ->when($request->filled('assigned_to'), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', (int) $request->query('assigned_to'))))
            ->when($request->filled('mine'), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', $u->id)))
            ->when($request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')), fn ($x) => $x->whereRaw("DATE_FORMAT(planned_date, '%Y-%m') = ?", [$request->query('bulan')]))
            ->when($st === 'Terlambat', fn ($x) => $x->where('status', 'Terjadwal')->whereDate('planned_date', '<', today()))
            ->when(in_array($st, ['Terjadwal', 'Pending', 'Menunggu Approval', 'Ditolak', 'Selesai', 'Dibatalkan'], true), fn ($x) => $x->where('status', $st))
            ->orderByRaw("FIELD(status, 'Menunggu Approval', 'Terjadwal', 'Ditolak', 'Pending', 'Selesai', 'Dibatalkan')")->orderBy('planned_date')->orderBy('id');

        return $q;
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $locs = $this->visibleLocations($u);
        DB::table('pm_schedule_technicians')->where('user_id', $u->id)->whereNull('seen_at')->update(['seen_at' => now()]); // jadwal baru dianggap sudah dibaca
        $q = $this->scheduleQuery($request);

        return view('pm.index', [
            'rows' => $q->paginate(15)->withQueryString(),
            'locations' => $locs,
            'admins' => User::where('role', 'admin')->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }


    public function export(Request $request)
    {
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        $rows = $this->scheduleQuery($request)->get()->map(fn ($p) => [
            $p->location->name, $p->location->region?->name, $p->technicians->pluck('name')->implode(', '),
            $p->scheduled_date?->format('d/m/Y'), $p->planned_date?->format('d/m/Y'), $p->realized_date?->format('d/m/Y') ?? '-',
            $p->status === 'Selesai' ? 'Terlaksana' : ($p->status === 'Ditolak' ? 'Perlu Revisi' : $p->status), (int) $p->reschedule_count,
        ])->all();
        ActivityLog::record('ekspor', 'Jadwal PM', null, 'Ekspor Jadwal PM ('.strtoupper($fmt).')');

        return \App\Services\ExportHelper::respond($fmt, 'Jadwal Preventive Maintenance', [[
            'title' => 'Jadwal PM', 'headings' => ['Pelanggan', 'Wilayah', 'Teknisi', 'Tanggal Awal', 'Tanggal PM', 'Tanggal Realisasi', 'Status', 'Reschedule'], 'rows' => $rows,
        ]], 'jadwal-pm');
    }

    private function adminMap()
    {
        return User::where('role', 'admin')->where('is_active', true)->orderBy('name')->get()
            ->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'locs' => $a->allowedLocationIds()])->values();
    }

    public function create(Request $request)
    {
        return view('pm.form', ['pm' => null, 'locations' => $this->visibleLocations($request->user()), 'admins' => $this->adminMap(), 'loc' => (int) $request->query('location_id')]);
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'location_id' => 'required|integer|exists:locations,id',
            'technicians' => 'required|array|min:1|max:10',
            'technicians.*' => 'integer|distinct|exists:users,id',
            'scheduled_date' => 'required|date',
            'notes' => 'nullable|string|max:2000',
        ], [], ['location_id' => 'lokasi', 'technicians' => 'teknisi', 'scheduled_date' => 'tanggal PM']);
        $ids = array_map('intval', $d['technicians']);
        $ok = User::where('role', 'admin')->where('is_active', true)->whereIn('id', $ids)->get()->filter(fn ($a) => $a->canUseLocation((int) $d['location_id']));
        if ($ok->count() !== count($ids)) {
            abort(back()->withErrors(['technicians' => 'Ada teknisi yang tidak ditugaskan pada lokasi yang dipilih.'])->withInput());
        }
        $d['technicians'] = $ids;

        return $d;
    }

    private function syncTechnicians(PmSchedule $pm, array $ids): void
    {
        $existing = DB::table('pm_schedule_technicians')->where('pm_schedule_id', $pm->id)->pluck('seen_at', 'user_id')->all();
        $sync = [];
        foreach ($ids as $id) {
            $sync[$id] = ['seen_at' => $existing[$id] ?? null, 'created_at' => now(), 'updated_at' => now()];
        }
        $pm->technicians()->sync($sync);
    }

    public function store(Request $request)
    {
        $d = $this->validated($request);
        $techs = $d['technicians'];
        unset($d['technicians']);
        $pm = PmSchedule::create($d + ['assigned_to' => $techs[0], 'planned_date' => $d['scheduled_date'], 'created_by' => $request->user()->id, 'status' => 'Terjadwal']);
        $this->syncTechnicians($pm, $techs);
        $pm->load('location', 'technicians');
        ActivityLog::record('tambah', 'Jadwal PM', $pm->id, "Menjadwalkan PM {$pm->location->name} untuk ".$pm->technicians->pluck('name')->implode(', ')." pada {$pm->planned_date->format('d/m/Y')}", $pm->location->region_id);

        return redirect()->route('pm.index')->with('success', 'Jadwal PM berhasil dibuat.');
    }

    public function edit(PmSchedule $pm, Request $request)
    {
        abort_unless($pm->isOpen(), 403, 'Jadwal yang sudah dilaporkan atau selesai tidak dapat diubah.');
        $pm->load('technicians');

        return view('pm.form', ['pm' => $pm, 'locations' => $this->visibleLocations($request->user()), 'admins' => $this->adminMap(), 'loc' => 0]);
    }

    public function update(Request $request, PmSchedule $pm)
    {
        abort_unless($pm->isOpen(), 403);
        $d = $this->validated($request);
        $techs = $d['technicians'];
        unset($d['technicians']);
        $old = $pm->technicians()->pluck('users.id')->map(fn ($i) => (int) $i)->all();
        $pm->update($d + ['assigned_to' => $techs[0], 'planned_date' => $d['scheduled_date']]);
        $this->syncTechnicians($pm, $techs);
        // teknisi yang baru ditambahkan, atau jadwal yang tanggal/lokasinya berubah, ditandai baru lagi
        DB::table('pm_schedule_technicians')->where('pm_schedule_id', $pm->id)->when(! $pm->wasChanged(['scheduled_date', 'location_id']), fn ($q) => $q->whereNotIn('user_id', $old))->update(['seen_at' => null]);
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Mengubah jadwal PM {$pm->location->name}", $pm->location->region_id);

        return redirect()->route('pm.index')->with('success', 'Jadwal PM berhasil diperbarui.');
    }

    public function destroy(PmSchedule $pm)
    {
        $loc = $pm->location;
        $id = $pm->id;
        if ($pm->report_path) {
            Storage::disk('local')->delete($pm->report_path);
        }
        $pm->delete();
        ActivityLog::record('hapus', 'Jadwal PM', $id, "Menghapus jadwal PM {$loc->name}", $loc->region_id);

        return redirect()->route('pm.index')->with('success', 'Jadwal PM dihapus.');
    }

    public function cancel(PmSchedule $pm)
    {
        abort_unless($pm->isOpen(), 403);
        $pm->update(['status' => 'Dibatalkan']);
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Membatalkan jadwal PM {$pm->location->name}", $pm->location->region_id);

        return back()->with('success', 'Jadwal PM dibatalkan.');
    }

    /** Admin yang ditugaskan tidak bisa visit pada tanggal rencana: ajukan tanggal baru dengan alasan. */
    public function reschedule(Request $request, PmSchedule $pm)
    {
        abort_unless($pm->isOpen() && $pm->actionableBy($request->user()), 403);
        $d = $request->validate(['to_date' => 'required|date|after_or_equal:today', 'reason' => 'required|string|max:500'], [], ['to_date' => 'tanggal baru', 'reason' => 'alasan']);
        $from = $pm->planned_date;
        DB::transaction(function () use ($pm, $d, $request, $from) {
            PmReschedule::create(['pm_schedule_id' => $pm->id, 'user_id' => $request->user()->id, 'from_date' => $from, 'to_date' => $d['to_date'], 'reason' => $d['reason']]);
            $pm->update(['planned_date' => $d['to_date'], 'reschedule_count' => $pm->reschedule_count + 1, 'status' => 'Terjadwal']);
        });
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Menjadwalkan ulang PM {$pm->location->name}: {$from->format('d/m/Y')} → ".Carbon::parse($d['to_date'])->format('d/m/Y').". Alasan: {$d['reason']}", $pm->location->region_id);

        return back()->with('success', 'PM dijadwalkan ulang.');
    }

    /** Tandai PM pending (belum bisa dilaksanakan) disertai alasan; tanggal baru dapat diatur lewat Jadwalkan ulang. */
    public function pending(Request $request, PmSchedule $pm)
    {
        abort_unless($pm->isOpen() && $pm->actionableBy($request->user()), 403);
        $d = $request->validate(['result_notes' => 'required|string|max:2000'], [], ['result_notes' => 'alasan pending']);
        $pm->update(['status' => 'Pending', 'result_notes' => $d['result_notes']]);
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Menandai PM {$pm->location->name} pending. Alasan: {$d['result_notes']}", $pm->location->region_id);

        return back()->with('success', 'PM ditandai pending.');
    }

    /** Teknisi mengirim laporan PM (wajib file) untuk disetujui Super Admin. Status baru: Menunggu Approval. */
    public function complete(Request $request, PmSchedule $pm)
    {
        abort_unless($pm->isOpen() && $pm->actionableBy($request->user()), 403);
        $d = $request->validate([
            'realized_date' => 'required|date|before_or_equal:today',
            'result_notes' => 'nullable|string|max:2000',
            'report' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240',
        ], ['report.required' => 'Laporan PM wajib diunggah.', 'report.mimes' => 'Laporan harus berupa PDF, Word, Excel, atau gambar (jpg, png).', 'report.max' => 'Ukuran laporan maksimal 10 MB.'],
            ['realized_date' => 'tanggal realisasi', 'report' => 'laporan PM']);
        $file = $request->file('report');
        $path = $file->store("pm-reports/{$pm->id}", 'local');
        if ($pm->report_path) {
            Storage::disk('local')->delete($pm->report_path);
        }
        $pm->update([
            'status' => 'Menunggu Approval', 'realized_date' => $d['realized_date'], 'result_notes' => $d['result_notes'] ?? null,
            'report_path' => $path, 'report_name' => $file->getClientOriginalName(), 'report_mime' => $file->getClientMimeType(),
            'submitted_at' => now(), 'submitted_by' => $request->user()->id, 'reviewed_at' => null, 'reviewed_by' => null, 'review_notes' => null,
        ]);
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Mengirim laporan PM {$pm->location->name} (realisasi ".Carbon::parse($d['realized_date'])->format('d/m/Y').') untuk approval', $pm->location->region_id);

        return back()->with('success', 'Laporan PM terkirim. Menunggu approval Super Admin.');
    }

    /** Super Admin menyetujui laporan: PM resmi berstatus Terlaksana dan dihitung pada kuota. */
    public function approve(Request $request, PmSchedule $pm)
    {
        abort_unless($pm->isAwaiting(), 403);
        $d = $request->validate(['review_notes' => 'nullable|string|max:1000']);
        $pm->update(['status' => 'Selesai', 'reviewed_at' => now(), 'reviewed_by' => $request->user()->id, 'review_notes' => $d['review_notes'] ?? null]);
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Menyetujui laporan PM {$pm->location->name}", $pm->location->region_id);

        return back()->with('success', 'Laporan disetujui. PM ditandai terlaksana.');
    }

    /** Super Admin menolak laporan dengan alasan; teknisi memperbaiki dan mengirim ulang. */
    public function reject(Request $request, PmSchedule $pm)
    {
        abort_unless($pm->isAwaiting(), 403);
        $d = $request->validate(['review_notes' => 'required|string|max:1000'], [], ['review_notes' => 'alasan penolakan']);
        $pm->update(['status' => 'Ditolak', 'reviewed_at' => now(), 'reviewed_by' => $request->user()->id, 'review_notes' => $d['review_notes']]);
        ActivityLog::record('ubah', 'Jadwal PM', $pm->id, "Menolak laporan PM {$pm->location->name}. Alasan: {$d['review_notes']}", $pm->location->region_id);

        return back()->with('success', 'Laporan ditolak dan dikembalikan ke teknisi untuk revisi.');
    }

    /** Unduh / lihat laporan: Super Admin atau teknisi yang ditugaskan pada jadwal tersebut. */
    public function report(Request $request, PmSchedule $pm)
    {
        $u = $request->user();
        abort_unless($u->isSuperAdmin() || $pm->hasTechnician($u), 403);
        abort_unless($pm->report_path && Storage::disk('local')->exists($pm->report_path), 404, 'File laporan tidak ditemukan.');
        $inline = in_array(strtolower(pathinfo($pm->report_name, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true);
        if ($inline && $request->boolean('lihat')) {
            return Storage::disk('local')->response($pm->report_path, $pm->report_name, ['Content-Type' => $pm->report_mime, 'X-Content-Type-Options' => 'nosniff']);
        }

        return Storage::disk('local')->download($pm->report_path, $pm->report_name);
    }

    /** Super Admin menetapkan kuota PM lokasi: 1 = tiap bulan, 3 = tiap 3 bulan, kosong = tanpa PM rutin. */
    public function interval(Request $request, Location $location)
    {
        $d = $request->validate(['pm_interval_months' => 'nullable|in:1,3']);
        $location->update(['pm_interval_months' => $d['pm_interval_months'] ?? null]);
        ActivityLog::record('ubah', 'Jadwal PM', $location->id, "Mengubah kuota PM {$location->name}: ".($location->pm_interval_months ? $location->pm_interval_months.' bulan sekali' : 'tanpa PM rutin'), $location->region_id);

        return back()->with('success', 'Kuota PM lokasi diperbarui.');
    }
}
