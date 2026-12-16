<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ServiceField;
use App\Models\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Master Data > Jenis Layanan: tiap jenis punya kolom (field) sendiri yang bisa dikustom. Hanya Super Admin. */
class ServiceTypeController extends Controller
{
    public const FIELD_TYPES = ['text' => 'Teks', 'number' => 'Angka', 'date' => 'Tanggal', 'textarea' => 'Teks panjang', 'select' => 'Pilihan'];

    public function index()
    {
        $rows = ServiceType::with('fields')->withCount('fields')->orderBy('sort_order')->orderBy('name')->get();
        $used = DB::table('customer_services')->select('service_type_id', DB::raw('COUNT(*) c'))->groupBy('service_type_id')->pluck('c', 'service_type_id');

        return view('master.service_types', ['rows' => $rows, 'used' => $used]);
    }

    public function create()
    {
        return view('master.service_type_form', ['t' => null, 'fields' => [], 'fieldTypes' => self::FIELD_TYPES]);
    }

    public function edit(ServiceType $type)
    {
        $fields = $type->fields->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'field_type' => $f->field_type, 'options' => (string) $f->options])->values()->all();

        return view('master.service_type_form', ['t' => $type, 'fields' => $fields, 'fieldTypes' => self::FIELD_TYPES]);
    }

    private function save(Request $request, ?ServiceType $t): ServiceType
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('service_types', 'name')->ignore($t?->id)],
            'fields' => ['nullable', 'array', 'max:40'],
            'fields.*.id' => ['nullable', 'integer'],
            'fields.*.name' => ['nullable', 'string', 'max:100'],
            'fields.*.field_type' => ['nullable', Rule::in(array_keys(self::FIELD_TYPES))],
            'fields.*.options' => ['nullable', 'string', 'max:2000'],
        ], [], ['name' => 'nama jenis layanan']);

        $rows = collect($d['fields'] ?? [])->filter(fn ($f) => filled($f['name'] ?? null))->values();
        $names = $rows->map(fn ($f) => mb_strtolower(trim($f['name'])));
        if ($names->count() !== $names->unique()->count()) {
            abort(back()->withErrors(['fields' => 'Nama kolom tidak boleh sama dalam satu jenis layanan.'])->withInput());
        }
        foreach ($rows as $f) {
            if (($f['field_type'] ?? 'text') === 'select' && ! filled($f['options'] ?? null)) {
                abort(back()->withErrors(['fields' => "Kolom \"{$f['name']}\" bertipe Pilihan, isi daftar pilihannya (satu per baris)."])->withInput());
            }
        }

        return DB::transaction(function () use ($d, $t, $rows) {
            if ($t) {
                $t->update(['name' => $d['name']]);
            } else {
                $t = ServiceType::create(['name' => $d['name'], 'is_active' => true, 'sort_order' => (int) ServiceType::max('sort_order') + 10]);
            }
            $keep = [];
            foreach ($rows as $i => $f) {
                $attrs = ['name' => trim($f['name']), 'field_type' => $f['field_type'] ?? 'text', 'options' => ($f['field_type'] ?? 'text') === 'select' ? trim((string) $f['options']) : null, 'sort_order' => ($i + 1) * 10, 'is_active' => true];
                $existing = ! empty($f['id']) ? ServiceField::where('service_type_id', $t->id)->find($f['id']) : null;
                if ($existing) {
                    $existing->update($attrs);
                    $keep[] = $existing->id;
                } else {
                    $keep[] = $t->fields()->create($attrs)->id;
                }
            }
            ServiceField::where('service_type_id', $t->id)->whereNotIn('id', $keep)->delete();

            return $t;
        });
    }

    public function store(Request $request)
    {
        $t = $this->save($request, null);
        ActivityLog::record('tambah', 'Master Jenis Layanan', $t->id, "Menambah jenis layanan: {$t->name}", null);

        return redirect()->route('master.jenis.index')->with('success', 'Jenis layanan ditambahkan.');
    }

    public function update(Request $request, ServiceType $type)
    {
        $t = $this->save($request, $type);
        ActivityLog::record('ubah', 'Master Jenis Layanan', $t->id, "Mengubah jenis layanan: {$t->name}", null);

        return redirect()->route('master.jenis.index')->with('success', 'Jenis layanan diperbarui.');
    }

    public function toggle(ServiceType $type)
    {
        $type->update(['is_active' => ! $type->is_active]);

        return back()->with('success', 'Status jenis layanan diperbarui.');
    }

    public function destroy(ServiceType $type)
    {
        if (DB::table('customer_services')->where('service_type_id', $type->id)->exists()) {
            return back()->withErrors(["Jenis layanan \"{$type->name}\" masih dipakai oleh layanan pelanggan. Nonaktifkan saja."]);
        }
        $name = $type->name; $id = $type->id;
        $type->delete();
        ActivityLog::record('hapus', 'Master Jenis Layanan', $id, "Menghapus jenis layanan: {$name}", null);

        return back()->with('success', 'Jenis layanan dihapus.');
    }
}
