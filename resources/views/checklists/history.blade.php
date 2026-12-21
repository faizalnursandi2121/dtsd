@extends('layouts.app')
@section('title', 'Riwayat Checklist')
@section('heading', 'Riwayat Checklist')
@section('content')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(['q', 'status', 'wi_id', 'from', 'to', 'region_id'])->contains(fn ($k) => filled(request($k)));
@endphp
<a href="{{ route('checklists.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke template Form Checklist</a>
<h2 class="mb-2 text-sm font-semibold text-navy-900">{{ $isSA ? 'Semua checklist' : 'Checklist saya' }}</h2>
<form method="GET" class="mb-4 bento-card p-3 ">
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <input name="q" value="{{ request('q') }}" placeholder="Cari judul atau petugas..." class="{{ $sel }}">
        <select name="wi_id" class="{{ $sel }}"><option value="">Semua Work Instruction</option>@foreach ($templates as $wi)<option value="{{ $wi->id }}" @selected(request('wi_id') == $wi->id)>{{ $wi->title }}</option>@endforeach</select>
        <select name="status" class="{{ $sel }}"><option value="">Semua status</option><option @selected(request('status') === 'Draf')>Draf</option><option @selected(request('status') === 'Selesai')>Selesai</option></select>
        @if ($isSA)<select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(request('region_id') == $id)>{{ $n }}</option>@endforeach</select>@endif
        <label class="flex items-center gap-2 text-sm text-slate-600">Dari <input type="date" name="from" value="{{ request('from') }}" class="{{ $sel }} flex-1"></label>
        <label class="flex items-center gap-2 text-sm text-slate-600">Sampai <input type="date" name="to" value="{{ request('to') }}" class="{{ $sel }} flex-1"></label>
    </div>
    <div class="mt-2 flex gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
        @if ($filtered)<a href="{{ route('checklists.history') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif</div>
</form>

@if ($rows->isEmpty())
    <div class="bento-card p-10 text-center ">
        <i data-lucide="clipboard-check" class="mx-auto h-10 w-10 text-slate-300"></i>
        <p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada checklist yang cocok' : 'Belum ada checklist' }}</p>
        <p class="mt-1 text-sm text-slate-500">{{ $filtered ? 'Ubah atau reset filter.' : 'Buat dari menu Form Checklist, pilih template lalu "Isi checklist".' }}</p>
    </div>
@else
    <div class="space-y-3">
        @foreach ($rows as $c)
            <div class="flex flex-col gap-3 bento-card p-4  sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-medium text-navy-900">{{ $c->title }}</p>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $c->status === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $c->status }}</span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $c->check_date->format('d/m/Y') }} · {{ $c->officer_name }} · {{ $c->location->name }}, {{ $c->location->region->name }} · terisi {{ $c->filled_count }}/{{ $c->items_count }}</p>
                </div>
                <div class="flex shrink-0 gap-2">
                    <a href="{{ route('checklists.show', $c) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ $c->status === 'Draf' ? 'Lanjutkan' : 'Buka' }}</a>
                    <a href="{{ route('checklists.pdf', $c) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="file-text" class="ui-action-icon" aria-hidden="true"></i>PDF</a>
                    <a href="{{ route('checklists.print', $c) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="printer" class="ui-action-icon" aria-hidden="true"></i>Cetak</a>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endif
@endsection
