<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Region;
use App\Models\ServiceField;
use App\Models\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Master Data Pelanggan: wilayah, alamat, kontak PIC, layanan (bandwidth + field tambahan) dan kuota PM. Hanya Super Admin. */
class CustomerController extends Controller
{
    private function listQuery(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $esc = fn ($v) => '%'.str_replace(['%', '_'], ['\\%', '\\_'], $v).'%';

        return Location::with('region', 'contacts', 'services.type')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', $esc($q))->orWhere('address', 'like', $esc($q))))
            ->when($request->filled('region_id'), fn ($x) => $x->where('region_id', (int) $request->query('region_id')))
            ->when($request->query('status') === 'aktif', fn ($x) => $x->where('is_active', true))
            ->when($request->query('status') === 'nonaktif', fn ($x) => $x->where('is_active', false))
            ->orderBy('region_id')->orderBy('name');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $rows = $this->listQuery($request)->paginate(15)->withQueryString();

        return view('master.customers', ['fieldNames' => ServiceField::pluck('name', 'id')->all(), 'rows' => $rows, 'q' => $q, 'regions' => Region::orderBy('name')->pluck('name', 'id')->all()]);
    }

    public function export(Request $request)
    {
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        $rows = $this->listQuery($request)->get()->map(fn ($c) => [
            $c->name, $c->region?->name, $c->address,
            $c->pm_interval_months ? $c->pm_interval_months.' bulan sekali' : '-',
            $c->contacts->map(fn ($x) => trim($x->name.($x->position ? ' ('.$x->position.')' : '').($x->phone ? ' '.$x->phone : '')))->implode('; '),
            $c->services->map(fn ($s) => trim(($s->type?->name ? $s->type->name.': ' : '').$s->name))->implode('; '),
            $c->is_active ? 'Aktif' : 'Nonaktif',
        ])->all();
        ActivityLog::record('ekspor', 'Pelanggan', null, 'Ekspor Data Pelanggan ('.strtoupper($fmt).')');

        return \App\Services\ExportHelper::respond($fmt, 'Data Pelanggan', [[
            'title' => 'Pelanggan', 'headings' => ['Pelanggan', 'Wilayah', 'Alamat', 'Kuota PM', 'Kontak PIC', 'Layanan', 'Status'], 'rows' => $rows,
        ]], 'data-pelanggan');
    }

    private function formData(?Location $c): array
    {
        $types = ServiceType::with(['fields' => fn ($q) => $q->where('is_active', true)])->where(fn ($q) => $q->where('is_active', true)->when($c, fn ($w) => $w->orWhereIn('id', $c->services->pluck('service_type_id')->filter())))
            ->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn ($tp) => ['id' => $tp->id, 'name' => $tp->name, 'fields' => $tp->fields->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'type' => $f->field_type, 'options' => $f->optionList()])->values()])->values();
        $contacts = $c ? $c->contacts->map(fn ($x) => $x->only(['name', 'position', 'phone', 'email']))->values()->all() : [];
        $services = $c ? $c->services->map(fn ($s) => ['type_id' => $s->service_type_id, 'name' => $s->name, 'f' => (object) ($s->details ?? [])])->values()->all() : [];

        return ['c' => $c, 'regions' => Region::orderBy('name')->pluck('name', 'id')->all(), 'types' => $types, 'contacts' => $contacts, 'services' => $services];
    }

    public function create()
    {
        return view('master.customer_form', $this->formData(null));
    }

    public function edit(Location $customer)
    {
        $customer->load('contacts', 'services');

        return view('master.customer_form', $this->formData($customer));
    }

    private function save(Request $request, ?Location $c): Location
    {
        $d = $request->validate([
            'region_id' => ['required', 'exists:regions,id'],
            'name' => ['required', 'string', 'max:150', Rule::unique('locations', 'name')->where('region_id', $request->input('region_id'))->ignore($c?->id)],
            'address' => ['nullable', 'string', 'max:1000'],
            'pm_interval_months' => ['nullable', 'in:1,3'],
            'contacts' => ['nullable', 'array', 'max:20'],
            'contacts.*.name' => ['nullable', 'string', 'max:120'],
            'contacts.*.position' => ['nullable', 'string', 'max:120'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
            'contacts.*.email' => ['nullable', 'email', 'max:150'],
            'services' => ['nullable', 'array', 'max:30'],
            'services.*.name' => ['nullable', 'string', 'max:150'],
            'services.*.type_id' => ['nullable', 'integer', 'exists:service_types,id'],
            'services.*.f' => ['nullable', 'array'],
            'services.*.f.*' => ['nullable', 'string', 'max:500'],
        ], [], ['name' => 'nama pelanggan', 'region_id' => 'wilayah', 'contacts.*.email' => 'email PIC']);

        return DB::transaction(function () use ($d, $c) {
            $attrs = ['region_id' => $d['region_id'], 'name' => $d['name'], 'address' => $d['address'] ?? null, 'pm_interval_months' => $d['pm_interval_months'] ?? null];
            if ($c) {
                $c->update($attrs);
            } else {
                $c = Location::create($attrs + ['is_active' => true]);
            }
            $c->contacts()->delete();
            foreach ($d['contacts'] ?? [] as $x) {
                if (filled($x['name'] ?? null)) {
                    $c->contacts()->create(['name' => $x['name'], 'position' => $x['position'] ?? null, 'phone' => $x['phone'] ?? null, 'email' => $x['email'] ?? null]);
                }
            }
            $c->services()->delete();
            $allowed = ServiceField::all()->groupBy('service_type_id')->map(fn ($g) => $g->pluck('id')->map(fn ($i) => (string) $i)->all());
            foreach ($d['services'] ?? [] as $s) {
                if (filled($s['name'] ?? null) || filled($s['type_id'] ?? null)) {
                    $typeId = $s['type_id'] ?? null;
                    $ok = $allowed[$typeId] ?? [];
                    $det = collect($s['f'] ?? [])->filter(fn ($v, $k) => filled($v) && in_array((string) $k, $ok, true))->all();
                    $c->services()->create(['service_type_id' => $typeId, 'name' => $s['name'] ?: (ServiceType::find($typeId)?->name ?? 'Layanan'), 'details' => $det ?: null]);
                }
            }

            return $c;
        });
    }

    public function store(Request $request)
    {
        $c = $this->save($request, null);
        ActivityLog::record('tambah', 'Master Pelanggan', $c->id, "Menambah pelanggan: {$c->name}", $c->region_id);

        return redirect()->route('master.pelanggan.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Location $customer)
    {
        $c = $this->save($request, $customer);
        ActivityLog::record('ubah', 'Master Pelanggan', $c->id, "Mengubah pelanggan: {$c->name}", $c->region_id);

        return redirect()->route('master.pelanggan.index')->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function toggle(Location $customer)
    {
        $customer->update(['is_active' => ! $customer->is_active]);
        ActivityLog::record('ubah', 'Master Pelanggan', $customer->id, ($customer->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." pelanggan: {$customer->name}", $customer->region_id);

        return back()->with('success', 'Status pelanggan diperbarui.');
    }

    public function destroy(Location $customer)
    {
        $used = DB::table('assets')->where('location_id', $customer->id)->count() + DB::table('employees')->where('location_id', $customer->id)->count()
            + DB::table('surveys')->where('location_id', $customer->id)->count() + DB::table('pm_schedules')->where('location_id', $customer->id)->count()
            + DB::table('stock_transactions')->where('location_id', $customer->id)->count() + DB::table('checklists')->where('location_id', $customer->id)->count();
        if ($used > 0) {
            return back()->withErrors(["Pelanggan \"{$customer->name}\" tidak bisa dihapus karena masih dipakai oleh data lain. Nonaktifkan saja."]);
        }
        $name = $customer->name; $id = $customer->id; $region = $customer->region_id;
        DB::table('user_locations')->where('location_id', $id)->delete();
        $customer->delete();
        ActivityLog::record('hapus', 'Master Pelanggan', $id, "Menghapus pelanggan: {$name}", $region);

        return redirect()->route('master.pelanggan.index')->with('success', 'Pelanggan dihapus.');
    }
}
