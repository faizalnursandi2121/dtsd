<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Checklist;
use App\Models\Location;
use App\Models\Region;
use App\Models\User;
use App\Models\WorkInstruction;
use App\Support\SectionGroups;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin dan Super Admin sama-sama mengisi checklist. Admin hanya melihat miliknya; Super Admin melihat semua. */
class ChecklistController extends Controller
{
    private function authorizeChecklist(Request $r, Checklist $c): void
    {
        abort_unless($r->user()->isSuperAdmin() || $c->user_id === $r->user()->id, 403);
    }

    private function locations(User $u)
    {
        return Location::with('region')->where('is_active', true)->when(! $u->isSuperAdmin(), fn ($q) => $q->whereIn('id', $u->allowedLocationIds()))
            ->orderBy('region_id')->orderBy('name')->get();
    }

    /** Halaman utama: hanya daftar template dari Work Instruction yang bisa dijadikan Form Checklist. */
    public function index()
    {
        return view('checklists.index', ['templates' => WorkInstruction::with('steps')->withCount('steps')->orderBy('id')->get()]);
    }

    /** Riwayat checklist yang sudah dibuat (draf dan selesai), lengkap dengan filter. */
    public function history(Request $request)
    {
        $u = $request->user();
        $q = Checklist::with(['location.region', 'user'])->withCount(['items', 'items as filled_count' => fn ($w) => $w->whereNotNull('result')])
            ->when(! $u->isSuperAdmin(), fn ($w) => $w->where('user_id', $u->id))
            ->when($u->isSuperAdmin() && $request->query('region_id'), fn ($w, $v) => $w->whereIn('location_id', Location::where('region_id', $v)->select('id')))
            ->when(in_array($request->query('status'), ['Draf', 'Selesai'], true), fn ($w) => $w->where('status', $request->query('status')))
            ->when($request->query('wi_id'), fn ($w, $v) => $w->where('work_instruction_id', $v))
            ->when($request->query('from'), fn ($w, $v) => $w->whereDate('check_date', '>=', $v))
            ->when($request->query('to'), fn ($w, $v) => $w->whereDate('check_date', '<=', $v));
        $s = trim((string) $request->query('q', ''));
        if ($s !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $s).'%';
            $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('officer_name', 'like', $like));
        }

        return view('checklists.history', [
            'rows' => $q->orderByDesc('check_date')->orderByDesc('id')->paginate(10)->withQueryString(),
            'templates' => WorkInstruction::with('steps')->withCount('steps')->orderBy('id')->get(),
            'regions' => $u->isSuperAdmin() ? Region::orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function create(Request $request, WorkInstruction $wi)
    {
        $wi->load('steps');

        return view('checklists.create', ['wi' => $wi, 'packages' => SectionGroups::make($wi->steps), 'selected' => $this->paket($request) ?: null, 'number' => $wi->number(), 'locations' => $this->locations($request->user())]);
    }

    /** Nomor paket (area) yang dipilih dari query/form; kosong berarti semua. */
    private function paket(Request $r): array
    {
        return array_values(array_unique(array_map('intval', array_filter((array) $r->input('paket', []), 'is_numeric'))));
    }

    /** Langkah WI milik paket terpilih, diberi section_no sesuai nomor di Work Instruction. Langkah tanpa area selalu ikut. */
    private function pickSteps(WorkInstruction $wi, array $paket): array
    {
        $out = [];
        foreach (SectionGroups::make($wi->steps) as $g) {
            if ($g['number'] && $paket && ! in_array($g['number'], $paket, true)) {
                continue;
            }
            foreach ($g['rows'] as $r) {
                $r['row']->section_no = $g['number'];
                $out[] = $r['row'];
            }
        }

        return $out;
    }

    private function headerRules(Request $r): array
    {
        return [
            'officer_name' => ['required', 'string', 'max:150'],
            'check_date' => ['required', 'date', 'before_or_equal:today'],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
        ];
    }

    private function checkLocation(Request $r, array $data): void
    {
        if (! $r->user()->canUseLocation((int) $data['location_id'])) {
            abort(back()->withErrors(['location_id' => 'Anda hanya bisa memakai lokasi yang ditugaskan kepada Anda.'])->withInput());
        }
    }

    private const ATTR = ['officer_name' => 'Nama petugas', 'check_date' => 'Tanggal', 'location_id' => 'Lokasi'];

    public function store(Request $request, WorkInstruction $wi)
    {
        $data = $request->validate($this->headerRules($request), [], self::ATTR);
        $this->checkLocation($request, $data);
        $wi->load('steps');
        abort_if($wi->steps->isEmpty(), 404);
        $picked = $this->pickSteps($wi, $this->paket($request));
        if (! $picked) {
            return back()->withErrors(['paket' => 'Paket yang dipilih tidak ditemukan.'])->withInput();
        }

        $c = DB::transaction(function () use ($request, $wi, $data, $picked) {
            // Judul dan langkah disalin agar checklist tidak berubah saat Work Instruction diedit
            $c = Checklist::create($data + ['work_instruction_id' => $wi->id, 'user_id' => $request->user()->id, 'title' => $wi->title, 'status' => 'Draf']);
            foreach ($picked as $i => $s) {
                $c->items()->create(['position' => $i + 1, 'section' => $s->section, 'section_no' => $s->section_no, 'title' => $s->title, 'parameter' => $s->parameter, 'step_text' => $s->description]);
            }

            return $c;
        });
        ActivityLog::record('tambah', 'Checklist', $c->id, "Membuat checklist: {$c->title}", $c->location->region_id);

        return redirect()->route('checklists.show', $c)->with('success', 'Checklist dibuat. Silakan isi hasilnya.');
    }

    public function show(Request $request, Checklist $checklist)
    {
        $this->authorizeChecklist($request, $checklist);
        $checklist->load('items', 'location.region');

        return view('checklists.show', ['c' => $checklist, 'groups' => SectionGroups::make($checklist->items), 'locations' => $this->locations($request->user())]);
    }

    public function update(Request $request, Checklist $checklist)
    {
        $this->authorizeChecklist($request, $checklist);
        $data = $request->validate($this->headerRules($request) + [
            'results' => ['nullable', 'array'], 'results.*' => ['nullable', 'in:OK,NOK'],
            'notes' => ['nullable', 'array'], 'notes.*' => ['nullable', 'string', 'max:500'],
            'conclusion' => ['nullable', 'string', 'max:2000'],
            'action' => ['required', 'in:draft,finish'],
        ], [], self::ATTR);
        $this->checkLocation($request, $data);

        $items = $checklist->items;
        $results = $data['results'] ?? [];
        if ($data['action'] === 'finish' && $items->contains(fn ($i) => empty($results[$i->id]))) {
            return back()->withErrors(['results' => 'Semua item harus dipilih OK atau NOK sebelum checklist diselesaikan.'])->withInput();
        }

        DB::transaction(function () use ($checklist, $items, $results, $data) {
            foreach ($items as $i) {
                $i->update(['result' => $results[$i->id] ?? null, 'note' => $data['notes'][$i->id] ?? null]);
            }
            $checklist->update(['officer_name' => $data['officer_name'], 'check_date' => $data['check_date'],
                'location_id' => $data['location_id'], 'conclusion' => $data['conclusion'] ?? null, 'status' => $data['action'] === 'finish' ? 'Selesai' : 'Draf']);
        });
        ActivityLog::record('ubah', 'Checklist', $checklist->id, ($data['action'] === 'finish' ? 'Menyelesaikan' : 'Menyimpan draf')." checklist: {$checklist->title}", $checklist->fresh()->location->region_id);

        return redirect()->route('checklists.show', $checklist)->with('success', $data['action'] === 'finish' ? 'Checklist diselesaikan dan disimpan.' : 'Draf checklist disimpan.');
    }

    public function destroy(Request $request, Checklist $checklist)
    {
        $this->authorizeChecklist($request, $checklist);
        $regionId = $checklist->location->region_id;
        $checklist->delete();
        ActivityLog::record('hapus', 'Checklist', $checklist->id, "Menghapus checklist: {$checklist->title}", $regionId);

        return redirect()->route('checklists.index')->with('success', 'Checklist dihapus.');
    }

    private function sheet(Checklist $c, bool $pdf): array
    {
        $c->load('items', 'location.region', 'workInstruction');

        return ['title' => $c->title, 'officer' => $c->officer_name, 'date' => $c->check_date->format('d/m/Y'),
            'region' => $c->location->region->name, 'location' => $c->location->name,
            'doc' => $c->workInstruction, 'conclusion' => $c->conclusion,
            'groups' => SectionGroups::make($c->items), 'pdf' => $pdf, 'blank' => false];
    }

    public function print(Request $request, Checklist $checklist)
    {
        $this->authorizeChecklist($request, $checklist);

        return view('checklists.sheet', $this->sheet($checklist, false));
    }

    public function pdf(Request $request, Checklist $checklist)
    {
        $this->authorizeChecklist($request, $checklist);

        return Pdf::loadView('checklists.sheet', $this->sheet($checklist, true))->setPaper('a4', 'portrait')
            ->download('checklist-'.$checklist->id.'-'.$checklist->check_date->format('Ymd').'.pdf');
    }

    private function blankData(WorkInstruction $wi, bool $pdf, array $paket = []): array
    {
        $wi->load('steps');
        $rows = collect($this->pickSteps($wi, $paket))->map(fn ($st) => (object) ['position' => $st->position, 'section' => $st->section, 'section_no' => $st->section_no, 'title' => $st->title,
            'parameter' => $st->parameter, 'step_text' => $st->description, 'result' => null, 'note' => null]);

        return ['title' => $wi->title, 'officer' => null, 'date' => null, 'region' => null, 'location' => null,
            'doc' => $wi, 'conclusion' => null, 'groups' => SectionGroups::make($rows), 'pdf' => $pdf, 'blank' => true];
    }

    /** Form kosong untuk diisi manual (bisa dicetak atau diunduh). */
    public function blankPdf(Request $request, WorkInstruction $wi)
    {
        return Pdf::loadView('checklists.sheet', $this->blankData($wi, true, $this->paket($request)))->setPaper('a4', 'portrait')
            ->download('form-checklist-kosong-'.$wi->number().'.pdf');
    }

    public function blankPrint(Request $request, WorkInstruction $wi)
    {
        return view('checklists.sheet', $this->blankData($wi, false, $this->paket($request)));
    }

    /** Beberapa template sekaligus: wi[] = id WI, paket_{id}[] = paket per WI (kosong = semua). */
    private function multiData(Request $request, bool $pdf): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter((array) $request->input('wi', []), 'is_numeric'))));
        abort_if(! $ids, 422, 'Pilih minimal satu template.');
        $sheets = [];
        foreach (WorkInstruction::whereIn('id', $ids)->orderBy('doc_number')->orderBy('id')->get() as $wi) {
            $paket = array_values(array_unique(array_map('intval', array_filter((array) $request->input('paket_'.$wi->id, []), 'is_numeric'))));
            $d = $this->blankData($wi, $pdf, $paket);
            $sheets[] = array_intersect_key($d, array_flip(['title', 'officer', 'date', 'region', 'location', 'doc', 'conclusion', 'groups']));
        }
        abort_if(! $sheets, 404);

        return ['title' => 'Gabungan', 'sheets' => $sheets, 'pdf' => $pdf, 'blank' => true];
    }

    public function blankMultiPdf(Request $request)
    {
        return Pdf::loadView('checklists.sheet', $this->multiData($request, true))->setPaper('a4', 'portrait')
            ->download('form-checklist-kosong-gabungan-'.now()->format('Ymd-His').'.pdf');
    }

    public function blankMultiPrint(Request $request)
    {
        return view('checklists.sheet', $this->multiData($request, false));
    }
}
