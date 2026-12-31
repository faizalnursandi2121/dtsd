<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\PmReport;
use App\Models\PmTemplate;
use App\Support\PmFormRenderer;
use App\Support\PmForms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Template PM (hanya Super Admin): menentukan bagian form & item yang tampil, pelanggan, dan status tampil untuk Admin. */
class PmTemplateController extends Controller
{
    private function typeOf(string $t): string
    {
        abort_unless(in_array($t, ['harian', 'bulanan'], true), 404);

        return $t;
    }

    /** Susun config dari isian: show[form][] = indeks bagian yang ditampilkan; extra = item tambahan (satu per baris). */
    private function config(Request $r, string $type): array
    {
        $cfg = ['hide' => [], 'extra' => [], 'title' => [], 'items' => [], 'add' => [], 'custom' => []];
        foreach (PmForms::DOCS[$type] as $form) {
            $ed = PmForms::editable($form);
            foreach ((array) $r->input("st.$form", []) as $si => $t) {
                $t = is_string($t) ? trim($t) : '';
                if (isset($ed[(int) $si]) && $t !== '' && $t !== $ed[(int) $si]['title']) {
                    $cfg['title'][$form][(int) $si] = mb_substr($t, 0, 250);
                }
            }
            $flat = [];
            foreach ($ed as $si => $sec) {
                $flat += $sec['items'];
                $lines = preg_split('/\R/', (string) $r->input("ad.$form.$si", ''));
                $add = [];
                foreach (array_slice($lines ?: [], 0, 40) as $ln) {
                    [$l, $d] = array_pad(array_map('trim', explode('|', $ln, 2)), 2, '');
                    if ($l !== '') {
                        $add[] = ['l' => mb_substr($l, 0, 250), 'd' => mb_substr($d, 0, 500)];
                    }
                }
                if ($add && ! empty($sec['addable'])) {
                    $cfg['add'][$form][$sec['addable']['p']] = $add;
                }
            }
            foreach ((array) $r->input("cs.$form", []) as $c) {
                $title = is_array($c) ? trim((string) ($c['t'] ?? '')) : '';
                $its = is_array($c) ? array_values(array_filter(array_map(fn ($x) => mb_substr(trim($x), 0, 200), preg_split('/\R/', (string) ($c['i'] ?? '')) ?: []), fn ($x) => $x !== '')) : [];
                if ($title !== '' && $its) {
                    $cfg['custom'][$form][] = ['title' => mb_substr($title, 0, 250), 'items' => array_slice($its, 0, 40)];
                }
            }
            foreach ((array) $r->input("it.$form", []) as $path => $v) {
                if (! isset($flat[$path]) || ! is_array($v) || ! isset($v['l'])) {
                    continue;
                }
                $o = [];
                if (empty($v['s'])) {
                    $o['x'] = 1;
                } else {
                    $l = mb_substr(trim((string) $v['l']), 0, 250);
                    $d = mb_substr(trim((string) ($v['d'] ?? '')), 0, 500);
                    if ($l !== '' && $l !== $flat[$path]['l']) {
                        $o['l'] = $l;
                    }
                    if ($flat[$path]['d'] !== null && $d !== '' && $d !== $flat[$path]['d']) {
                        $o['d'] = $d;
                    }
                }
                if ($o) {
                    $cfg['items'][$form][$path] = $o;
                }
            }
            $show = array_map('intval', (array) $r->input("show.$form", []));
            $hide = [];
            foreach (PmForms::sections($form) as $i => $s) {
                if (! $s['locked'] && ! in_array($i, $show, true)) {
                    $hide[] = $i;
                }
            }
            if ($hide) {
                $cfg['hide'][$form] = $hide;
            }
        }
        $main = PmForms::DOCS[$type][0];
        $lines = preg_split('/\R/', (string) $r->input('extra', ''));
        $extra = array_values(array_filter(array_map(fn ($x) => mb_substr(trim($x), 0, 200), $lines), fn ($x) => $x !== ''));
        if ($extra) {
            $cfg['extra'][$main] = array_slice($extra, 0, 40);
        }

        $cfg = array_filter($cfg);

        return $cfg ?: [];
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'location_ids' => 'nullable|array',
            'location_ids.*' => 'integer|exists:locations,id',
            'extra' => 'nullable|string|max:8000',
        ];
    }

    public function index(Request $request)
    {
        $rows = PmTemplate::with('locations')->withCount('locations')->orderBy('type')->orderBy('name')->get();
        $used = PmReport::selectRaw('pm_template_id, COUNT(*) c')->whereNotNull('pm_template_id')->groupBy('pm_template_id')->pluck('c', 'pm_template_id');

        return view('pmt.index', ['rows' => $rows, 'used' => $used]);
    }

    private function formData(?PmTemplate $t, string $type): array
    {
        $secs = [];
        foreach (PmForms::DOCS[$type] as $form) {
            $secs[$form] = PmForms::sections($form);
        }

        $edit = [];
        foreach (PmForms::DOCS[$type] as $form) {
            $edit[$form] = PmForms::editable($form);
        }

        $customs = [];
        foreach (PmForms::DOCS[$type] as $form) {
            $c = (array) ($t?->config['custom'][$form] ?? []);
            $ex = array_values(array_filter((array) ($t?->config['extra'][$form] ?? [])));
            if ($ex) { // format lama
                array_unshift($c, ['title' => 'PEMERIKSAAN TAMBAHAN (SESUAI KEBUTUHAN PELANGGAN)', 'items' => $ex]);
            }
            $customs[$form] = $c;
        }

        return [
            'type' => $type, 'tpl' => $t, 'sections' => $secs, 'editable' => $edit, 'customs' => $customs,
            'locations' => Location::with('region')->where('is_active', true)->orderBy('region_id')->orderBy('name')->get(),
            'selected' => $t ? $t->locations()->pluck('locations.id')->all() : [],
        ];
    }

    public function create(Request $request)
    {
        return view('pmt.form', $this->formData(null, $this->typeOf((string) $request->query('type', 'harian'))));
    }

    public function store(Request $request)
    {
        $type = $this->typeOf((string) $request->input('type'));
        $d = $request->validate($this->rules(), [], ['name' => 'nama template']);
        $t = DB::transaction(function () use ($d, $type, $request) {
            $t = PmTemplate::create([
                'name' => $d['name'], 'type' => $type, 'description' => $d['description'] ?? null,
                'config' => $this->config($request, $type) ?: new \stdClass, 'is_active' => $request->boolean('is_active'), 'created_by' => $request->user()->id,
            ]);
            $t->locations()->sync($d['location_ids'] ?? []);

            return $t;
        });
        ActivityLog::record('tambah', 'Template PM', $t->id, "Membuat template PM {$type} \"{$t->name}\"", null);

        return redirect()->route('pmt.index')->with('success', 'Template dibuat.');
    }

    public function edit(PmTemplate $template)
    {
        return view('pmt.form', $this->formData($template, $template->type));
    }

    public function update(Request $request, PmTemplate $template)
    {
        $d = $request->validate($this->rules(), [], ['name' => 'nama template']);
        DB::transaction(function () use ($d, $template, $request) {
            $template->update([
                'name' => $d['name'], 'description' => $d['description'] ?? null,
                'config' => $this->config($request, $template->type) ?: new \stdClass, 'is_active' => $request->boolean('is_active'),
            ]);
            $template->locations()->sync($d['location_ids'] ?? []);
        });
        ActivityLog::record('ubah', 'Template PM', $template->id, "Mengubah template PM {$template->type} \"{$template->name}\"", null);

        return redirect()->route('pmt.index')->with('success', 'Template disimpan. Laporan yang sudah dibuat tetap memakai struktur saat dibuat.');
    }

    public function toggle(PmTemplate $template)
    {
        $template->update(['is_active' => ! $template->is_active]);
        ActivityLog::record('ubah', 'Template PM', $template->id, ($template->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." template PM \"{$template->name}\"", null);

        return back()->with('success', $template->is_active ? 'Template ditampilkan untuk Admin.' : 'Template disembunyikan dari Admin.');
    }

    public function duplicate(PmTemplate $template)
    {
        $copy = DB::transaction(function () use ($template) {
            $c = PmTemplate::create(['name' => mb_substr($template->name.' (salinan)', 0, 150), 'type' => $template->type, 'description' => $template->description,
                'config' => $template->config ?: new \stdClass, 'is_active' => false, 'created_by' => auth()->id()]);
            $c->locations()->sync($template->locations()->pluck('locations.id')->all());

            return $c;
        });
        ActivityLog::record('tambah', 'Template PM', $copy->id, "Menduplikat template PM \"{$template->name}\"", null);

        return redirect()->route('pmt.edit', $copy)->with('success', 'Template diduplikat (belum aktif). Sesuaikan lalu aktifkan.');
    }

    public function destroy(PmTemplate $template)
    {
        $name = $template->name;
        $id = $template->id;
        $template->delete(); // laporan lama aman: strukturnya sudah disalin ke laporan
        ActivityLog::record('hapus', 'Template PM', $id, "Menghapus template PM \"{$name}\"", null);

        return redirect()->route('pmt.index')->with('success', 'Template dihapus. Laporan yang sudah dibuat tidak terpengaruh.');
    }

    /** Pratinjau draf dari editor (belum disimpan). */
    public function previewDraft(Request $request)
    {
        $type = $this->typeOf((string) $request->input('type'));
        $doc = $request->input('doc') === 'dok' ? 'dok' : 'form';
        $form = PmForms::DOCS[$type][$doc === 'dok' ? 1 : 0];
        $cfg = $this->config($request, $type) ?: null;
        $tpl = new PmTemplate(['name' => trim((string) $request->input('name')) ?: 'Draf template', 'type' => $type]);

        if ($request->boolean('embed')) { // dipakai panel pratinjau di editor (iframe)
            return view('pmt.embed', ['form' => $form, 'html' => (new PmFormRenderer($form, [], [], 'print', ['logo' => $this->logo(), 'cfg' => $cfg, 'tpledit' => true]))->render(), 'css' => PmFormRenderer::css()]);
        }

        return view('pmt.preview', ['tpl' => $tpl, 'doc' => $doc, 'draft' => true, 'html' => (new PmFormRenderer($form, [], [], 'print', ['logo' => $this->logo(), 'cfg' => $cfg]))->render(), 'css' => PmFormRenderer::css()]);
    }

    private function logo(): ?string
    {
        $f = public_path('images/logo-cetak.png');

        return is_file($f) ? 'data:image/png;base64,'.base64_encode(file_get_contents($f)) : null;
    }

    /** Pratinjau = editor dengan panel pratinjau langsung di samping, agar Super Admin bisa mengubah sambil melihat hasilnya. */
    public function preview(Request $request, PmTemplate $template)
    {
        return view('pmt.form', $this->formData($template, $template->type) + ['split' => true, 'startDoc' => $request->query('doc') === 'dok' ? 'dok' : 'form']);
    }
}
