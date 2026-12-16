<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Region;
use App\Models\User;
use App\Services\ExportHelper;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    private function listQuery(Request $request)
    {
        $u = $request->user();
        $q = ActivityLog::query()
            // Admin hanya melihat log wilayahnya, dikunci di server
            ->when(! $u->isSuperAdmin(), fn ($w) => $w->where('region_id', $u->region_id))
            ->when($u->isSuperAdmin() && $request->query('region_id'), fn ($w, $v) => $w->where('region_id', $v))
            ->when($u->isSuperAdmin() && $request->query('user_id'), fn ($w, $v) => $w->where('user_id', $v))
            ->when($request->query('action'), fn ($w, $v) => $w->where('action', $v))
            ->when($request->query('from'), fn ($w, $v) => $w->whereDate('created_at', '>=', $v))
            ->when($request->query('to'), fn ($w, $v) => $w->whereDate('created_at', '<=', $v));
        $s = trim((string) $request->query('q', ''));
        if ($s !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $s).'%';
            $q->where(fn ($w) => $w->where('description', 'like', $like)->orWhere('user_name', 'like', $like)->orWhere('subject_type', 'like', $like));
        }

        return $q;
    }

    public function export(Request $request)
    {
        $fmt = $request->query('format') === 'pdf' ? 'pdf' : 'xlsx';
        $regionNames = Region::pluck('name', 'id')->all();
        $rows = $this->listQuery($request)->orderByDesc('id')->limit(5000)->get()->map(fn ($l) => [
            $l->created_at?->format('d/m/Y H:i'), $l->user_name, $regionNames[$l->region_id] ?? '-', $l->action, $l->subject_type, $l->description,
        ])->all();

        return ExportHelper::respond($fmt, 'Log Aktivitas', [[
            'title' => 'Log Aktivitas', 'headings' => ['Waktu', 'Pengguna', 'Wilayah', 'Aksi', 'Objek', 'Keterangan'], 'rows' => $rows,
        ]], 'log-aktivitas');
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $q = $this->listQuery($request);

        $scope = ActivityLog::query()->when(! $u->isSuperAdmin(), fn ($w) => $w->where('region_id', $u->region_id));

        return view('logs.index', [
            'rows' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'actions' => (clone $scope)->distinct()->orderBy('action')->pluck('action')->all(),
            'regions' => $u->isSuperAdmin() ? Region::orderBy('name')->pluck('name', 'id')->all() : [],
            'users' => $u->isSuperAdmin() ? User::orderBy('name')->pluck('name', 'id')->all() : [],
            'regionNames' => Region::pluck('name', 'id')->all(),
        ]);
    }
}
