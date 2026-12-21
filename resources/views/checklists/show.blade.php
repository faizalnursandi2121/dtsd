@extends('layouts.app')
@section('title', 'Isi Checklist')
@section('heading', 'Form Checklist')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $checklistRows = collect($groups)->flatMap(fn ($group) => $group['rows']);
    $completedItems = $checklistRows->filter(fn ($row) => in_array(old('results.'.$row['row']->id, $row['row']->result), ['OK', 'NOK'], true))->count();
@endphp
<div class="mx-auto max-w-4xl" x-data="{ loading: false, del: false }">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('checklists.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali</a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('checklists.print', $c) }}" target="_blank" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="printer" class="h-4 w-4"></i> Cetak A4</a>
            <a href="{{ route('checklists.pdf', $c) }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Unduh PDF</a>
            <button type="button" @click="del = true" class="flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"><i data-lucide="trash-2" class="h-4 w-4"></i> Hapus</button>
        </div>
    </div>

    <form method="POST" action="{{ route('checklists.update', $c) }}" class="space-y-4" @submit="loading = true" data-checklist-form>
        @csrf @method('PUT')
        <div class="bento-card p-5 ">
            <div class="mb-3 flex items-start justify-between gap-2">
                <h2 class="font-semibold text-navy-900">{{ $c->title }}</h2>
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $c->status === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $c->status }}</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                <div><label class="mb-1 block text-xs text-slate-500">Nama Site Engineer</label><input name="officer_name" value="{{ old('officer_name', $c->officer_name) }}" required class="{{ $in }}"></div>
                <div><label class="mb-1 block text-xs text-slate-500">Tanggal Pelaksanaan PM</label><input type="date" name="check_date" value="{{ old('check_date', $c->check_date->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $in }}"></div>
                <div><label class="mb-1 block text-xs text-slate-500">Nama Site / PoP (wilayah ikut lokasi)</label>
                    <select name="location_id" required class="{{ $in }}">
                        @if (! $locations->contains('id', $c->location_id))<option value="{{ $c->location_id }}" selected>{{ $c->location->name }}</option>@endif
                        @foreach ($locations->groupBy(fn ($l) => $l->region->name) as $rn => $ls)<optgroup label="{{ $rn }}">@foreach ($ls as $l)<option value="{{ $l->id }}" @selected(old('location_id', $c->location_id) == $l->id)>{{ $l->name }}</option>@endforeach</optgroup>@endforeach
                    </select></div>
            </div>
            <p class="mt-2 text-xs text-slate-500">Wilayah saat ini: <span class="font-medium">{{ $c->location->region->name }}</span></p>
        </div>

        <div class="bento-card p-4" data-checklist-progress>
            <p class="text-sm font-semibold text-navy-900">Progres pemeriksaan: <span data-checklist-count>{{ $completedItems }}</span> / {{ $checklistRows->count() }}</p>
            <progress class="mt-2 w-full" max="{{ max(1, $checklistRows->count()) }}" value="{{ $completedItems }}" aria-label="Jumlah item yang sudah diperiksa"></progress>
            <p class="mt-1 text-xs text-slate-600">Simpan draf secara berkala agar hasil pemeriksaan tersimpan.</p>
            <nav aria-label="Bagian checklist" class="mt-2 flex flex-wrap gap-2 text-sm">@foreach ($groups as $g) @if ($g['name'])<a class="text-navy-800 underline" href="#checklist-section-{{ $loop->index }}">{{ $g['number'] }}. {{ $g['name'] }}</a>@endif @endforeach</nav>
        </div>

        @foreach ($groups as $g)
        <div id="checklist-section-{{ $loop->index }}" class="overflow-hidden bento-card ">
            @if ($g['name'])<h3 class="bg-navy-800 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-white">{{ $g['number'] }}. {{ $g['name'] }}</h3>@endif
            <div class="hidden grid-cols-[3rem_1fr_9rem_14rem] gap-3 bg-slate-50 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500 md:grid"><span>No</span><span>Item &amp; Parameter / Standar</span><span class="text-center">Hasil (OK/NOK)</span><span>Keterangan</span></div>
            <div class="divide-y divide-slate-100">
                @foreach ($g['rows'] as $r)
                    @php $i = $r['row']; $res = old("results.{$i->id}", $i->result); @endphp
                    <div class="grid gap-2 px-4 py-3 md:grid-cols-[3rem_1fr_9rem_14rem] md:items-start md:gap-3">
                        <span class="text-sm font-semibold text-navy-800">{{ $r['no'] }}</span>
                        <div id="checklist-item-{{ $i->id }}" class="text-sm">@if ($i->title)<p class="font-semibold text-navy-900">{{ $i->title }}</p><p class="text-slate-600">{{ $i->parameter ?: $i->step_text }}</p>@else<p>{{ $i->step_text }}</p>@endif</div>
                        <fieldset aria-labelledby="checklist-item-{{ $i->id }}" class="flex gap-2 md:justify-center" x-data="{ r: {{ json_encode($res) }} }">
                            <legend class="sr-only">Hasil pemeriksaan {{ $r['no'] }}</legend>
                            <label class="flex flex-1 cursor-pointer items-center justify-center rounded-lg border px-3 py-1.5 text-sm font-semibold md:flex-none" :class="r === 'OK' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-slate-300 text-slate-500'"><input type="radio" class="sr-only" name="results[{{ $i->id }}]" value="OK" x-model="r"> OK</label>
                            <label class="flex flex-1 cursor-pointer items-center justify-center rounded-lg border px-3 py-1.5 text-sm font-semibold md:flex-none" :class="r === 'NOK' ? 'border-red-500 bg-red-50 text-red-700' : 'border-slate-300 text-slate-500'"><input type="radio" class="sr-only" name="results[{{ $i->id }}]" value="NOK" x-model="r"> NOK</label>
                        </fieldset>
                        <div><label class="sr-only" for="checklist-note-{{ $i->id }}">Catatan untuk item {{ $r['no'] }}</label><input id="checklist-note-{{ $i->id }}" name="notes[{{ $i->id }}]" value="{{ old("notes.{$i->id}", $i->note) }}" maxlength="500" placeholder="Catatan / hasil ukur" class="{{ $in }}"></div>
                    </div>
                @endforeach
            </div>
        </div>
        @endforeach

        <div class="bento-card p-5">
            <h3 class="mb-2 text-sm font-semibold text-navy-900">Lembar Hasil &amp; Pengesahan</h3>
            <label class="mb-1 block text-xs text-slate-500">Kesimpulan Umum</label>
            <textarea name="conclusion" rows="3" maxlength="2000" class="{{ $in }}" placeholder="Ringkasan hasil Preventive Maintenance dan tindak lanjut">{{ old('conclusion', $c->conclusion) }}</textarea>
            <p class="mt-2 text-xs text-slate-500">Nama Site/PoP, tanggal pelaksanaan, dan Site Engineer diambil dari isian di atas. Tanda tangan Site Engineer dan Coordinator/SPV tersedia pada hasil cetak.</p>
        </div>

        <div class="ui-checklist-actions flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button name="action" value="draft" :disabled="loading" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i>Simpan draf</button>
            <button name="action" value="finish" :disabled="loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i>Simpan dan selesaikan</button>
        </div>
    </form>

    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del = false">
        <form method="POST" action="{{ route('checklists.destroy', $c) }}" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <h2 class="text-lg font-semibold text-navy-900">Hapus checklist ini?</h2>
            <p class="mt-1 text-sm text-slate-600">Checklist beserta hasil isiannya akan dihapus permanen.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="del = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Ya, hapus</button>
            </div>
        </form>
    </div>
</div>
@endsection
