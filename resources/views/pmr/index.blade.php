@extends('layouts.app')
@php
    $isH = $type === 'harian';
    $label = $isH ? 'PM Harian' : 'PM Bulanan';
    $me = auth()->user(); $isSA = $me->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
@endphp
@section('title', $label)
@section('heading', $label)
@section('content')
<div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
    @if ($isH)
        Admin mengisi <b>Form PM Harian</b> dan <b>Dokumentasi Harian</b> (unggah foto sesuai instruksi form) langsung di aplikasi. Setelah <b>difinalisasi</b>, laporan terkunci dan dapat dicetak / diekspor PDF sesuai format form. Rekap harian 1–31 dibuat otomatis dari laporan harian.
    @else
        Admin mengisi <b>Form PM Bulanan</b> dan <b>Dokumentasi Bulanan</b> langsung di aplikasi. Saat Form PM Bulanan <b>difinalisasi</b>, jadwal PM lokasi tersebut otomatis berstatus <b>Terlaksana</b> dan hilang dari daftar jadwal Admin.
    @endif
</div>

@if ($open->isNotEmpty())
    <div class="mb-4 bento-card p-4">
        <p class="mb-2 text-sm font-semibold text-navy-900">Jadwal PM yang menunggu dikerjakan</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($open as $o)
                <div class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    <span><b>{{ $o->location->name }}</b> <span class="text-xs text-slate-500">· {{ $o->planned_date->format('d/m/Y') }}</span></span>
                    @unless ($isSA)<a href="{{ route('pmr.create', ['type' => 'bulanan', 'location_id' => $o->location_id]) }}" class="rounded bg-navy-800 px-2 py-1 text-xs font-semibold text-white hover:bg-navy-900">Isi</a>@endunless
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="mb-3 flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-sm font-semibold text-navy-900">Daftar {{ $label }}</h2>
    <div class="flex flex-wrap gap-2">
        @if ($isH)<a href="{{ route('pmr.recap') }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-navy-800 hover:bg-slate-50"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Rekap Harian 1–31</a>@endif
        @unless ($isSA)<a href="{{ route('pmr.create', $type) }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Isi {{ $label }} Baru</a>@endunless
    </div>
</div>

<form method="GET" class="mb-4 bento-card p-3">
    <div class="grid gap-2 sm:grid-cols-3">
        <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $l->region->name }} · {{ $l->name }}</option>@endforeach</select>
        <input type="month" name="bulan" value="{{ request('bulan') }}" class="{{ $sel }}" title="Bulan">
        <select name="status" class="{{ $sel }}"><option value="">Semua status</option>@foreach (['Draft', 'Final'] as $sv)<option value="{{ $sv }}" @selected(request('status') === $sv)>{{ $sv }}</option>@endforeach</select>
    </div>
    <div class="mt-2 flex items-center gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900">Terapkan</button>@if (request()->hasAny(['location_id', 'bulan', 'status']))<a href="{{ route('pmr.index', $type) }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200">Reset</a>@endif</div>
</form>

@if ($rows->isEmpty())
    <div class="bento-card p-10 text-center"><i data-lucide="file-text" class="mx-auto h-10 w-10 text-slate-300"></i><p class="mt-3 font-medium text-slate-700">Belum ada {{ $label }}</p></div>
@else
    <div class="overflow-x-auto bento-card">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Wilayah · Lokasi</th><th class="px-4 py-3">{{ $isH ? 'Tanggal' : 'Periode' }}</th><th class="px-4 py-3">Teknisi</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($rows as $r)
                <tr>
                    <td class="px-4 py-3"><span class="font-medium">{{ $r->location->name }}</span><br><span class="text-xs text-slate-500">{{ $r->location->region->name }}</span></td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $r->periodLabel() }}</td>
                    <td class="px-4 py-3">{{ $r->creator?->name }}</td>
                    <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $r->isFinal() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $r->status }}</span></td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap justify-end gap-1">
                            <a href="{{ route('pmr.edit', $r) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ $r->editableBy($me) ? 'Isi / Ubah' : 'Lihat' }}</a>
                            <a href="{{ route('pmr.edit', [$r, 'tab' => 'dok']) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Dokumentasi</a>
                            <a href="{{ route('pmr.pdf', $r) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="PDF Form"><i data-lucide="file-text" class="h-4 w-4"></i></a>
                            <a href="{{ route('pmr.print', $r) }}" target="_blank" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Cetak Form"><i data-lucide="printer" class="h-4 w-4"></i></a>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endif
@endsection
