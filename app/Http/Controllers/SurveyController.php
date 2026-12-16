<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Region;
use App\Models\Survey;
use App\Models\SurveyFile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SurveyController extends Controller
{
    private const MAX_FILES = 10;

    /** Lokasi yang boleh dipakai user untuk menginput laporan. */
    private function inputLocations(User $u)
    {
        return Location::with('region')->where('is_active', true)
            ->when(! $u->isSuperAdmin(), fn ($q) => $q->whereIn('id', $u->allowedLocationIds()))
            ->orderBy('region_id')->orderBy('name')->get();
    }

    private function listQuery(Request $request)
    {
        $u = $request->user();
        $like = fn ($s) => '%'.str_replace(['%', '_'], ['\\%', '\\_'], $s).'%';
        $q = Survey::with('location.region', 'uploader')->withCount('files')
            ->when($request->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', $like($request->query('q')))->orWhere('notes', 'like', $like($request->query('q')))
                ->orWhereHas('location', fn ($l) => $l->where('name', 'like', $like($request->query('q'))))))
            ->when($request->filled('region_id'), fn ($x) => $x->whereHas('location', fn ($l) => $l->where('region_id', (int) $request->query('region_id'))))
            ->when($request->filled('location_id'), fn ($x) => $x->where('location_id', (int) $request->query('location_id')))
            ->when($request->filled('uploader_id'), fn ($x) => $x->where('uploaded_by', (int) $request->query('uploader_id')))
            ->when($request->filled('mine'), fn ($x) => $x->where('uploaded_by', $u->id))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('survey_date', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('survey_date', '<=', $request->query('to')))
            ->orderByDesc('survey_date')->orderByDesc('id');

        return $q;
    }

    public function index(Request $request)
    {
        $q = $this->listQuery($request);

        return view('surveys.index', [
            'rows' => $q->paginate(15)->withQueryString(),
            'regions' => Region::orderBy('name')->pluck('name', 'id')->all(),
            'locations' => Location::with('region')->orderBy('region_id')->orderBy('name')->get(),
            'uploaders' => User::whereIn('id', DB::table('surveys')->select('uploaded_by'))->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function export(Request $request)
    {
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        $rows = $this->listQuery($request)->get()->map(fn ($x) => [
            $x->survey_date?->format('d/m/Y'), $x->title, $x->location?->name, $x->location?->region?->name, $x->uploader?->name, (int) $x->files_count, $x->notes,
        ])->all();
        \App\Models\ActivityLog::record('ekspor', 'Survei', null, 'Ekspor Data Survei ('.strtoupper($fmt).')');

        return \App\Services\ExportHelper::respond($fmt, 'Data Survei', [[
            'title' => 'Survei', 'headings' => ['Tanggal', 'Judul', 'Pelanggan', 'Wilayah', 'Pengunggah', 'Jumlah Berkas', 'Catatan'], 'rows' => $rows,
        ]], 'data-survei');
    }

    public function show(Survey $survey)
    {
        $survey->load('location.region', 'uploader', 'files');

        return view('surveys.show', ['s' => $survey]);
    }

    public function create(Request $request)
    {
        return view('surveys.form', ['s' => null, 'locations' => $this->inputLocations($request->user())]);
    }

    private function rules(Request $r, bool $editing, int $existing = 0, int $removing = 0): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'survey_date' => ['required', 'date', 'before_or_equal:today'],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:3000'],
            'files' => [$editing ? 'nullable' : 'required', 'array', 'max:'.self::MAX_FILES],
            'files.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:10240'],
            'remove_files' => ['nullable', 'array'],
            'remove_files.*' => ['integer'],
        ];
    }

    private const MESSAGES = [
        'files.required' => 'Unggah minimal satu file laporan survei.',
        'files.max' => 'Maksimal 10 file dalam sekali unggah.',
        'files.*.mimes' => 'File harus berupa PDF, Word, Excel, PowerPoint, atau gambar (jpg, png).',
        'files.*.max' => 'Ukuran tiap file maksimal 10 MB.',
        'files.*.uploaded' => 'File gagal diunggah. Ukuran mungkin melebihi batas server (upload_max_filesize di php.ini).',
        'survey_date.before_or_equal' => 'Tanggal survei tidak boleh di masa depan.',
    ];
    private const ATTRS = ['title' => 'Judul laporan', 'survey_date' => 'Tanggal survei', 'location_id' => 'Lokasi', 'notes' => 'Keterangan', 'files' => 'File'];

    private function checkLocation(Request $r, User $u, array $data)
    {
        if (! $u->canUseLocation((int) $data['location_id'])) {
            abort(back()->withErrors(['location_id' => 'Anda hanya bisa menginput laporan untuk lokasi yang Anda kelola.'])->withInput());
        }
    }

    private function saveFiles(Request $r, Survey $s): void
    {
        foreach ($r->file('files', []) as $file) {
            $s->files()->create([
                'original_name' => mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '', $file->getClientOriginalName()), 0, 200) ?: 'laporan',
                'path' => $file->store("surveys/{$s->id}", 'local'),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        }
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $data = $request->validate($this->rules($request, false), self::MESSAGES, self::ATTRS);
        $this->checkLocation($request, $u, $data);
        $s = DB::transaction(function () use ($data, $u, $request) {
            $s = Survey::create(['location_id' => $data['location_id'], 'uploaded_by' => $u->id, 'title' => trim($data['title']),
                'survey_date' => $data['survey_date'], 'notes' => $data['notes'] ?? null]);
            $this->saveFiles($request, $s);

            return $s;
        });
        ActivityLog::record('tambah', 'Survei', $s->id, "Menambah laporan survei: {$s->title} ({$s->location->name})", $s->location->region_id, null,
            ['title' => $s->title, 'lokasi' => $s->location->name, 'jumlah_file' => $s->files()->count()]);

        return redirect()->route('surveys.show', $s)->with('success', 'Laporan survei berhasil disimpan.');
    }

    public function edit(Request $request, Survey $survey)
    {
        abort_unless($survey->manageableBy($request->user()), 403);

        return view('surveys.form', ['s' => $survey->load('files'), 'locations' => $this->inputLocations($request->user())]);
    }

    public function update(Request $request, Survey $survey)
    {
        $u = $request->user();
        abort_unless($survey->manageableBy($u), 403);
        $data = $request->validate($this->rules($request, true), self::MESSAGES, self::ATTRS);
        // Lokasi hanya divalidasi ulang bila diubah
        if ((int) $data['location_id'] !== $survey->location_id) {
            $this->checkLocation($request, $u, $data);
        }
        $remove = $survey->files()->whereIn('id', $data['remove_files'] ?? [])->get();
        $remaining = $survey->files()->count() - $remove->count() + count($request->file('files', []));
        if ($remaining < 1) {
            return back()->withErrors(['files' => 'Laporan harus memiliki minimal satu file.'])->withInput();
        }
        if ($remaining > 20) {
            return back()->withErrors(['files' => 'Satu laporan maksimal 20 file.'])->withInput();
        }
        DB::transaction(function () use ($survey, $data, $remove, $request) {
            $survey->update(['location_id' => $data['location_id'], 'title' => trim($data['title']), 'survey_date' => $data['survey_date'], 'notes' => $data['notes'] ?? null]);
            foreach ($remove as $f) {
                Storage::disk('local')->delete($f->path);
                $f->delete();
            }
            $this->saveFiles($request, $survey);
        });
        $survey->refresh();
        ActivityLog::record('ubah', 'Survei', $survey->id, "Mengubah laporan survei: {$survey->title}", $survey->location->region_id);

        return redirect()->route('surveys.show', $survey)->with('success', 'Laporan survei berhasil diperbarui.');
    }

    public function destroy(Request $request, Survey $survey)
    {
        abort_unless($survey->manageableBy($request->user()), 403);
        $survey->load('location', 'files');
        $title = $survey->title; $region = $survey->location->region_id; $id = $survey->id;
        foreach ($survey->files as $f) {
            Storage::disk('local')->delete($f->path);
        }
        $survey->delete();
        ActivityLog::record('hapus', 'Survei', $id, "Menghapus laporan survei: {$title}", $region);

        return redirect()->route('surveys.index')->with('success', 'Laporan survei berhasil dihapus.');
    }

    /** Semua user yang login boleh melihat dan mengunduh. Berkas disimpan privat, bukan di folder publik. */
    public function file(Request $request, SurveyFile $file)
    {
        abort_unless(Storage::disk('local')->exists($file->path), 404, 'File tidak ditemukan di server.');
        if ($file->previewable() && ! $request->boolean('unduh')) {
            return Storage::disk('local')->response($file->path, $file->original_name, ['Content-Type' => $file->mime_type, 'X-Content-Type-Options' => 'nosniff']);
        }

        return Storage::disk('local')->download($file->path, $file->original_name);
    }
}
