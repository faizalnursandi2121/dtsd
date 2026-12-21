@extends('layouts.app')
@php $editing = (bool) $pm; @endphp
@section('title', $editing ? 'Edit Jadwal PM' : 'Buat Jadwal PM')
@section('heading', $editing ? 'Edit Jadwal PM' : 'Buat Jadwal PM')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $lab = 'mb-1 block text-sm font-medium';
    $locInit = old('location_id', $pm?->location_id ?? ($loc ?: ''));
    $admInit = array_map('strval', old('technicians', $pm ? $pm->technicians->pluck('id')->all() : []));
@endphp
<div class="mx-auto max-w-2xl">
    <a href="{{ route('pm.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Jadwal PM</a>
    <form method="POST" action="{{ $editing ? route('pm.update', $pm) : route('pm.store') }}" class="space-y-5 bento-card p-5"
          x-data="{ loc: {{ json_encode((string) $locInit) }}, adm: {{ json_encode($admInit) }}, admins: {{ json_encode($admins) }},
                    get opts() { return this.admins.filter(a => this.loc && a.locs.includes(parseInt(this.loc))) } }"
          x-init="$watch('loc', () => { adm = adm.filter(x => opts.some(a => String(a.id) === x)) })">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div><label class="{{ $lab }}">Lokasi (customer)</label>
            <select name="location_id" x-model="loc" required class="{{ $in }}"><option value="">Pilih lokasi...</option>
                @foreach ($locations->groupBy(fn ($l) => $l->region->name) as $region => $ls)
                    <optgroup label="{{ $region }}">@foreach ($ls as $l)<option value="{{ $l->id }}">{{ $l->name }}{{ $l->pm_interval_months ? ' — PM '.$l->pm_interval_months.' bulan sekali' : '' }}</option>@endforeach</optgroup>
                @endforeach
            </select></div>
        <div><label class="{{ $lab }}">Teknisi <span class="font-normal text-slate-400">(boleh lebih dari satu)</span></label>
            <p x-show="!loc" class="rounded-lg border border-dashed border-slate-300 px-3 py-3 text-sm text-slate-500">Pilih lokasi terlebih dahulu.</p>
            <p x-show="loc && opts.length === 0" x-cloak class="rounded-lg border border-dashed border-slate-300 px-3 py-3 text-sm text-slate-500">Tidak ada teknisi pada lokasi ini.</p>
            <div class="grid gap-2 sm:grid-cols-2" x-show="opts.length > 0">
                <template x-for="a in opts" :key="a.id">
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50" :class="adm.includes(String(a.id)) ? 'border-navy-600 bg-navy-50' : ''">
                        <input type="checkbox" name="technicians[]" :value="String(a.id)" x-model="adm" class="rounded border-slate-300"> <span x-text="a.name"></span>
                    </label>
                </template>
            </div>
            @error('technicians')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            <p class="mt-1 text-xs text-slate-500">Hanya teknisi (Admin) yang ditugaskan pada lokasi tersebut yang muncul (atur di Kelola User).</p></div>
        <div><label class="{{ $lab }}">Tanggal PM</label><input type="date" name="scheduled_date" value="{{ old('scheduled_date', $pm?->scheduled_date?->toDateString()) }}" required class="{{ $in }}"></div>
        <div><label class="{{ $lab }}">Catatan <span class="font-normal text-slate-400">(opsional)</span></label><textarea name="notes" rows="3" maxlength="2000" class="{{ $in }}">{{ old('notes', $pm?->notes) }}</textarea></div>
        <div class="flex justify-end gap-2"><a href="{{ route('pm.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a><button class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i>Simpan</button></div>
    </form>
</div>
@endsection
