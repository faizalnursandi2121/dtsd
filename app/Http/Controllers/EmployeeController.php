<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Region;
use App\Models\User;
use App\Services\ExportHelper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private const SORTS = ['nrp' => 'employees.nrp', 'nama' => 'employees.full_name', 'lokasi' => 'locations.name', 'status' => 'employees.status', 'jabatan' => 'employees.job_title'];

    /** Semua user (Super Admin dan Admin) boleh melihat semua wilayah; filter wilayah dari tab. */
    private function regionScope(Request $r, User $u): ?int
    {
        return (int) $r->query('region_id') ?: null;
    }

    private function base(?int $region)
    {
        return Employee::query()
            ->join('locations', 'locations.id', '=', 'employees.location_id')
            ->join('regions', 'regions.id', '=', 'locations.region_id')
            ->select('employees.*', 'locations.name as loc_name', 'regions.name as region_name', 'locations.region_id as region_id')
            ->when($region, fn ($w, $v) => $w->where('locations.region_id', $v));
    }

    private function filtered(Request $r, User $u)
    {
        $q = $this->base($this->regionScope($r, $u))
            ->when($r->query('location_id'), fn ($w, $v) => $w->where('employees.location_id', $v))
            ->when(in_array($r->query('status'), ['Aktif', 'Nonaktif'], true), fn ($w) => $w->where('employees.status', $r->query('status')))
            ->when(in_array($r->query('job_title'), Employee::JOB_TITLES, true), fn ($w) => $w->where('employees.job_title', $r->query('job_title')));
        $s = trim((string) $r->query('q', ''));
        if ($s !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $s).'%';
            $q->where(fn ($w) => $w->where('employees.nrp', 'like', $like)->orWhere('employees.full_name', 'like', $like)->orWhere('employees.job_title', 'like', $like)
                ->orWhere('employees.whatsapp', 'like', $like)->orWhere('employees.email', 'like', $like));
        }

        return $q;
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $region = $this->regionScope($request, $u);
        $col = self::SORTS[$request->query('sort')] ?? 'employees.nrp';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $q = $this->filtered($request, $u);
        if ($request->query('sort') === 'jabatan') {
            // Urut menurut tingkat jabatan (Manager lebih dulu), bukan abjad.
            $q->orderByRaw("CASE employees.job_title WHEN 'SD Manager' THEN 1 WHEN 'SD Supervisor' THEN 2 WHEN 'SD Coordinator' THEN 3 ELSE 4 END ".$dir)->orderBy('employees.full_name');
        } else {
            $q->orderBy($col, $dir);
        }
        $rows = $q->paginate(15)->withQueryString();

        $scope = $this->base($region ? (int) $region : null);
        $counts = ['total' => (clone $scope)->count(), 'aktif' => (clone $scope)->where('employees.status', 'Aktif')->count()];
        $counts['nonaktif'] = $counts['total'] - $counts['aktif'];

        return view('employees.index', [
            'rows' => $rows, 'counts' => $counts, 'region' => $region, 'jobTitles' => Employee::JOB_TITLES,
            'regions' => Region::orderBy('name')->pluck('name', 'id')->all(),
            'locations' => Location::with('region')->where('is_active', true)->when($region, fn ($q, $v) => $q->where('region_id', $v))->orderBy('region_id')->orderBy('name')->get(),
            'formLocations' => Location::with('region')->where('is_active', true)->orderBy('region_id')->orderBy('name')->get(),
        ]);
    }

    private function rules(?int $id = null): array
    {
        return [
            'nrp' => ['required', 'string', 'max:30', Rule::unique('employees', 'nrp')->ignore($id)],
            'full_name' => ['required', 'string', 'max:150'],
            'job_title' => ['required', Rule::in(Employee::JOB_TITLES)],
            'whatsapp' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
            'email' => ['required', 'email', 'max:190'],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ];
    }

    private function payload(Request $r, ?int $id = null): array
    {
        $r->merge(['whatsapp' => preg_replace('/[\s\-().]/', '', (string) $r->input('whatsapp')), 'nrp' => trim((string) $r->input('nrp'))]);

        return $r->validate($this->rules($id), ['whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890 atau +6281234567890.', 'nrp.unique' => 'NRP sudah terdaftar.', 'job_title.in' => 'Jabatan tidak valid. Pilih dari daftar.'],
            ['nrp' => 'NRP', 'full_name' => 'Nama Lengkap', 'job_title' => 'Jabatan', 'whatsapp' => 'No WhatsApp', 'location_id' => 'Lokasi penempatan', 'status' => 'Status']);
    }

    public function store(Request $request)
    {
        $e = Employee::create($this->payload($request));
        ActivityLog::record('tambah', 'Karyawan', $e->id, "Menambah karyawan: {$e->nrp} {$e->full_name}", $e->location->region_id, null, $e->toArray());

        return back()->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee)
    {
        $old = $employee->toArray();
        $employee->update($this->payload($request, $employee->id));
        ActivityLog::record('ubah', 'Karyawan', $employee->id, "Mengubah karyawan: {$employee->nrp} {$employee->full_name}", $employee->location->region_id, $old, $employee->fresh()->toArray());

        return back()->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        $old = $employee->toArray();
        $regionId = $employee->location->region_id;
        $employee->delete();
        ActivityLog::record('hapus', 'Karyawan', $old['id'], "Menghapus karyawan: {$old['nrp']} {$old['full_name']}", $regionId, $old);

        return back()->with('success', 'Karyawan berhasil dihapus.');
    }

    public function export(Request $request)
    {
        $u = $request->user();
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        $rows = $this->filtered($request, $u)->orderBy('regions.name')->orderBy('employees.nrp')->get()
            ->map(fn ($e) => [$e->nrp, $e->full_name, $e->job_title, $e->whatsapp, $e->email, $e->region_name, $e->loc_name, $e->status])->all();
        ActivityLog::record('ekspor', 'Karyawan', null, 'Ekspor Data Karyawan ('.strtoupper($fmt).')');

        return ExportHelper::respond($fmt, 'Data Karyawan', [[
            'title' => 'Karyawan', 'headings' => ['NRP', 'Nama Lengkap', 'Jabatan', 'No WhatsApp', 'Email', 'Wilayah', 'Lokasi', 'Status'], 'rows' => $rows,
        ]], 'data-karyawan');
    }
}
