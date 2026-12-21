@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
@php
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $icons = ['wifi', 'usb', 'cable', 'wrench', 'hard-hat'];
    $catIcon = fn ($i) => ['network', 'usb', 'cable', 'wrench', 'hard-hat'][$i] ?? 'package';
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
    $cellText = function ($cell) use ($fmt) {
        if (! $cell) return '-';
        return collect($cell)->map(fn ($v, $unit) => $fmt($v).' '.$unit)->implode(', ');
    };
    $brokenCount = $broken->flatten(1)->count();
@endphp

@if ($pendingResets > 0)
    <a href="{{ route('users.index') }}" class="mb-4 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 hover:bg-amber-100">
        <i data-lucide="key-round" class="h-5 w-5 shrink-0"></i><span><span class="font-semibold">{{ $pendingResets }}</span> permintaan reset password menunggu diproses.</span>
        <i data-lucide="chevron-right" class="ml-auto h-4 w-4"></i>
    </a>
@endif

{{-- Filter --}}
<details class="mb-5 bento-card p-3" open x-data="{ expanded: window.innerWidth >= 640 || @js($filtered) }" :open="expanded" @toggle="expanded = $el.open">
    <summary class="cursor-pointer text-sm font-semibold text-navy-900">Filter dashboard @if($filtered)<span class="font-normal text-slate-500">· aktif</span>@endif</summary>
<form method="GET" class="mt-3">
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
        @if ($isSA)
            <select name="region_id" aria-label="Wilayah" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected($f['region_id'] == $id)>{{ $n }}</option>@endforeach</select>
        @else
            <select disabled aria-label="Wilayah" class="{{ $sel }} bg-slate-100"><option>{{ auth()->user()->region->name }} (terkunci)</option></select>
        @endif
        <select name="location_id" aria-label="Lokasi" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($f['location_id'] == $l->id)>{{ ! $f['region_id'] ? $l->region->name.' · ' : '' }}{{ $l->name }}</option>@endforeach</select>
        @if ($isSA)
            <select name="manager_id" aria-label="Pengelola" class="{{ $sel }}"><option value="">Semua pengelola</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected($f['manager_id'] == $m->id)>{{ $m->name }}</option>@endforeach</select>
        @else
            <select disabled aria-label="Pengelola" class="{{ $sel }} bg-slate-100"><option>{{ auth()->user()->name }} (terkunci)</option></select>
        @endif
        <select name="category_id" aria-label="Kategori" class="{{ $sel }}"><option value="">Semua kategori</option>@foreach ($cats as $c)<option value="{{ $c->id }}" @selected($f['category_id'] == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <select name="sub_category_id" aria-label="Sub kategori" class="{{ $sel }}"><option value="">Semua sub kategori</option>@foreach ($subs as $s)<option value="{{ $s->id }}" @selected($f['sub_category_id'] == $s->id)>{{ ! $f['category_id'] ? $s->category->name.' · ' : '' }}{{ $s->name }}</option>@endforeach</select>
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
        @if ($filtered)<a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        <span class="text-xs text-slate-500">Daftar lokasi dan sub kategori menyesuaikan wilayah dan kategori setelah Terapkan.</span>
    </div>
</form>
</details>

@if (! empty($pmCal))
@include('dashboard._pm_calendar', ['cal' => $pmCal])
@endif

{{-- Kartu asset --}}
<div x-data="{ detail: null }" class="mb-5 grid grid-cols-2 gap-3.5 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-7">
    <div class="tile" style="background: #006b57">
        <div class="p-3.5 pb-4">
            <p class="font-mono text-3xl font-extrabold tracking-tight">{{ $fmt($grand) }}</p>
            <p class="mt-1 text-xs font-medium text-white">Total asset</p>
            <p class="mt-1 text-xs text-white">Tanpa Consumables (satuan berbeda)</p>
            <div class="tile-watermark"><i data-lucide="barcode" class="h-16 w-16"></i></div>
        </div>
        <a href="{{ route('assets.index') }}" class="tile-footer"><span>Lihat semua</span><i data-lucide="circle-arrow-right" class="h-3.5 w-3.5"></i></a>
    </div>
    @foreach ($cards as $i => $c)
        @php $rows = $perSub->get($cats[$i]->id, collect()); @endphp
        <div class="tile" style="background: {{ ['#a9134c', '#805000', '#514b91', '#805000', '#005b91'][$i % 5] }}">
            <div class="p-3.5 pb-4">
                <p class="font-mono {{ $c['consumable'] ? 'text-base leading-snug' : 'text-3xl' }} font-extrabold tracking-tight">{{ $c['value'] }}</p>
                <p class="mt-1 text-xs font-medium text-white">{{ $c['name'] }}@if ($c['consumable']) <span class="text-xs font-normal">· per satuan</span>@endif</p>
                <div class="tile-watermark"><i data-lucide="{{ $catIcon($i) }}" class="h-16 w-16"></i></div>
            </div>
            <button type="button" @click="detail = {{ $cats[$i]->id }}" title="Detail barang {{ $c['name'] }}" aria-label="Detail barang {{ $c['name'] }}" class="tile-footer"><span>Lihat detail</span><i data-lucide="circle-arrow-right" class="h-3.5 w-3.5"></i></button>
        </div>
        <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="detail === {{ $cats[$i]->id }}" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 sm:items-center sm:p-4" @mousedown.self="detail = null" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { detail = null }">
            <div class="max-h-[85vh] w-full max-w-3xl overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div><h3 class="font-semibold text-navy-900">Detail barang: {{ $c['name'] }}</h3><p class="text-xs text-slate-500">Mengikuti filter yang sedang aktif</p></div>
                    <button type="button" @click="detail = null" aria-label="Tutup" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>
                <div class="max-h-[65vh] overflow-y-auto">
                    @if ($rows->isEmpty())
                        <p class="p-8 text-center text-sm text-slate-500">Tidak ada barang untuk filter ini.</p>
                    @else
                        <table class="hidden min-w-full divide-y divide-slate-200 text-sm md:table">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Sub Kategori</th><th class="px-4 py-3">Merk</th><th class="px-4 py-3">Tipe</th><th class="px-4 py-3 text-right">Jumlah</th><th class="px-4 py-3">Satuan</th><th class="px-4 py-3">Lokasi</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $x)
                                    <tr><td class="px-4 py-3 font-medium text-navy-900">{{ $x->sub }}</td><td class="px-4 py-3">{{ $x->brand ?: '-' }}</td><td class="px-4 py-3">{{ $x->type ?: '-' }}</td><td class="px-4 py-3 text-right font-semibold text-navy-900">{{ $fmt($x->total) }}</td><td class="px-4 py-3">{{ $x->unit }}</td><td class="px-4 py-3">{{ $x->lokasi }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="divide-y divide-slate-100 md:hidden">
                            @foreach ($rows as $x)
                                <div class="flex items-center justify-between gap-3 px-4 py-3">
                                    <div><p class="font-semibold text-navy-900">{{ $x->sub }}</p><p class="text-sm text-slate-600">{{ collect([$x->brand, $x->type])->filter()->implode(' · ') ?: '-' }}</p><p class="text-xs text-slate-500">{{ $x->lokasi }}</p></div>
                                    <p class="text-lg font-bold text-navy-900">{{ $fmt($x->total) }} <span class="text-xs font-normal text-slate-500">{{ $x->unit }}</span></p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
    <div class="tile bg-[#0073B7]">
        <div class="p-3.5 pb-4">
            <p class="font-mono text-3xl font-extrabold tracking-tight">{{ $fmt($empTotal) }}</p>
            <p class="mt-1 text-xs font-medium text-white">Karyawan</p>
            <p class="mt-1 text-xs text-white">{{ $fmt($empActive) }} aktif</p>
            <div class="tile-watermark"><i data-lucide="users" class="h-16 w-16"></i></div>
        </div>
        <a href="{{ route('employees.index') }}" class="tile-footer"><span>Lihat semua</span><i data-lucide="circle-arrow-right" class="h-3.5 w-3.5"></i></a>
    </div>
</div>

{{-- Karyawan --}}
<h2 class="mb-2 text-sm font-semibold text-navy-900">Karyawan <span class="font-normal text-slate-500">(mengikuti filter Wilayah dan Lokasi)</span></h2>
<div class="mb-6 grid gap-4 lg:grid-cols-3">
    <div class="grid grid-cols-3 gap-3 lg:grid-cols-1">
        <div class="bento-card p-4 "><p class="text-xs text-slate-500">Total</p><p class="text-2xl font-bold text-navy-900">{{ $empTotal }}</p></div>
        <div class="bento-card p-4 "><p class="text-xs text-slate-500">Aktif</p><p class="text-2xl font-bold text-emerald-600">{{ $empActive }}</p></div>
        <div class="bento-card p-4 "><p class="text-xs text-slate-500">Nonaktif</p><p class="text-2xl font-bold text-slate-500">{{ $empTotal - $empActive }}</p></div>
    </div>
    <div class="overflow-hidden bento-card lg:col-span-2">
        <div class="max-h-72 overflow-auto">
            <table class="min-w-full text-sm">
                <thead class="sticky top-0 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-2.5">Wilayah</th><th class="px-4 py-2.5">Lokasi penempatan</th><th class="px-4 py-2.5 text-right">Aktif</th><th class="px-4 py-2.5 text-right">Nonaktif</th><th class="px-4 py-2.5 text-right">Total</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($emp as $e)
                        <tr><td class="px-4 py-2.5">{{ $e->wilayah }}</td><td class="px-4 py-2.5">{{ $e->lokasi }}</td><td class="px-4 py-2.5 text-right text-emerald-700">{{ $e->aktif }}</td><td class="px-4 py-2.5 text-right text-slate-500">{{ $e->total - $e->aktif }}</td><td class="px-4 py-2.5 text-right font-semibold">{{ $e->total }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada data karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Grafik --}}
<div class="mb-6 grid gap-4 lg:grid-cols-5">
    <div class="bento-card p-5  lg:col-span-3">
        <h3 class="text-sm font-semibold text-navy-900">Total asset per wilayah</h3>
        @if ($perRegion->isEmpty())<p class="py-16 text-center text-sm text-slate-500">Tidak ada data untuk filter ini.</p>
        @else
            @php
                $vals = $perRegion->pluck('total')->map(fn ($x) => (int) $x)->all();
                $max = max($vals); $step = max(1, (int) ceil($max / 4 / ($max > 20 ? 5 : 1)) * ($max > 20 ? 5 : 1)); $top = max(1, $step * (int) ceil($max / $step));
                $n = count($vals); $W = 600; $H = 260; $L = 34; $B = 38; $T = 16; $slot = ($W - $L) / $n; $bw = min(46, $slot * 0.6);
            @endphp
            <svg viewBox="0 0 {{ $W }} {{ $H }}" class="mt-3 h-64 w-full" role="img" aria-label="Grafik batang total asset per wilayah">
                @for ($g = 0; $g <= $top; $g += $step)
                    @php $y = $T + ($H - $B - $T) * (1 - $g / $top); @endphp
                    <line x1="{{ $L }}" x2="{{ $W }}" y1="{{ $y }}" y2="{{ $y }}" stroke="#e2e8f0" stroke-width="1"/>
                    <text x="{{ $L - 8 }}" y="{{ $y + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $g }}</text>
                @endfor
                @foreach ($perRegion as $k => $row)
                    @php $h = ($H - $B - $T) * ($vals[$k] / $top); $x = $L + $slot * $k + ($slot - $bw) / 2; @endphp
                    <g>
                        <title>{{ $row->label }}: {{ $vals[$k] }}</title>
                        <rect x="{{ $x }}" y="{{ $H - $B - $h }}" width="{{ $bw }}" height="{{ $h }}" rx="6" fill="#1d3c72"/>
                        <text x="{{ $x + $bw / 2 }}" y="{{ $H - $B - $h - 6 }}" text-anchor="middle" font-size="11" font-weight="600" fill="#0e2040">{{ $vals[$k] }}</text>
                        <text x="{{ $x + $bw / 2 }}" y="{{ $H - 16 }}" text-anchor="middle" font-size="11" fill="#475569">{{ \Illuminate\Support\Str::limit($row->label, 11, '…') }}</text>
                    </g>
                @endforeach
            </svg>
            <details class="mt-3 text-sm"><summary class="cursor-pointer font-medium text-navy-800">Lihat data per wilayah</summary><ul class="mt-2 space-y-1">@foreach ($perRegion as $row)<li>{{ $row->label }}: {{ $fmt($row->total) }}</li>@endforeach</ul></details>
        @endif
    </div>
    <div class="bento-card p-5  lg:col-span-2">
        <h3 class="text-sm font-semibold text-navy-900">Komposisi per kategori</h3>
        @if ($perCategory->isEmpty())<p class="py-16 text-center text-sm text-slate-500">Tidak ada data untuk filter ini.</p>
        @else
            @php
                $pal = ['#0e2040', '#3d65a9', '#14b8a6', '#f59e0b', '#8b5cf6', '#ef4444'];
                $sum = max(1, (int) $perCategory->sum('total')); $acc = 0;
            @endphp
            <div class="mt-3 flex flex-col items-center gap-4 sm:flex-row lg:flex-col xl:flex-row">
                <svg viewBox="0 0 42 42" class="h-44 w-44 shrink-0 -rotate-90" role="img" aria-label="Grafik donat komposisi asset per kategori">
                    <circle cx="21" cy="21" r="15.915" fill="none" stroke="#f1f5f9" stroke-width="6"/>
                    @foreach ($perCategory as $k => $row)
                        @php $pct = $row->total / $sum * 100; @endphp
                        <circle cx="21" cy="21" r="15.915" fill="none" stroke="{{ $pal[$k % count($pal)] }}" stroke-width="6" stroke-dasharray="{{ max(0, $pct - 0.6) }} {{ 100 - max(0, $pct - 0.6) }}" stroke-dashoffset="{{ -$acc }}"><title>{{ $row->label }}: {{ (int) $row->total }}</title></circle>
                        @php $acc += $pct; @endphp
                    @endforeach
                </svg>
                <ul class="w-full space-y-2 text-sm">
                    @foreach ($perCategory as $k => $row)
                        <li class="flex items-center justify-between gap-3"><span class="flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $pal[$k % count($pal)] }}"></span>{{ $row->label }}</span><span class="font-semibold text-navy-900">{{ $fmt($row->total) }} <span class="font-normal text-slate-400">· {{ round($row->total / $sum * 100) }}%</span></span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
<p class="-mt-4 mb-6 text-xs text-slate-500">Grafik tidak memasukkan Consumables.</p>

{{-- Peringatan --}}
<h2 class="mb-2 text-sm font-semibold text-navy-900">Peringatan</h2>
@if ($low->isEmpty() && $brokenCount === 0)
    <div class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"><i data-lucide="circle-check" class="h-5 w-5 shrink-0"></i> Tidak ada peringatan untuk filter ini.</div>
@else
    <div class="mb-6 space-y-4">
        @if ($low->isNotEmpty())
            <div class="rounded-xl border border-amber-200 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 rounded-t-xl"><i data-lucide="triangle-alert" class="h-4 w-4"></i> Consumables di bawah stok minimum ({{ $low->count() }})</div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($low as $x)
                        <li class="flex flex-col gap-1 px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                            <span><span class="font-medium">{{ $x->sub }}</span> · {{ $x->brand }} {{ $x->type !== '-' ? $x->type : '' }} <span class="text-xs text-slate-500">— {{ $x->lokasi }}, {{ $x->wilayah }}</span></span>
                            <span class="shrink-0 font-semibold text-amber-700">{{ $fmt($x->quantity) }} {{ $x->unit }} <span class="font-normal text-slate-500">(minimum {{ $fmt($x->min_stock) }})</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        @foreach ($broken as $kategori => $items)
            <div class="rounded-xl border border-red-200 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-900 rounded-t-xl"><i data-lucide="circle-alert" class="h-4 w-4"></i> {{ $kategori }} rusak ({{ $items->count() }} baris, {{ $fmt($items->sum('quantity')) }} unit)</div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($items as $x)
                        <li class="flex flex-col gap-1 px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                            <span><span class="font-medium">{{ $x->sub }}</span> · {{ $x->brand }} {{ $x->type !== '-' ? $x->type : '' }}@if($x->serial_number) <span class="text-xs text-slate-500">(SN {{ $x->serial_number }})</span>@endif @if($x->size)<span class="text-xs text-slate-500">ukuran {{ $x->size }}</span>@endif</span>
                            <span class="shrink-0 text-xs text-slate-500">{{ $x->lokasi }}, {{ $x->wilayah }} · {{ $x->pengelola }} · {{ $x->quantity }} unit</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
@endif

{{-- Tabel rekap --}}
<h2 class="mb-2 text-sm font-semibold text-navy-900">Rekap per wilayah dan pengelola</h2>
@if (empty($recap))
    <div class="bento-card p-8 text-center text-sm text-slate-500 ">Tidak ada data untuk filter ini.</div>
@else
    <div class="hidden overflow-x-auto bento-card md:block">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">User Pengelola</th>@foreach ($cats as $c)<th class="px-4 py-3 text-right">{{ $c->name }}</th>@endforeach<th class="px-4 py-3 text-right">Total</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($recap as $r)
                    <tr><td class="px-4 py-3">{{ $r['wilayah'] }}</td><td class="px-4 py-3">{{ $r['pengelola'] }}</td>
                        @foreach ($cats as $c)<td class="whitespace-nowrap px-4 py-3 text-right">{{ $cellText($r['cells'][$c->id] ?? null) }}</td>@endforeach
                        <td class="px-4 py-3 text-right font-semibold text-navy-900">{{ $fmt($r['total']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="space-y-3 md:hidden">
        @foreach ($recap as $r)
            <div class="bento-card p-4 ">
                <div class="flex items-start justify-between"><div><p class="font-semibold text-navy-900">{{ $r['wilayah'] }}</p><p class="text-sm text-slate-500">{{ $r['pengelola'] }}</p></div><p class="text-lg font-bold text-navy-900">{{ $fmt($r['total']) }}</p></div>
                <dl class="mt-2 space-y-1 text-sm">@foreach ($cats as $c)<div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $c->name }}</dt><dd class="text-right">{{ $cellText($r['cells'][$c->id] ?? null) }}</dd></div>@endforeach</dl>
            </div>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-slate-500">Kolom Total tidak memasukkan Consumables.</p>
@endif


@endsection
