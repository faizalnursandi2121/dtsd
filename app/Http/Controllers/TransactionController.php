<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Region;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\ExportHelper;
use App\Services\StockService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    private function query(Request $r, User $u)
    {
        $q = StockTransaction::with(['asset.subCategory', 'location.region', 'manager']);

        // Cakupan Admin dikunci dari server
        if (! $u->isSuperAdmin()) {
            $q->where('manager_id', $u->id)
                ->whereIn('location_id', $u->allowedLocationIds());
        } else {
            $q->when($r->query('region_id'), fn ($w, $v) => $w->whereIn('location_id', Location::where('region_id', $v)->select('id')))
                ->when($r->query('manager_id'), fn ($w, $v) => $w->where('manager_id', $v));
        }

        $q->when(in_array($r->query('type'), ['Masuk', 'Keluar'], true), fn ($w) => $w->where('type', $r->query('type')))
            ->when($r->query('from'), fn ($w, $v) => $w->whereDate('trx_date', '>=', $v))
            ->when($r->query('to'), fn ($w, $v) => $w->whereDate('trx_date', '<=', $v))
            ->when($r->query('location_id'), fn ($w, $v) => $w->where('location_id', $v));

        $s = trim((string) $r->query('q', ''));
        if ($s !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $s).'%';
            $q->where(fn ($w) => $w->where('notes', 'like', $like)->orWhereHas('asset', fn ($a) => $a->withTrashed()
                ->where(fn ($x) => $x->where('brand', 'like', $like)->orWhere('type', 'like', $like)->orWhere('serial_number', 'like', $like))));
        }

        return $q->orderByDesc('trx_date')->orderByDesc('id');
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $rows = $this->query($request, $u)->paginate(15)->withQueryString();
        $assets = Asset::with(['subCategory', 'location', 'manager'])->visibleTo($u)
            ->orderBy('sub_category_id')->orderBy('brand')->orderBy('type')->orderBy('location_id')->get();

        return view('transactions.index', [
            'rows' => $rows,
            'assetMap' => $assets->mapWithKeys(fn ($a) => [$a->id => [
                'label' => $a->label(), 'stok' => $a->quantity, 'unit' => $a->unit, 'lokasi' => $a->location->name,
                'pengelola' => $a->manager->name, 'serial' => (bool) $a->serial_number,
            ]])->all(),
            'regions' => $u->isSuperAdmin() ? Region::orderBy('name')->pluck('name', 'id')->all() : [],
            'locations' => Location::with('region')->when(! $u->isSuperAdmin(), fn ($q) => $q->whereIn('id', $u->allowedLocationIds()))->orderBy('region_id')->orderBy('name')->get(),
            'managers' => $u->isSuperAdmin() ? User::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:Masuk,Keluar'],
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'trx_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['type' => 'Jenis', 'asset_id' => 'Item', 'quantity' => 'Jumlah', 'trx_date' => 'Tanggal', 'notes' => 'Keterangan']);

        $asset = Asset::visibleTo($request->user())->whereKey($data['asset_id'])->first();
        abort_unless($asset, 403);

        $trx = StockService::apply($asset, $data['type'], (int) $data['quantity'], $data['trx_date'], $data['notes'] ?? null, $request->user());
        $asset->refresh();
        ActivityLog::record('transaksi', 'Stok', $trx->id, "Data {$data['type']} {$trx->quantity} {$asset->unit}: ".$asset->label()." (stok {$trx->stock_before} menjadi {$trx->stock_after})",
            $asset->location->region_id);

        return back()->with('success', "Data {$data['type']} berhasil disimpan. Stok sekarang {$trx->stock_after} {$asset->unit}.");
    }

    public function void(Request $request, int $id)
    {
        $data = $request->validate(['void_reason' => ['required', 'string', 'max:255']], [], ['void_reason' => 'Alasan pembatalan']);
        $trx = StockTransaction::findOrFail($id);
        StockService::void($trx, $data['void_reason'], $request->user());
        $trx->load('asset', 'location');
        ActivityLog::record('transaksi', 'Stok', $trx->id, "Membatalkan transaksi {$trx->type} {$trx->quantity}: ".$trx->asset->label().". Alasan: {$data['void_reason']}",
            $trx->location->region_id);

        return back()->with('success', 'Transaksi dibatalkan dan stok dikembalikan.');
    }

    public function export(Request $request)
    {
        $u = $request->user();
        $rows = $this->query($request, $u)->get()->map(fn ($t) => [
            $t->trx_date->format('d/m/Y'), $t->type, $t->asset?->label(), $t->quantity, $t->asset?->unit,
            $t->stock_before, $t->stock_after, $t->location->region->name, $t->location->name, $t->manager->name, $t->notes,
            $t->voided_at ? 'Dibatalkan: '.$t->void_reason : 'Berlaku',
        ])->all();
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        ActivityLog::record('ekspor', 'Stok', null, 'Ekspor riwayat Data Masuk & Keluar ('.strtoupper($fmt).')');

        return ExportHelper::respond($fmt, 'Riwayat Data Masuk & Keluar', [[
            'title' => 'Riwayat',
            'headings' => ['Tanggal', 'Jenis', 'Item', 'Jumlah', 'Satuan', 'Stok Sebelum', 'Stok Sesudah', 'Wilayah', 'Lokasi', 'User Pengelola', 'Keterangan', 'Status'],
            'rows' => $rows,
        ]], 'riwayat-masuk-keluar');
    }
}
