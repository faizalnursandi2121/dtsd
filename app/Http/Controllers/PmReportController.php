<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\PmReport;
use App\Models\PmReportPhoto;
use App\Models\PmSchedule;
use App\Models\PmTemplate;
use App\Models\User;
use App\Support\PmForms;
use App\Support\PmFormRenderer;
use App\Support\PmPhoto;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** PM Harian & PM Bulanan: form + dokumentasi foto yang diisi Admin (EOS) langsung di aplikasi. */
class PmReportController extends Controller
{
    private function type(string $t): string
    {
        abort_unless(in_array($t, ['harian', 'bulanan'], true), 404);

        return $t;
    }

    private function doc(Request $r): string
    {
        $v = $r->input('doc', $r->query('tab', $r->query('doc')));

        return $v === 'dok' ? 'dok' : 'form';
    }

    private function locations(User $u)
    {
        return Location::with('region')->where('is_active', true)
            ->when(! $u->isSuperAdmin(), fn ($q) => $q->whereIn('id', $u->allowedLocationIds()))
            ->orderBy('region_id')->orderBy('name')->get();
    }

    private function mustSee(Request $r, PmReport $report): void
    {
        abort_unless($report->visibleTo($r->user()), 403);
    }

    private function mustEdit(Request $r, PmReport $report): void
    {
        abort_unless($report->editableBy($r->user()), 403, 'Laporan ini sudah final atau Anda tidak berhak mengubahnya.');
    }

    // ------------------------------------------------------------------ daftar & buat
    public function index(Request $request, string $type)
    {
        $type = $this->type($type);
        $u = $request->user();
        $locs = $this->locations($u);
        $q = PmReport::with('location.region', 'creator')->where('type', $type)
            ->when(! $u->isSuperAdmin(), fn ($x) => $x->whereIn('location_id', $locs->pluck('id')->all()))
            ->when($request->filled('location_id'), fn ($x) => $x->where('location_id', (int) $request->query('location_id')))
            ->when(in_array($request->query('status'), ['Draft', 'Final'], true), fn ($x) => $x->where('status', $request->query('status')))
            ->when(preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')), fn ($x) => $x->where('period_key', 'like', $request->query('bulan').'%'))
            ->orderByDesc('report_date')->orderByDesc('id');

        // Info jadwal PM bulanan yang menunggu dikerjakan (hanya informasi, tidak ada aksi jadwal).
        $open = collect();
        if ($type === 'bulanan') {
            $open = PmSchedule::with('location')->where('status', 'Terjadwal')
                ->when(! $u->isSuperAdmin(), fn ($x) => $x->whereHas('technicians', fn ($w) => $w->where('users.id', $u->id))->whereIn('location_id', $locs->pluck('id')->all()))
                ->orderBy('planned_date')->limit(6)->get();
        }

        return view('pmr.index', ['type' => $type, 'rows' => $q->paginate(15)->withQueryString(), 'locations' => $locs, 'open' => $open]);
    }

    public function create(Request $request, string $type)
    {
        $type = $this->type($type);
        abort_if($request->user()->isSuperAdmin(), 403, 'Formulir PM diisi oleh Admin (teknisi).');

        $tpls = PmTemplate::with('locations')->where('type', $type)->where('is_active', true)->orderBy('name')->get();

        return view('pmr.create', ['type' => $type, 'locations' => $this->locations($request->user()), 'loc' => (int) $request->query('location_id'), 'templates' => $tpls]);
    }

    public function store(Request $request, string $type)
    {
        $type = $this->type($type);
        $u = $request->user();
        abort_if($u->isSuperAdmin(), 403, 'Formulir PM diisi oleh Admin (teknisi).');
        $d = $request->validate([
            'location_id' => 'required|integer|exists:locations,id',
            'report_date' => 'required|date|before_or_equal:today',
            'pm_template_id' => 'nullable|integer',
        ], [], ['location_id' => 'pelanggan', 'report_date' => 'tanggal', 'pm_template_id' => 'template']);
        abort_unless($u->canUseLocation((int) $d['location_id']), 403);
        $loc = Location::where('is_active', true)->findOrFail($d['location_id']);
        $date = Carbon::parse($d['report_date']);
        $key = $type === 'harian' ? $date->format('Y-m-d') : $date->format('Y-m');

        $exists = PmReport::where(['type' => $type, 'location_id' => $loc->id, 'period_key' => $key])->first();
        if ($exists) {
            return redirect()->route('pmr.edit', $exists)->with('success', 'Laporan untuk periode ini sudah ada, dilanjutkan dari data yang tersimpan.');
        }

        // Template: hanya yang aktif untuk tipe & pelanggan ini. Bila belum ada template tersedia, dipakai form standar lengkap.
        $avail = PmTemplate::available($type, $loc->id);
        $tpl = null;
        if ($avail->isNotEmpty()) {
            $tpl = $avail->firstWhere('id', (int) ($d['pm_template_id'] ?? 0)) ?? ($avail->count() === 1 ? $avail->first() : null);
            if (! $tpl) {
                return back()->withInput()->withErrors(['pm_template_id' => 'Pilih template yang tersedia untuk pelanggan ini.']);
            }
        }
        $cfg = $tpl && $tpl->config ? $tpl->config : null;

        $ctx = ['location' => $loc->name, 'engineer' => $u->name, 'date' => $date->format('Y-m-d'), 'period' => $date->translatedFormat('F Y')];
        $report = PmReport::create([
            'type' => $type, 'location_id' => $loc->id, 'period_key' => $key, 'report_date' => $date, 'created_by' => $u->id, 'status' => 'Draft',
            'pm_schedule_id' => $type === 'bulanan' ? $this->openSchedule($loc->id, $date)?->id : null,
            'pm_template_id' => $tpl?->id, 'template_name' => $tpl?->name, 'template_config' => $cfg,
            'form_data' => PmForms::defaults(PmForms::DOCS[$type][0], $ctx, $cfg), 'doc_data' => PmForms::defaults(PmForms::DOCS[$type][1], $ctx, $cfg),
        ]);
        ActivityLog::record('tambah', $report->typeLabel(), $report->id, "Membuat {$report->typeLabel()} {$loc->name} ({$report->periodLabel()})", $loc->region_id);

        return redirect()->route('pmr.edit', $report);
    }

    private function openSchedule(int $locationId, Carbon $date): ?PmSchedule
    {
        $base = PmSchedule::where('location_id', $locationId)->where('status', 'Terjadwal')->orderBy('planned_date');
        $inMonth = (clone $base)->whereBetween('planned_date', [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()])->first();

        return $inMonth ?? (clone $base)->whereDate('planned_date', '<', $date->copy()->startOfMonth())->first();
    }

    // ------------------------------------------------------------------ isi, simpan, finalisasi
    public function edit(Request $request, PmReport $report)
    {
        $this->mustSee($request, $report);
        $doc = $this->doc($request);
        $form = $report->formKey($doc);
        $canEdit = $report->editableBy($request->user());
        $report->load('location.region', 'creator', 'finalizer', 'schedule');
        $photoRows = $report->photos()->get()->keyBy('slot');

        if ($canEdit) {
            $photos = $photoRows->map(fn ($p) => ['url' => route('pmr.photo.show', [$report, $p->slot]), 'id' => $p->id])->all();
            $html = (new PmFormRenderer($form, $report->dataFor($doc), $photos, 'edit', ['cfg' => $report->cfg()]))->render();
        } else {
            $html = (new PmFormRenderer($form, $report->dataFor($doc), $this->staticPhotos($report, $photoRows), 'print', ['logo' => $this->logo(), 'cfg' => $report->cfg()]))->render();
        }
        $missing = PmForms::missingPhotos($report->formKey('dok'), $photoRows->keys()->all(), $report->cfg());

        return view('pmr.edit', compact('report', 'doc', 'canEdit', 'html', 'missing') + ['meta' => PmForms::meta($form), 'css' => PmFormRenderer::css(), 'js' => PmFormRenderer::script()]);
    }

    public function update(Request $request, PmReport $report)
    {
        $this->mustEdit($request, $report);
        $doc = $this->doc($request);
        $form = $report->formKey($doc);
        $clean = PmForms::sanitize($form, (array) $request->input('f', []), $report->cfg());
        $report->update([$doc === 'dok' ? 'doc_data' : 'form_data' => $clean]);

        if ($request->input('aksi') === 'final') {
            return $this->finalize($request, $report->refresh());
        }

        return redirect()->route('pmr.edit', ['report' => $report, 'tab' => $doc])->with('success', 'Isian tersimpan.');
    }

    public function finalize(Request $request, PmReport $report)
    {
        $this->mustEdit($request, $report);
        $report->refresh();
        $doc = $this->doc($request);
        $back = fn () => redirect()->route('pmr.edit', ['report' => $report, 'tab' => $doc]);

        if (isset(PmForms::allowed($report->formKey('form'), $report->cfg())['kesimpulan']) && empty(($report->form_data ?? [])['kesimpulan'])) {
            return $back()->withErrors(['final' => 'Isi dulu "Kesimpulan" pada Form '.$report->typeLabel().' sebelum difinalisasi.']);
        }
        $missing = PmForms::missingPhotos($report->formKey('dok'), $report->photos()->pluck('slot')->all(), $report->cfg());
        if ($missing && ! $request->boolean('lanjut')) {
            return $back()->with('missing', $missing)->withErrors(['final' => 'Ada foto wajib yang belum diunggah. Lengkapi, atau pilih "Tetap finalisasi".']);
        }

        DB::transaction(function () use ($report, $request) {
            $report->update(['status' => 'Final', 'finalized_at' => now(), 'finalized_by' => $request->user()->id]);
            if ($report->type === 'bulanan') {
                // Form PM Bulanan final = PM pada jadwal tersebut terlaksana.
                $sch = $report->schedule ?? $this->openSchedule((int) $report->location_id, $report->report_date);
                if ($sch && $sch->status === 'Terjadwal') {
                    $sch->update(['status' => 'Selesai', 'realized_date' => $report->report_date]);
                    $report->update(['pm_schedule_id' => $sch->id]);
                }
            }
        });
        ActivityLog::record('ubah', $report->typeLabel(), $report->id, "Memfinalisasi {$report->typeLabel()} {$report->location->name} ({$report->periodLabel()})", $report->location->region_id);

        return redirect()->route('pmr.edit', $report)->with('success', 'Laporan difinalisasi dan tidak dapat diubah lagi.');
    }

    /** Super Admin membuka kembali laporan final agar Admin dapat memperbaikinya. */
    public function reopen(Request $request, PmReport $report)
    {
        abort_unless($request->user()->isSuperAdmin() && $report->isFinal(), 403);
        DB::transaction(function () use ($report) {
            $report->update(['status' => 'Draft', 'finalized_at' => null, 'finalized_by' => null]);
            if ($report->type === 'bulanan' && $report->schedule && $report->schedule->status === 'Selesai') {
                $report->schedule->update(['status' => 'Terjadwal', 'realized_date' => null]);
            }
        });
        ActivityLog::record('ubah', $report->typeLabel(), $report->id, "Membuka kembali {$report->typeLabel()} {$report->location->name} ({$report->periodLabel()})", $report->location->region_id);

        return back()->with('success', 'Laporan dibuka kembali. Admin dapat memperbaikinya.');
    }

    public function destroy(Request $request, PmReport $report)
    {
        $u = $request->user();
        abort_unless($u->isSuperAdmin() || ($report->editableBy($u) && (int) $report->created_by === (int) $u->id), 403);
        $type = $report->type;
        $label = "{$report->typeLabel()} {$report->location->name} ({$report->periodLabel()})";
        $rid = $report->location->region_id;
        foreach ($report->photos as $p) {
            Storage::disk('local')->delete($p->path);
        }
        if ($report->type === 'bulanan' && $report->isFinal() && $report->schedule && $report->schedule->status === 'Selesai') {
            $report->schedule->update(['status' => 'Terjadwal', 'realized_date' => null]);
        }
        $id = $report->id;
        $report->delete();
        ActivityLog::record('hapus', ucfirst("PM $type"), $id, "Menghapus $label", $rid);

        return redirect()->route('pmr.index', $type)->with('success', 'Laporan dihapus.');
    }

    // ------------------------------------------------------------------ foto
    private function slotOk(PmReport $report, string $slot): void
    {
        abort_unless(isset(PmForms::photoSlots($report->formKey('dok'), $report->cfg())[$slot]), 422, 'Slot foto tidak dikenal.');
    }

    public function photoStore(Request $request, PmReport $report)
    {
        $this->mustEdit($request, $report);
        $request->validate([
            'slot' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ], ['photo.max' => 'Ukuran foto maksimal 15 MB.', 'photo.mimes' => 'Foto harus JPG, PNG, atau WebP.', 'photo.uploaded' => 'Foto gagal diunggah. Ukuran mungkin melebihi batas server.']);
        $slot = $request->input('slot');
        $this->slotOk($report, $slot);
        $file = $request->file('photo');
        try {
            [$bytes, $w, $h, $mime] = PmPhoto::process($file);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        $path = "pm-reports/{$report->id}/".$slot.'-'.Str::uuid().'.'.($mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg'));
        Storage::disk('local')->put($path, $bytes);
        $old = PmReportPhoto::where(['pm_report_id' => $report->id, 'slot' => $slot])->first();
        if ($old) {
            Storage::disk('local')->delete($old->path);
        }
        PmReportPhoto::updateOrCreate(['pm_report_id' => $report->id, 'slot' => $slot], [
            'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'mime' => $mime, 'size' => strlen($bytes),
            'width' => $w, 'height' => $h, 'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['ok' => true, 'url' => route('pmr.photo.show', [$report, $slot])]);
    }

    public function photoDestroy(Request $request, PmReport $report)
    {
        $this->mustEdit($request, $report);
        $slot = (string) $request->input('slot');
        $p = PmReportPhoto::where(['pm_report_id' => $report->id, 'slot' => $slot])->first();
        abort_unless($p, 404);
        Storage::disk('local')->delete($p->path);
        $p->delete();

        return response()->json(['ok' => true]);
    }

    public function photoShow(Request $request, PmReport $report, string $slot)
    {
        $this->mustSee($request, $report);
        $p = PmReportPhoto::where(['pm_report_id' => $report->id, 'slot' => $slot])->firstOrFail();
        abort_unless(Storage::disk('local')->exists($p->path), 404);

        return Storage::disk('local')->response($p->path, null, ['Content-Type' => $p->mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300']);
    }

    // ------------------------------------------------------------------ cetak & PDF
    private function logo(): ?string
    {
        $f = public_path('images/logo-cetak.png');

        return is_file($f) ? 'data:image/png;base64,'.base64_encode(file_get_contents($f)) : null;
    }

    private function staticPhotos(PmReport $report, $rows): array
    {
        $out = [];
        foreach ($rows as $slot => $p) {
            $d = PmPhoto::dataUri(Storage::disk('local')->path($p->path));
            if ($d) {
                $out[$slot] = $d + ['url' => ''];
            }
        }

        return $out;
    }

    private function document(Request $request, PmReport $report, bool $pdf)
    {
        $this->mustSee($request, $report);
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);
        $doc = $this->doc($request);
        $form = $report->formKey($doc);
        $report->load('location.region');
        $html = (new PmFormRenderer($form, $report->dataFor($doc), $this->staticPhotos($report, $report->photos()->get()->keyBy('slot')), 'print', ['logo' => $this->logo(), 'cfg' => $report->cfg()]))->render();
        $meta = PmForms::meta($form);
        $data = ['html' => $html, 'css' => PmFormRenderer::css(), 'meta' => $meta, 'report' => $report, 'doc' => $doc, 'pdf' => $pdf, 'title' => $meta['short'].' - '.$report->location->name.' - '.$report->periodLabel()];
        ActivityLog::record('ekspor', $report->typeLabel(), $report->id, ($pdf ? 'PDF ' : 'Cetak ').$meta['short'].' '.$report->location->name.' ('.$report->periodLabel().')', $report->location->region_id);
        $fname = $report->report_date->format($report->type === 'harian' ? 'Ymd' : 'Ym').'_'.Str::slug($report->location->name, '-').'_'.($doc === 'dok' ? 'Dok' : 'Form').ucfirst($report->type).'.pdf';

        return $pdf ? Pdf::loadView('pmr.print', $data)->setPaper('a4', 'portrait')->download($fname) : view('pmr.print', $data);
    }

    public function print(Request $request, PmReport $report)
    {
        return $this->document($request, $report, false);
    }

    public function pdf(Request $request, PmReport $report)
    {
        return $this->document($request, $report, true);
    }

    // ------------------------------------------------------------------ rekap harian 1–31
    private function recapData(Request $request): array
    {
        $u = $request->user();
        $locs = $this->locations($u);
        $loc = $locs->firstWhere('id', (int) $request->query('location_id')) ?? $locs->first();
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
        $month = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $days = $month->daysInMonth;
        $reports = $loc ? PmReport::where('type', 'harian')->where('location_id', $loc->id)->where('period_key', 'like', $bulan.'%')->get()->keyBy(fn ($r) => (int) $r->report_date->format('j')) : collect();
        $rows = [];
        foreach (PmForms::recapRows() as [$k, $label]) {
            $cells = [];
            for ($d = 1; $d <= $days; $d++) {
                $cells[$d] = isset($reports[$d]) ? PmForms::recapCell($reports[$d]->form_data ?? [], $k) : '';
            }
            $rows[] = ['k' => $k, 'l' => $label, 'cells' => $cells];
        }
        $normal = $nok = 0;
        foreach ($reports as $r) {
            $bad = false;
            foreach (PmForms::recapRows() as [$k, $_]) {
                if (in_array(PmForms::recapCell($r->form_data ?? [], $k), ['✗', 'F'], true)) {
                    $bad = true;
                }
            }
            $bad ? $nok++ : $normal++;
        }

        return ['locations' => $locs, 'loc' => $loc, 'bulan' => $bulan, 'month' => $month, 'days' => $days, 'rows' => $rows, 'count' => $reports->count(), 'normal' => $normal, 'nok' => $nok];
    }

    public function recap(Request $request)
    {
        $d = $this->recapData($request);
        $fmt = $request->query('format');
        if ($fmt === 'pdf' || $fmt === 'cetak') {
            abort_unless($d['loc'], 404);
            ActivityLog::record('ekspor', 'PM Harian', null, 'Rekap PM Harian '.$d['loc']->name.' '.$d['month']->translatedFormat('F Y'), $d['loc']->region_id);
            $d += ['pdf' => $fmt === 'pdf', 'logo' => $this->logo()];
            if ($fmt === 'pdf') {
                return Pdf::loadView('pmr.recap_print', $d)->setPaper('a4', 'landscape')->download('Rekap-PM-Harian-'.Str::slug($d['loc']->name).'-'.$d['bulan'].'.pdf');
            }

            return view('pmr.recap_print', $d);
        }

        return view('pmr.recap', $d);
    }
}
