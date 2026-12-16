<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Location;
use App\Models\Region;
use App\Models\SubCategory;
use App\Models\User;
use App\Services\ExportHelper;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public const STATUSES = ['Installed', 'Idle', 'Stock'];

    private static function hasStatus(): bool
    {
        static $has = null;

        return $has ??= Schema::hasColumn('assets', 'status');
    }

    private const SORTS = [
        'wilayah' => 'r.name', 'sub' => 's.name', 'brand' => 'a.brand',
        'type' => 'a.type', 'total' => 'total', 'diperbarui' => 'diperbarui',
    ];

    /** Filter dari browser, dengan wilayah dan pengelola Admin dikunci dari server. */
    private function filters(Request $r, User $u): array
    {
        $cat = (int) ($r->query('category') ?: Category::orderBy('sort_order')->value('id'));

        return [
            'category' => $cat,
            'region_id' => $u->isSuperAdmin() ? $r->query('region_id') : $u->region_id,
            'manager_id' => $u->isSuperAdmin() ? $r->query('manager_id') : $u->id,
            'location_ids' => $u->allowedLocationIds(),
            'location_id' => $r->query('location_id'),
            'sub_category_id' => $r->query('sub_category_id'),
            'q' => trim((string) $r->query('q', '')),
            'status' => in_array($r->query('status'), self::STATUSES, true) ? $r->query('status') : null,
        ];
    }

    private function scopeOnly(int $category, User $u): array
    {
        return ['category' => $category, 'region_id' => $u->isSuperAdmin() ? null : $u->region_id,
            'manager_id' => $u->isSuperAdmin() ? null : $u->id, 'location_ids' => $u->allowedLocationIds(), 'location_id' => null, 'sub_category_id' => null, 'q' => '', 'status' => null];
    }

    private function joined(array $f)
    {
        $q = DB::table('assets as a')
            ->join('locations as l', 'l.id', '=', 'a.location_id')
            ->join('regions as r', 'r.id', '=', 'l.region_id')
            ->join('sub_categories as s', 's.id', '=', 'a.sub_category_id')
            ->join('categories as c', 'c.id', '=', 's.category_id')
            ->join('users as m', 'm.id', '=', 'a.manager_id')
            ->whereNull('a.deleted_at')
            ->where('c.id', $f['category']);
        foreach (['region_id' => 'l.region_id', 'manager_id' => 'a.manager_id', 'location_id' => 'a.location_id', 'sub_category_id' => 'a.sub_category_id'] as $k => $col) {
            if (! empty($f[$k])) {
                $q->where($col, $f[$k]);
            }
        }
        if (($f['location_ids'] ?? null) !== null) {
            $q->whereIn('a.location_id', $f['location_ids']);
        }
        if (! empty($f['status']) && self::hasStatus()) {
            $q->where('a.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $f['q']).'%';
            $q->where(fn ($w) => $w->where('a.brand', 'like', $like)->orWhere('a.type', 'like', $like)
                ->orWhere('a.serial_number', 'like', $like)->orWhere('a.notes', 'like', $like));
        }

        return $q;
    }

    private function recap(array $f, Request $r)
    {
        $col = self::SORTS[$r->query('sort')] ?? 'r.name';
        $dir = $r->query('dir') === 'desc' ? 'desc' : 'asc';

        return $this->joined($f)
            ->groupBy('r.id', 'r.name', 's.id', 's.name', 'a.brand', 'a.type', 'a.unit')
            ->selectRaw('r.id as region_id, r.name as wilayah, s.id as sub_id, s.name as sub, a.brand, a.type, a.unit, SUM(a.quantity) as total, COUNT(*) as baris, MAX(a.updated_at) as diperbarui'.(self::hasStatus()
                ? ", SUM(CASE WHEN a.status = 'Installed' THEN a.quantity ELSE 0 END) as n_installed, SUM(CASE WHEN a.status = 'Idle' THEN a.quantity ELSE 0 END) as n_idle, SUM(CASE WHEN a.status = 'Stock' THEN a.quantity ELSE 0 END) as n_stock" : ''))
            ->orderBy($col, $dir)->orderBy('s.name')->orderBy('a.brand')->orderBy('a.type');
    }

    private function options(User $u): array
    {
        $loc = Location::with('region')->where('is_active', true)->when(! $u->isSuperAdmin(), fn ($q) => $q->whereIn('id', $u->allowedLocationIds()))
            ->orderBy('region_id')->orderBy('name')->get();

        return [
            'regions' => $u->isSuperAdmin() ? Region::orderBy('name')->pluck('name', 'id')->all() : [],
            'locations' => $loc,
            'managers' => $u->isSuperAdmin() ? User::with('region')->where('is_active', true)->orderBy('name')->get() : collect(),
        ];
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $f = $this->filters($request, $u);
        $categories = Category::orderBy('sort_order')->get();
        $category = $categories->firstWhere('id', $f['category']) ?? $categories->first();
        abort_unless($category, 404);
        $f['category'] = $category->id;

        $rows = $this->recap($f, $request)->paginate(15)->withQueryString();
        $summary = $this->joined($f)->groupBy('a.unit')->selectRaw('a.unit, SUM(a.quantity) as total')->pluck('total', 'unit')->all();

        $statusSummary = ($category->uses_status && self::hasStatus())
            ? $this->joined(array_merge($f, ['status' => null]))->groupBy('a.status')->selectRaw('a.status, SUM(a.quantity) as total')->pluck('total', 'status')->all() : null;

        return view('assets.index', [
            'statusSummary' => $statusSummary,
            'categories' => $categories, 'category' => $category, 'rows' => $rows, 'f' => $f, 'summary' => $summary,
            'subs' => SubCategory::where('category_id', $category->id)->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
        ] + $this->options($u));
    }

    /** Rincian per baris untuk satu kelompok (dipakai tombol Detail). */
    public function detail(Request $request)
    {
        $u = $request->user();
        $request->validate(['category' => 'required|integer', 'region_id' => 'required|integer', 'sub_id' => 'required|integer', 'unit' => 'required']);
        // Foto hanya dibaca bila migrasi foto sudah dijalankan dan kategorinya memakai foto.
        $usesPhoto = Schema::hasColumn('categories', 'uses_photo') && Schema::hasTable('asset_photos')
            && (bool) Category::whereKey((int) $request->query('category'))->value('uses_photo');
        $photoCols = $usesPhoto ? [
            DB::raw('(select count(*) from asset_photos p where p.asset_id = a.id) as foto_count'),
            DB::raw('(select max(p.taken_on) from asset_photos p where p.asset_id = a.id) as foto_terakhir'),
        ] : [];
        $rows = $this->joined($this->scopeOnly((int) $request->query('category'), $u))
            ->where('l.region_id', $request->query('region_id'))
            ->where('a.sub_category_id', $request->query('sub_id'))
            ->where('a.brand', $request->query('brand'))
            ->where('a.type', $request->query('type'))
            ->where('a.unit', $request->query('unit'))
            ->orderBy('l.name')->orderBy('a.serial_number')
            ->get(['a.id', 'l.name as lokasi', 'm.name as pengelola', 'a.serial_number', 'a.quantity', 'a.unit',
                'a.item_condition', 'a.size', 'a.notes', 'a.updated_at', ...(self::hasStatus() ? ['a.status'] : []),
                DB::raw('(select count(*) from asset_photos p where p.asset_id = a.id) as foto_count'),
                DB::raw('(select max(p.taken_on) from asset_photos p where p.asset_id = a.id) as foto_terakhir')])
            ->map(fn ($x) => [
                'id' => $x->id, 'lokasi' => $x->lokasi, 'pengelola' => $x->pengelola, 'serial' => $x->serial_number,
                'jumlah' => $x->quantity, 'satuan' => $x->unit, 'kondisi' => $x->item_condition, 'status' => $x->status ?? null, 'ukuran' => $x->size,
                'keterangan' => $x->notes, 'diperbarui' => Carbon::parse($x->updated_at)->format('d/m/Y H:i'),
                'edit' => route('assets.edit', $x->id), 'hapus' => route('assets.destroy', $x->id),
                'foto' => $usesPhoto ? route('assets.photos', $x->id) : null, 'jumlah_foto' => (int) ($x->foto_count ?? 0),
                'foto_terakhir' => ($x->foto_terakhir ?? null) ? Carbon::parse($x->foto_terakhir)->format('d/m/Y') : null,
            ]);

        return response()->json($rows);
    }

    private function formData(User $u, Category $cat, ?Asset $asset = null): array
    {
        return [
            'category' => $cat, 'asset' => $asset,
            'subs' => SubCategory::where('category_id', $cat->id)->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'categories' => Category::orderBy('sort_order')->pluck('name', 'id')->all(),
        ] + $this->options($u);
    }

    private function authorizeAsset(Request $r, Asset $asset): void
    {
        abort_unless(Asset::visibleTo($r->user())->whereKey($asset->id)->exists(), 403);
    }

    public function create(Request $request)
    {
        $cat = Category::findOrFail($request->query('category') ?: Category::orderBy('sort_order')->value('id'));

        return view('assets.form', $this->formData($request->user(), $cat));
    }

    public function edit(Request $request, Asset $asset)
    {
        $this->authorizeAsset($request, $asset);

        return view('assets.form', $this->formData($request->user(), $asset->subCategory->category, $asset));
    }

    private function validated(Request $r, Category $cat, ?Asset $asset): array
    {
        $u = $r->user();
        $rules = [
            'sub_category_id' => ['required', Rule::exists('sub_categories', 'id')->where('category_id', $cat->id)->where('is_active', true)],
            'brand' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:100'],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
        if (! $asset) {
            $rules['quantity'] = ['required', 'integer', 'min:0', 'max:1000000'];
        }
        if ($cat->uses_serial) {
            $rules['serial_number'] = ['nullable', 'string', 'max:100', Rule::unique('assets', 'serial_active')->ignore($asset?->id)];
        }
        if ($cat->uses_unit) {
            $rules['unit'] = ['required', Rule::in(['Unit', 'Pack', 'Pcs', 'Meter', 'Box', 'Roll'])];
        }
        if ($cat->uses_min_stock) {
            $rules['min_stock'] = ['required', 'integer', 'min:0', 'max:1000000'];
        }
        if ($cat->uses_condition) {
            $rules['item_condition'] = ['required', Rule::in(['Baru', 'Baik', 'Rusak'])];
        }
        if ($cat->uses_status) {
            $rules['status'] = ['required', Rule::in(self::STATUSES)];
        }
        if ($cat->uses_size) {
            $rules['size'] = ['required', 'string', 'max:20'];
        }
        if ($u->isSuperAdmin()) {
            $rules['manager_id'] = ['required', Rule::exists('users', 'id')->where('is_active', true)];
        }

        $validator = Validator::make($r->all(), $rules, [
            'serial_number.unique' => 'Serial Number sudah terdaftar pada asset lain.',
        ], [
            'sub_category_id' => 'Sub Kategori', 'brand' => 'Merek', 'type' => 'Type', 'location_id' => 'Lokasi',
            'notes' => 'Keterangan', 'quantity' => 'Jumlah', 'serial_number' => 'Serial Number', 'unit' => 'Satuan',
            'min_stock' => 'Stok Minimum', 'item_condition' => 'Kondisi', 'size' => 'Ukuran', 'status' => 'Status', 'manager_id' => 'User Pengelola',
        ]);

        $validator->after(function ($v) use ($r, $u, $asset) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $loc = Location::find($r->input('location_id'));
            $manager = $u->isSuperAdmin() ? User::find($r->input('manager_id')) : $u;
            if (! $u->isSuperAdmin() && ! $u->canUseLocation($loc->id)) {
                $v->errors()->add('location_id', 'Anda hanya bisa memakai lokasi yang ditugaskan kepada Anda.');
            } elseif ($manager->role === 'admin' && ! $manager->canUseLocation($loc->id)) {
                $v->errors()->add('location_id', 'Lokasi ini belum ditugaskan ke pengelola ('.$manager->name.'). Atur di menu Kelola User.');
            }
            if ($asset && $r->filled('serial_number') && $asset->quantity > 1) {
                $v->errors()->add('serial_number', 'Jumlah asset ini lebih dari 1, sehingga tidak bisa diberi Serial Number. Catat satu baris per unit.');
            }
        });

        $d = $validator->validate();
        $out = [
            'sub_category_id' => $d['sub_category_id'], 'brand' => trim($d['brand']), 'type' => trim($d['type'] ?? '') ?: '-',
            'location_id' => $d['location_id'], 'notes' => $d['notes'] ?? null,
            'manager_id' => $u->isSuperAdmin() ? $d['manager_id'] : $u->id,
            'serial_number' => $cat->uses_serial ? (trim($d['serial_number'] ?? '') ?: null) : null,
            'unit' => $cat->uses_unit ? $d['unit'] : 'Unit',
            'min_stock' => $cat->uses_min_stock ? $d['min_stock'] : null,
            'item_condition' => $cat->uses_condition ? $d['item_condition'] : null,
            'size' => $cat->uses_size ? $d['size'] : null,
        ] + ($cat->uses_status ? ['status' => $d['status']] : []);
        if (! $asset) {
            $out['quantity'] = $out['serial_number'] ? 1 : (int) $d['quantity'];
        }

        return $out;
    }

    public function store(Request $request)
    {
        $cat = Category::findOrFail($request->input('category_id'));
        $data = $this->validated($request, $cat, null);
        $withPhotos = $cat->uses_photo && $request->hasFile('photos');
        if ($withPhotos) {
            $request->validate(AssetPhotoController::rules());
        }
        $qty = $data['quantity'];
        $data['quantity'] = 0;

        $asset = DB::transaction(function () use ($data, $qty, $request) {
            $a = Asset::create($data);
            if ($qty > 0) {
                StockService::apply($a, 'Masuk', $qty, now()->toDateString(), 'Stok awal', $request->user());
            }

            return $a->fresh();
        });
        ActivityLog::record('tambah', 'Asset', $asset->id, 'Menambah asset: '.$asset->label().' · jumlah '.$asset->quantity,
            $asset->location->region_id, null, $asset->toArray());
        if ($withPhotos) {
            AssetPhotoController::save($asset, $request->file('photos'), $request->input('caption'), $request->input('taken_on'), $request->user());
        }

        return redirect()->route('assets.index', ['category' => $cat->id])->with('success', 'Asset berhasil ditambahkan.');
    }

    public function update(Request $request, Asset $asset)
    {
        $this->authorizeAsset($request, $asset);
        $cat = $asset->subCategory->category;
        $data = $this->validated($request, $cat, $asset);
        $old = $asset->toArray();
        $asset->update($data);
        $asset->refresh();
        ActivityLog::record('ubah', 'Asset', $asset->id, 'Mengubah asset: '.$asset->label(), $asset->location->region_id, $old, $asset->toArray());

        return redirect()->route('assets.index', ['category' => $cat->id])->with('success', 'Asset berhasil diperbarui.');
    }

    public function destroy(Request $request, Asset $asset)
    {
        $this->authorizeAsset($request, $asset);
        $cat = $asset->subCategory->category_id;
        $old = $asset->toArray();
        $asset->delete();
        ActivityLog::record('hapus', 'Asset', $asset->id, 'Menghapus asset: '.$asset->label(), $asset->location->region_id, $old);

        return redirect()->route('assets.index', ['category' => $cat])->with('success', 'Asset berhasil dihapus. Riwayat transaksinya tetap tersimpan.');
    }

    public function export(Request $request)
    {
        $u = $request->user();
        $f = $this->filters($request, $u);
        $cat = Category::findOrFail($f['category']);
        $f['category'] = $cat->id;
        $fmt = fn ($d) => Carbon::parse($d)->format('d/m/Y H:i');

        $us = $cat->uses_status && self::hasStatus();
        $rekap = $this->recap($f, $request)->get()->map(fn ($x) => array_merge([
            $x->wilayah, $x->sub, $x->brand, $x->type, $x->unit, (int) $x->total],
            $us ? [(int) $x->n_installed, (int) $x->n_idle, (int) $x->n_stock] : [],
            [(int) $x->baris, $fmt($x->diperbarui)]))->all();
        $rincian = $this->joined($f)->orderBy('r.name')->orderBy('l.name')->orderBy('s.name')->orderBy('a.brand')->orderBy('a.serial_number')
            ->get(['r.name as wilayah', 'l.name as lokasi', 's.name as sub', 'a.brand', 'a.type', 'a.serial_number', 'a.quantity', 'a.unit',
                'a.item_condition', 'a.size', 'm.name as pengelola', 'a.notes', 'a.updated_at', ...($us ? ['a.status'] : [])])
            ->map(fn ($x) => array_merge([$x->wilayah, $x->lokasi, $x->sub, $x->brand, $x->type, $x->serial_number, $x->quantity, $x->unit,
                $x->item_condition], $us ? [$x->status] : [], [$x->size, $x->pengelola, $x->notes, $fmt($x->updated_at)]))->all();

        ActivityLog::record('ekspor', 'Asset', null, "Ekspor asset {$cat->name} (".strtoupper($request->query('format') === 'pdf' ? 'pdf' : 'xlsx').')');

        return ExportHelper::respond($request->query('format') === 'pdf' ? 'pdf' : 'xlsx', "Data Asset: {$cat->name}", [
            ['title' => 'Rekap', 'headings' => array_merge(['Wilayah', 'Sub Kategori', 'Merek', 'Type', 'Satuan', 'Total Jumlah'], $us ? ['Installed', 'Idle', 'Stock'] : [], ['Jumlah Baris', 'Terakhir Diperbarui']), 'rows' => $rekap],
            ['title' => 'Rincian', 'headings' => array_merge(['Wilayah', 'Lokasi', 'Sub Kategori', 'Merek', 'Type', 'Serial Number', 'Jumlah', 'Satuan', 'Kondisi'], $us ? ['Status'] : [], ['Ukuran', 'User Pengelola', 'Keterangan', 'Diperbarui']), 'rows' => $rincian],
        ], 'data-asset-'.\Illuminate\Support\Str::slug($cat->name));
    }
}
