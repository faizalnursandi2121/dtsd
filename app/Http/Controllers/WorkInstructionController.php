<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\WiAttachment;
use App\Models\WorkInstruction;
use App\Support\SectionGroups;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Lihat/unduh/cetak untuk semua user. Tambah, ubah, hapus hanya Super Admin (dibatasi di routes/web.php). */
class WorkInstructionController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $cat = $request->query('category');
        $rows = WorkInstruction::withCount(['steps', 'attachments'])
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $w->where(fn ($x) => $x->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('doc_number', 'like', $like));
            })
            ->when($cat, fn ($w, $v) => $w->where('category', $v))
            ->orderBy('id')->paginate(12)->withQueryString();

        return view('work_instructions.index', [
            'rows' => $rows, 'q' => $q, 'cat' => $cat,
            'categories' => WorkInstruction::distinct()->orderBy('category')->pluck('category')->all(),
        ]);
    }

    public function show(WorkInstruction $wi)
    {
        $wi->load('steps', 'attachments', 'creator');

        $groups = SectionGroups::make($wi->steps, (string) $wi->number());

        return view('work_instructions.show', ['wi' => $wi, 'number' => $wi->number(), 'groups' => $groups]);
    }

    /** Kumpulan WI terpilih untuk cetak/unduh gabungan (paket per WI: paket_{id}[]). */
    private function bulkDocs(Request $request): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter((array) $request->input('ids', []), 'is_numeric'))));
        abort_if(! $ids, 422, 'Pilih minimal satu template.');
        $docs = [];
        foreach (WorkInstruction::with('steps', 'attachments')->whereIn('id', $ids)->orderBy('doc_number')->orderBy('id')->get() as $wi) {
            $paket = array_map('intval', array_filter((array) $request->input('paket_'.$wi->id, []), 'is_numeric'));
            $groups = SectionGroups::make($wi->steps, (string) $wi->number());
            if ($paket) {
                $groups = array_values(array_filter($groups, fn ($g) => ! $g['number'] || in_array($g['number'], $paket, true)));
            }
            $docs[] = ['wi' => $wi, 'number' => $wi->number(), 'groups' => $groups];
        }
        abort_if(! $docs, 404);

        return $docs;
    }

    public function bulkPdf(Request $request)
    {
        return Pdf::loadView('work_instructions.pdf', ['docs' => $this->bulkDocs($request)])->setPaper('a4', 'portrait')
            ->download('work-instruction-gabungan-'.now()->format('Ymd-His').'.pdf');
    }

    public function bulkPrint(Request $request)
    {
        return view('work_instructions.pdf', ['docs' => $this->bulkDocs($request), 'print' => true]);
    }

    public function pdf(Request $request, WorkInstruction $wi)
    {
        $wi->load('steps', 'attachments');
        $paket = array_map('intval', array_filter((array) $request->input('paket', []), 'is_numeric'));
        $groups = SectionGroups::make($wi->steps, (string) $wi->number());
        if ($paket) {
            $groups = array_values(array_filter($groups, fn ($g) => ! $g['number'] || in_array($g['number'], $paket, true)));
        }

        return Pdf::loadView('work_instructions.pdf', ['wi' => $wi, 'number' => $wi->number(), 'groups' => $groups])
            ->setPaper('a4', 'portrait')->download(($wi->doc_number ? preg_replace('/[^A-Za-z0-9._-]/', '', $wi->doc_number) : 'work-instruction-'.$wi->number()).'.pdf');
    }

    public function create()
    {
        return view('work_instructions.form', ['wi' => null, 'categories' => WorkInstruction::distinct()->orderBy('category')->pluck('category')->all()]);
    }

    public function edit(WorkInstruction $wi)
    {
        $wi->load('steps', 'attachments');

        return view('work_instructions.form', ['wi' => $wi, 'categories' => WorkInstruction::distinct()->orderBy('category')->pluck('category')->all()]);
    }

    private const DOC_FIELDS = ['doc_number', 'revision', 'issued_on', 'department', 'purpose', 'scope', 'responsibility', 'tools', 'definitions'];

    /** Langkah dikirim sebagai steps[i][section|title|parameter|description]; baris yang seluruhnya kosong diabaikan. */
    private function validated(Request $r, ?WorkInstruction $wi): array
    {
        $steps = [];
        foreach ((array) $r->input('steps', []) as $s) {
            $s = is_array($s) ? $s : ['description' => $s];
            $row = [];
            foreach (['section', 'title', 'parameter', 'description'] as $k) {
                $row[$k] = trim((string) ($s[$k] ?? ''));
            }
            $row['parameter'] = self::cleanParameter($row['parameter']);
            $row['description'] = '';
            if (implode('', $row) !== '') {
                $steps[] = $row;
            }
        }
        $r->merge(['steps' => $steps]);
        $keep = $wi ? $wi->attachments()->count() - count((array) $r->input('remove_attachments', [])) : 0;

        $data = $r->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'doc_number' => ['nullable', 'string', 'max:50'],
            'revision' => ['nullable', 'string', 'max:20'],
            'issued_on' => ['nullable', 'date'],
            'department' => ['nullable', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:5000'],
            'scope' => ['nullable', 'string', 'max:5000'],
            'responsibility' => ['nullable', 'string', 'max:5000'],
            'tools' => ['nullable', 'string', 'max:5000'],
            'definitions' => ['nullable', 'string', 'max:5000'],
            'steps' => ['required', 'array', 'min:1', 'max:200'],
            'steps.*.section' => ['nullable', 'string', 'max:150'],
            'steps.*.title' => ['nullable', 'string', 'max:200'],
            'steps.*.parameter' => ['nullable', 'string', 'max:500'],
            'steps.*.description' => ['nullable', 'string', 'max:500'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx', 'max:5120'],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ], [
            'steps.required' => 'Minimal satu langkah pekerjaan harus diisi.',
            'steps.min' => 'Minimal satu langkah pekerjaan harus diisi.',
            'attachments.*.mimes' => 'Lampiran harus berupa gambar (jpg, png) atau dokumen (pdf, doc, docx, xls, xlsx).',
            'attachments.*.max' => 'Ukuran tiap lampiran maksimal 5 MB.',
        ], ['title' => 'Judul', 'category' => 'Kategori', 'description' => 'Deskripsi', 'steps.*.description' => 'Uraian langkah',
            'steps.*.title' => 'Item', 'steps.*.parameter' => 'Parameter', 'steps.*.section' => 'Area', 'issued_on' => 'Tanggal terbit']);

        foreach ($data['steps'] as $i => $s) {
            if (($s['description'] ?? '') === '' && ($s['title'] ?? '') === '' && ($s['parameter'] ?? '') === '') {
                abort(back()->withErrors(["steps.$i.description" => 'Baris langkah '.($i + 1).' harus berisi item, parameter, atau uraian.'])->withInput());
            }
        }
        if ($keep + count($r->file('attachments', [])) > 10) {
            abort(back()->withErrors(['attachments' => 'Total lampiran maksimal 10 file.'])->withInput());
        }

        return $data;
    }

    /** Bersihkan parameter dari awalan/akhiran kalimat uraian otomatis agar tidak menumpuk saat disimpan ulang. */
    public static function cleanParameter(string $p): string
    {
        $p = preg_replace('/\s*Catat hasil pemeriksaan pada Checklist.*$/isu', '', trim($p));
        $p = trim(preg_replace('/^(periksa dan pastikan\s+)+/iu', '', $p));

        return $p === '' ? '' : mb_strtoupper(mb_substr($p, 0, 1)).mb_substr($p, 1);
    }

    /** Uraian otomatis bila kosong: dibuat dari parameter dengan nomor item yang sama seperti di checklist. */
    private function autoDescription(array $s, string $no): string
    {
        $p = rtrim(trim($s['parameter'] ?: $s['title']), '. ');
        if (! preg_match('/^\p{Lu}\p{Lu}/u', $p)) {
            $p = mb_strtolower(mb_substr($p, 0, 1)).mb_substr($p, 1);
        }

        return "Periksa dan pastikan {$p}. Catat hasil pemeriksaan pada Checklist Work Instruction Bagian B (No. {$no}); jika ditemukan kondisi tidak sesuai, laporkan/eskalasikan sesuai prosedur.";
    }

    private function save(Request $request, WorkInstruction $wi, array $data): void
    {
        $wi->steps()->delete();
        $secNo = 0; $inSec = 0; $lastSec = '__none__';
        foreach ($data['steps'] as $i => $s) {
            $sec = $s['section'] ?: null;
            if ($sec !== $lastSec) { $lastSec = $sec; $inSec = 0; if ($sec) { $secNo++; } }
            $inSec++;
            $no = $sec ? "{$secNo}.{$inSec}" : (string) ($i + 1);
            $wi->steps()->create([
                'position' => $i + 1, 'section' => $sec, 'title' => $s['title'] ?: null, 'parameter' => $s['parameter'] ?: null,
                'description' => $s['description'] !== '' ? $s['description'] : $this->autoDescription($s, $no),
            ]);
        }
        if ($ids = $data['remove_attachments'] ?? []) {
            foreach ($wi->attachments()->whereIn('id', $ids)->get() as $a) {
                Storage::disk('local')->delete($a->path);
                $a->delete();
            }
        }
        foreach ($request->file('attachments', []) as $file) {
            $wi->attachments()->create([
                'original_name' => mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '', $file->getClientOriginalName()), 0, 200) ?: 'lampiran',
                'path' => $file->store("wi/{$wi->id}", 'local'),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        }
    }

    private function wiFields(array $data): array
    {
        $f = ['title' => $data['title'], 'category' => $data['category'], 'description' => $data['description'] ?? null];
        foreach (self::DOC_FIELDS as $k) {
            $f[$k] = ($data[$k] ?? '') !== '' ? $data[$k] : null;
        }

        return $f;
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $wi = DB::transaction(function () use ($request, $data) {
            $wi = WorkInstruction::create($this->wiFields($data) + ['created_by' => $request->user()->id]);
            $this->save($request, $wi, $data);

            return $wi;
        });
        ActivityLog::record('tambah', 'Work Instruction', $wi->id, "Menambah Work Instruction: {$wi->title}", null, null, ['title' => $wi->title, 'jumlah_langkah' => count($data['steps'])]);

        return redirect()->route('wi.show', $wi)->with('success', 'Work Instruction berhasil ditambahkan.');
    }

    public function update(Request $request, WorkInstruction $wi)
    {
        $data = $this->validated($request, $wi);
        $old = ['title' => $wi->title, 'category' => $wi->category, 'jumlah_langkah' => $wi->steps()->count()];
        DB::transaction(function () use ($request, $wi, $data) {
            $wi->update($this->wiFields($data));
            $this->save($request, $wi, $data);
        });
        ActivityLog::record('ubah', 'Work Instruction', $wi->id, "Mengubah Work Instruction: {$wi->title}", null, $old, ['title' => $wi->title, 'category' => $wi->category, 'jumlah_langkah' => count($data['steps'])]);

        return redirect()->route('wi.show', $wi)->with('success', 'Work Instruction berhasil diperbarui.');
    }

    public function destroy(WorkInstruction $wi)
    {
        $wi->delete();
        ActivityLog::record('hapus', 'Work Instruction', $wi->id, "Menghapus Work Instruction: {$wi->title}");

        return redirect()->route('wi.index')->with('success', 'Work Instruction dihapus. Checklist yang sudah dibuat tetap tersimpan.');
    }

    public function attachment(Request $request, WiAttachment $attachment)
    {
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);
        $headers = ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff'];
        if ($request->boolean('inline') && $attachment->isImage()) {
            return Storage::disk('local')->response($attachment->path, $attachment->original_name, $headers);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name, $headers);
    }
}
