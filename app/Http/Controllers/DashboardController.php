<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\PasswordResetRequest;
use App\Models\Region;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Wilayah dan pengelola Admin dikunci dari server, abaikan kiriman browser. */
    private function filters(Request $r, User $u): array
    {
        return [
            'region_id' => $u->isSuperAdmin() ? $r->query('region_id') : $u->region_id,
            'manager_id' => $u->isSuperAdmin() ? $r->query('manager_id') : $u->id,
            'location_ids' => $u->allowedLocationIds(),
            'location_id' => $r->query('location_id'),
            'category_id' => $r->query('category_id'),
            'sub_category_id' => $r->query('sub_category_id'),
        ];
    }

    private function base(array $f)
    {
        $q = DB::table('assets as a')
            ->join('locations as l', 'l.id', '=', 'a.location_id')
            ->join('regions as r', 'r.id', '=', 'l.region_id')
            ->join('sub_categories as s', 's.id', '=', 'a.sub_category_id')
            ->join('categories as c', 'c.id', '=', 's.category_id')
            ->join('users as m', 'm.id', '=', 'a.manager_id')
            ->whereNull('a.deleted_at');
        foreach (['region_id' => 'l.region_id', 'manager_id' => 'a.manager_id', 'location_id' => 'a.location_id',
            'category_id' => 'c.id', 'sub_category_id' => 'a.sub_category_id'] as $k => $col) {
            if (! empty($f[$k])) {
                $q->where($col, $f[$k]);
            }
        }

        if (($f['location_ids'] ?? null) !== null) {
            $q->whereIn('a.location_id', $f['location_ids']);
        }

        return $q;
    }

    /** Kalender jadwal PM milik teknisi (Admin) pada bulan terpilih. */
    private function pmCalendar(Request $request, $u): ?array
    {
        if ($u->isSuperAdmin()) {
            return null;
        }
        try {
            $m = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('pm_bulan')) ? \Carbon\Carbon::createFromFormat('Y-m-d', $request->query('pm_bulan').'-01')->startOfDay() : now()->startOfMonth();
            $s = $m->copy()->startOfMonth(); $e = $m->copy()->endOfMonth();
            $items = \App\Models\PmSchedule::with('location')->whereHas('technicians', fn ($w) => $w->where('users.id', $u->id))->where('status', '!=', 'Dibatalkan')
                ->where(fn ($q) => $q->whereBetween('planned_date', [$s, $e])->orWhereBetween('realized_date', [$s, $e]))
                ->orderBy('planned_date')->get();
            $days = [];
            foreach ($items as $i) {
                $d = ($i->status === 'Selesai' && $i->realized_date ? $i->realized_date : $i->planned_date)->day;
                $days[$d][] = $i;
            }

            return ['month' => $m, 'items' => $items, 'days' => $days];
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function __invoke(Request $request)
    {
        $u = $request->user();
        $f = $this->filters($request, $u);
        $cats = Category::orderBy('sort_order')->get();

        // Kartu: total per kategori. Consumables dihitung per satuan karena satuannya berbeda.
        $sums = $this->base($f)->groupBy('c.id', 'a.unit')->selectRaw('c.id as cid, a.unit, SUM(a.quantity) as total')->get()->groupBy('cid');
        $cards = []; $grand = 0;
        foreach ($cats as $c) {
            $rows = $sums->get($c->id, collect());
            if ($c->uses_unit) {
                $parts = $rows->filter(fn ($x) => $x->total > 0)->map(fn ($x) => number_format($x->total, 0, ',', '.').' '.$x->unit)->all();
                $cards[] = ['name' => $c->name, 'value' => $parts ? implode(' · ', $parts) : '0', 'consumable' => true];
            } else {
                $t = (int) $rows->sum('total');
                $grand += $t;
                $cards[] = ['name' => $c->name, 'value' => number_format($t, 0, ',', '.'), 'consumable' => false];
            }
        }

        // Grafik: tanpa Consumables
        $perRegion = $this->base($f)->where('c.uses_unit', false)->groupBy('r.id', 'r.name')
            ->selectRaw('r.name as label, SUM(a.quantity) as total')->orderBy('r.name')->get();
        $perCategory = $this->base($f)->where('c.uses_unit', false)->groupBy('c.id', 'c.name', 'c.sort_order')
            ->selectRaw('c.name as label, SUM(a.quantity) as total')->orderBy('c.sort_order')->get()->filter(fn ($x) => $x->total > 0)->values();

        // Detail barang per kategori (untuk ikon detail di kartu): sub kategori + merk + tipe + satuan yang sama dijumlahkan.
        $perSub = $this->base($f)->groupBy('c.id', 'c.name', 'c.sort_order', 's.id', 's.name', 'a.brand', 'a.type', 'a.unit')
            ->selectRaw("c.id as cid, c.name as kategori, s.name as sub, a.brand, a.type, a.unit, SUM(a.quantity) as total, GROUP_CONCAT(DISTINCT l.name ORDER BY l.name SEPARATOR ', ') as lokasi")
            ->havingRaw('SUM(a.quantity) > 0')
            ->orderBy('s.name')->orderBy('a.brand')->orderBy('a.type')->get()->groupBy('cid');

        // Tabel rekap: wilayah x pengelola, kolom per kategori
        $raw = $this->base($f)->groupBy('r.id', 'r.name', 'm.id', 'm.name', 'c.id', 'a.unit')
            ->selectRaw('r.name as wilayah, m.name as pengelola, c.id as cid, a.unit, SUM(a.quantity) as total')
            ->orderBy('r.name')->orderBy('m.name')->get();
        $recap = [];
        $consumableIds = $cats->where('uses_unit', true)->pluck('id')->all();
        foreach ($raw as $x) {
            $key = $x->wilayah.'|'.$x->pengelola;
            $recap[$key] ??= ['wilayah' => $x->wilayah, 'pengelola' => $x->pengelola, 'cells' => [], 'total' => 0];
            $recap[$key]['cells'][$x->cid][$x->unit] = ($recap[$key]['cells'][$x->cid][$x->unit] ?? 0) + (int) $x->total;
            if (! in_array($x->cid, $consumableIds, true)) {
                $recap[$key]['total'] += (int) $x->total;
            }
        }
        $recap = array_values($recap);

        // Peringatan
        $cols = ['c.name as kategori', 's.name as sub', 'a.brand', 'a.type', 'a.serial_number', 'a.quantity', 'a.unit', 'a.min_stock', 'a.size', 'l.name as lokasi', 'm.name as pengelola', 'r.name as wilayah'];
        $low = $this->base($f)->where('c.uses_min_stock', true)->whereNotNull('a.min_stock')->whereColumn('a.quantity', '<', 'a.min_stock')
            ->orderBy('r.name')->orderBy('s.name')->get($cols);
        $broken = $this->base($f)->where('c.uses_condition', true)->where('a.item_condition', 'Rusak')
            ->orderBy('c.sort_order')->orderBy('r.name')->orderBy('s.name')->get($cols)->groupBy('kategori');

        // Karyawan: mengikuti filter Wilayah dan Lokasi
        $emp = DB::table('employees as e')->join('locations as l', 'l.id', '=', 'e.location_id')->join('regions as r', 'r.id', '=', 'l.region_id')
            ->when($f['region_id'], fn ($q, $v) => $q->where('l.region_id', $v))
            ->when($f['location_id'], fn ($q, $v) => $q->where('e.location_id', $v))
            ->groupBy('r.id', 'r.name', 'l.id', 'l.name')
            ->selectRaw("r.name as wilayah, l.name as lokasi, COUNT(*) as total, SUM(CASE WHEN e.status = 'Aktif' THEN 1 ELSE 0 END) as aktif")
            ->orderBy('r.name')->orderBy('l.name')->get();
        $empTotal = (int) $emp->sum('total'); $empActive = (int) $emp->sum('aktif');

        $locations = Location::with('region')->when($f['region_id'], fn ($q, $v) => $q->where('region_id', $v))->when($f['location_ids'] !== null, fn ($q) => $q->whereIn('id', $f['location_ids']))->orderBy('region_id')->orderBy('name')->get();
        $subs = SubCategory::with('category')->when($f['category_id'], fn ($q, $v) => $q->where('category_id', $v))->orderBy('category_id')->orderBy('name')->get();

        return view('dashboard', [
            'pmCal' => $this->pmCalendar($request, $u),
            'f' => $f, 'isSA' => $u->isSuperAdmin(), 'cats' => $cats, 'cards' => $cards, 'grand' => $grand,
            'perRegion' => $perRegion, 'perCategory' => $perCategory, 'recap' => $recap, 'perSub' => $perSub,
            'low' => $low, 'broken' => $broken,
            'emp' => $emp, 'empTotal' => $empTotal, 'empActive' => $empActive,
            'regions' => $u->isSuperAdmin() ? Region::orderBy('name')->pluck('name', 'id')->all() : [],
            'managers' => $u->isSuperAdmin() ? User::where('is_active', true)->orderBy('name')->get() : collect(),
            'locations' => $locations, 'subs' => $subs,
            'pendingResets' => $u->isSuperAdmin() ? PasswordResetRequest::where('status', 'menunggu')->count() : 0,
            'filtered' => collect(['location_id', 'category_id', 'sub_category_id'])->contains(fn ($k) => filled($f[$k]))
                || ($u->isSuperAdmin() && (filled($f['region_id']) || filled($f['manager_id']))),
        ]);
    }
}
