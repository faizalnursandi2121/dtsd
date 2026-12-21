@extends('layouts.app')
@section('title', 'Kuota PM')
@section('heading', 'Kuota PM')
@section('content')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $sudah = $rows->filter(fn ($r) => $r['sudah'] === true)->count();
    $belum = $rows->filter(fn ($r) => $r['sudah'] === false)->count();
@endphp
<div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
    Kuota PM diambil dari data pelanggan (Master Data &rsaquo; Pelanggan). <b>1 bulan sekali</b> memakai periode bulan kalender, <b>3 bulan sekali</b> periode kuartal kalender. Pilih bulan untuk melihat periodenya; untuk kuota 3 bulan, periode adalah kuartal yang memuat bulan itu. Status <b>Sudah</b> bila PM pada periode tersebut telah terlaksana (laporan disetujui).
</div>
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(request('region_id') == $id)>{{ $n }}</option>@endforeach</select>
    <select name="kuota" class="{{ $sel }}"><option value="">Semua kuota</option><option value="1" @selected(request('kuota') === '1')>1 bulan sekali</option><option value="3" @selected(request('kuota') === '3')>3 bulan sekali</option></select>
    <input type="month" name="bulan" value="{{ request('bulan', $ref->format('Y-m')) }}" class="{{ $sel }}" title="Periode (bulan acuan)">
    <select name="status" class="{{ $sel }}"><option value="">Semua status</option><option @selected(request('status') === 'Sudah')>Sudah</option><option @selected(request('status') === 'Belum')>Belum</option></select>
    <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
    @if (request()->hasAny(['region_id', 'status', 'kuota', 'bulan']))<a href="{{ route('pm.quota') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
    <span class="ml-auto">@include('partials.export-menu', ['route' => 'pm.quota.export'])</span>
    <span class="flex gap-3 text-sm"><span class="flex items-center gap-1 text-emerald-700"><i data-lucide="circle-check" class="h-4 w-4"></i> Sudah {{ $sudah }}</span><span class="flex items-center gap-1 text-red-600"><i data-lucide="circle-alert" class="h-4 w-4"></i> Belum {{ $belum }}</span></span>
</form>
<div class="overflow-x-auto bento-card">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Nama lokasi</th><th class="px-4 py-3">Kuota PM</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Tanggal realisasi</th><th class="px-4 py-3"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($rows as $r)
            <tr>
                <td class="px-4 py-2.5"><span class="font-medium">{{ $r['loc']->name }}</span><br><span class="text-xs text-slate-500">{{ $r['loc']->region->name }}@if ($r['period']) · periode {{ $r['period'] }}@endif</span></td>
                <td class="px-4 py-2.5">{{ $r['interval'] }} bulan sekali</td>
                <td class="px-4 py-2.5">
                    @if ($r['sudah'] === true)<span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800"><i data-lucide="circle-check" class="h-4 w-4 text-emerald-600"></i> Sudah</span>
                    @elseif ($r['sudah'] === false)<span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700"><i data-lucide="circle-alert" class="h-4 w-4 text-red-600"></i> Belum</span>
                    @else <span class="text-xs text-slate-400">—</span>@endif
                </td>
                <td class="whitespace-nowrap px-4 py-2.5">{{ $r['realized'] ? $r['realized']->format('d/m/Y') : '—' }}</td>
                <td class="px-4 py-2.5 text-right">
                    @if ($isSA && $r['interval'] && $r['sudah'] === false && ! $r['open'])<a href="{{ route('pm.create', ['location_id' => $r['loc']->id]) }}" class="rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-900"><i data-lucide="calendar-check" class="ui-action-icon" aria-hidden="true"></i>Jadwalkan</a>
                    @elseif ($r['open'])<span class="text-xs text-slate-500">Terjadwal {{ $r['open']->planned_date->format('d/m/Y') }}</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada pelanggan dengan kuota PM. Isi kuota PM di Master Data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
