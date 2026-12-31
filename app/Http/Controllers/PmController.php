<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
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
        $finals = \App\Models\PmReport::where('type', 'bulanan')->where('status', 'Final')->whereIn('location_id', $locIds)->get()->groupBy('location_id');
        $rows = $locs->map(function ($l) use ($all, $finals, $ref) {
            $r = ['loc' => $l, 'interval' => $l->pm_interval_months, 'sudah' => null, 'realized' => null, 'period' => null, 'open' => null];
            if (! $l->pm_interval_months) {
                return $r;
            }
            [$s, $e] = $this->period((int) $l->pm_interval_months, $ref);
            $list = $all[$l->id] ?? collect();
            $doneDates = $list->filter(fn ($x) => $x->status === 'Selesai' && $x->realized_date && $x->realized_date->between($s, $e))->pluck('realized_date')
                ->merge(($finals[$l->id] ?? collect())->filter(fn ($x) => $x->report_date->between($s, $e))->pluck('report_date'));
            $done = $doneDates->sortDesc()->first();
            $r['period'] = $s->format('d/m').' – '.$e->format('d/m/Y');
            $r['sudah'] = (bool) $done;
            $r['realized'] = $done;
            $r['open'] = $list->filter(fn ($x) => $x->isOpen())->sortBy('planned_date')->first();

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
        $q = PmSchedule::with('location.region', 'technicians', 'pmReport')
            ->when(! $u->isSuperAdmin(), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', $u->id))->whereIn('location_id', $locIds)) // teknisi hanya melihat jadwalnya sendiri
            ->when(! $u->isSuperAdmin() && ! $request->boolean('riwayat'), fn ($x) => $x->whereNotIn('status', ['Selesai', 'Dibatalkan'])) // jadwal selesai hilang dari daftar Admin
            ->when($request->filled('location_id'), fn ($x) => $x->where('location_id', (int) $request->query('location_id')))
            ->when($request->filled('assigned_to'), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', (int) $request->query('assigned_to'))))
            ->when($request->filled('mine'), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', $u->id)))
            ->when($request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')), fn ($x) => $x->whereRaw("DATE_FORMAT(planned_date, '%Y-%m') = ?", [$request->query('bulan')]))
            ->when($st === 'Terlambat', fn ($x) => $x->where('status', 'Terjadwal')->whereDate('planned_date', '<', today()))
            ->when(in_array($st, ['Terjadwal', 'Selesai', 'Dibatalkan'], true), fn ($x) => $x->where('status', $st))
            ->orderByRaw("FIELD(status, 'Terjadwal', 'Selesai', 'Dibatalkan')")->orderBy('planned_date')->orderBy('id');

        return $q;
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $locs = $this->visibleLocations($u);
        DB::table('pm_schedule_technicians')->where('user_id', $u->id)->whereNull('seen_at')->update(['seen_at' => now()]); // jadwal baru dianggap sudah dibaca
        $q = $this->scheduleQuery($request);

        $summary = null;
        if ($u->isSuperAdmin()) {
            $qr = new Request(['bulan' => now()->format('Y-m')]);
            $qr->setUserResolver(fn () => $u);
            $q2 = $this->quotaData($qr);
            $summary = ['sudah' => $q2['rows']->where('sudah', true)->count(), 'belum' => $q2['rows']->where('sudah', false)->count(), 'total' => $q2['total'], 'ref' => $q2['ref']];
        }

        return view('pm.index', [
            'summary' => $summary,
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
            $p->status === 'Selesai' ? 'Terlaksana' : $p->status, (int) $p->reschedule_count,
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
        abort_unless($pm->isOpen(), 403, 'Jadwal yang sudah selesai atau dibatalkan tidak dapat diubah.');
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
