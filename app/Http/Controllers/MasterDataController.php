<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Region;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** CRUD master data: wilayah, field layanan, kategori, sub kategori. Rute dibatasi middleware role:super_admin. */
class MasterDataController extends Controller
{
    private function cfg(string $e): array
    {
        return match ($e) {
            'wilayah' => [
                'model' => Region::class, 'title' => 'Wilayah', 'with' => [], 'order' => ['name'], 'active' => true,
                'fields' => [['key' => 'name', 'label' => 'Nama wilayah', 'type' => 'text']],
                'columns' => ['Nama' => fn ($r) => $r->name,
                    'Jumlah pelanggan' => fn ($r) => DB::table('locations')->where('region_id', $r->id)->count()],
            ],
            'kategori' => [
                'model' => Category::class, 'title' => 'Kategori', 'with' => [], 'order' => ['sort_order', 'name'], 'active' => false,
                'fields' => [
                    ['key' => 'name', 'label' => 'Nama kategori', 'type' => 'text'],
                    ['key' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number'],
                    ['key' => 'uses_serial', 'label' => 'Memakai Serial Number', 'type' => 'check'],
                    ['key' => 'uses_condition', 'label' => 'Memakai Kondisi (Baru/Baik/Rusak)', 'type' => 'check'],
                    ['key' => 'uses_unit', 'label' => 'Memakai Satuan', 'type' => 'check'],
                    ['key' => 'uses_min_stock', 'label' => 'Memakai Stok Minimum', 'type' => 'check'],
                    ['key' => 'uses_size', 'label' => 'Memakai Ukuran', 'type' => 'check'],
                ],
                'columns' => ['Nama' => fn ($r) => $r->name, 'Field tambahan' => function ($r) {
                    $p = [];
                    foreach (['uses_serial' => 'Serial Number', 'uses_condition' => 'Kondisi', 'uses_unit' => 'Satuan', 'uses_min_stock' => 'Stok Minimum', 'uses_size' => 'Ukuran'] as $k => $l) {
                        if ($r->$k) { $p[] = $l; }
                    }
                    return $p ? implode(', ', $p) : '-';
                }],
            ],
            'subkategori' => [
                'model' => SubCategory::class, 'title' => 'Sub Kategori', 'with' => ['category'], 'order' => ['category_id', 'name'], 'active' => true,
                'fields' => [
                    ['key' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'options' => fn () => Category::orderBy('sort_order')->pluck('name', 'id')->all()],
                    ['key' => 'name', 'label' => 'Nama sub kategori', 'type' => 'text'],
                ],
                'columns' => ['Kategori' => fn ($r) => $r->category?->name, 'Nama' => fn ($r) => $r->name],
            ],
        };
    }

    private function rules(string $e, Request $request, ?int $id = null): array
    {
        return match ($e) {
            'wilayah' => ['name' => ['required', 'string', 'max:100', Rule::unique('regions', 'name')->ignore($id)]],
            'kategori' => [
                'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($id)],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ],
            'subkategori' => [
                'category_id' => ['required', 'exists:categories,id'],
                'name' => ['required', 'string', 'max:100',
                    Rule::unique('sub_categories', 'name')->where('category_id', $request->input('category_id'))->ignore($id)],
            ],
        };
    }

    private function payload(string $e, Request $request, array $cfg): array
    {
        $data = $request->validate($this->rules($e, $request, $request->route('id') ? (int) $request->route('id') : null));
        foreach ($cfg['fields'] as $f) {
            if ($f['type'] === 'check') {
                $data[$f['key']] = $request->boolean($f['key']);
            }
        }
        if ($e === 'kategori') {
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }

        return $data;
    }

    private function regionOf(string $e, $row): ?int
    {
        return match ($e) {
            'wilayah' => $row->id,
            default => null,
        };
    }

    /** Teks alasan jika data masih dipakai; null jika bebas dihapus. */
    private function usedBy(string $e, $row): ?string
    {
        $n = match ($e) {
            'wilayah' => DB::table('locations')->where('region_id', $row->id)->count()
                + DB::table('users')->where('region_id', $row->id)->count(),
            'kategori' => DB::table('sub_categories')->where('category_id', $row->id)->count(),
            'subkategori' => DB::table('assets')->where('sub_category_id', $row->id)->count(),
        };

        return $n > 0 ? 'masih dipakai oleh data lain' : null;
    }

    public function index(Request $request, string $entity)
    {
        $cfg = $this->cfg($entity);
        $q = trim((string) $request->query('q', ''));
        $query = $cfg['model']::with($cfg['with']);
        if ($q !== '') {
            $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%');
        }
        foreach ($cfg['order'] as $col) {
            $query->orderBy($col);
        }
        $rows = $query->paginate(15)->withQueryString();

        return view('master.index', [
            'entity' => $entity, 'cfg' => $cfg, 'rows' => $rows, 'q' => $q,
            'options' => collect($cfg['fields'])->where('type', 'select')->mapWithKeys(fn ($f) => [$f['key'] => ($f['options'])()])->all(),
        ]);
    }

    public function store(Request $request, string $entity)
    {
        $cfg = $this->cfg($entity);
        $row = $cfg['model']::create($this->payload($entity, $request, $cfg));
        ActivityLog::record('tambah', "Master {$cfg['title']}", $row->id, "Menambah {$cfg['title']}: {$row->name}", $this->regionOf($entity, $row), null, $row->toArray());

        return back()->with('success', "{$cfg['title']} berhasil ditambahkan.");
    }

    public function update(Request $request, string $entity, int $id)
    {
        $cfg = $this->cfg($entity);
        $row = $cfg['model']::findOrFail($id);
        $old = $row->toArray();
        $row->update($this->payload($entity, $request, $cfg));
        ActivityLog::record('ubah', "Master {$cfg['title']}", $row->id, "Mengubah {$cfg['title']}: {$row->name}", $this->regionOf($entity, $row), $old, $row->fresh()->toArray());

        return back()->with('success', "{$cfg['title']} berhasil diperbarui.");
    }

    public function toggle(string $entity, int $id)
    {
        $cfg = $this->cfg($entity);
        abort_unless($cfg['active'], 404);
        $row = $cfg['model']::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
        $status = $row->is_active ? 'mengaktifkan' : 'menonaktifkan';
        ActivityLog::record('ubah', "Master {$cfg['title']}", $row->id, ucfirst($status)." {$cfg['title']}: {$row->name}", $this->regionOf($entity, $row));

        return back()->with('success', "{$cfg['title']} berhasil ".($row->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(string $entity, int $id)
    {
        $cfg = $this->cfg($entity);
        $row = $cfg['model']::findOrFail($id);
        if ($alasan = $this->usedBy($entity, $row)) {
            $saran = $cfg['active'] ? ' Nonaktifkan saja.' : '';

            return back()->withErrors(["{$cfg['title']} \"{$row->name}\" tidak bisa dihapus karena {$alasan}.{$saran}"]);
        }
        $region = $this->regionOf($entity, $row);
        $old = $row->toArray();
        $row->delete();
        ActivityLog::record('hapus', "Master {$cfg['title']}", $id, "Menghapus {$cfg['title']}: {$old['name']}", $region, $old);

        return back()->with('success', "{$cfg['title']} berhasil dihapus.");
    }
}
