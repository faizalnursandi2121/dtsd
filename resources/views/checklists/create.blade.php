@extends('layouts.app')
@section('title', 'Buat Checklist')
@section('heading', 'Buat Checklist')
@section('content')
@php $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200'; @endphp
<div class="mx-auto max-w-2xl">
    <a href="{{ route('checklists.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali</a>
    <div class="mb-4 bento-card p-5 ">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Dari Work Instruction</p>
        <h2 class="font-semibold text-navy-900">{{ $wi->doc_number ?: $number.'.' }} {{ $wi->title }}</h2>
        <p class="mt-1 text-sm text-slate-500">Seluruh item pemeriksaan dari template ini akan disalin menjadi baris checklist.</p>
    </div>
    <form method="POST" action="{{ route('checklists.store', $wi) }}" class="space-y-4 bento-card p-5 " x-data="{ loading: false }" @submit="loading = true">
        @csrf
        <div><label class="mb-1 block text-sm font-medium">Nama petugas</label><input name="officer_name" value="{{ old('officer_name', auth()->user()->name) }}" required class="{{ $in }}"></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="mb-1 block text-sm font-medium">Tanggal</label><input type="date" name="check_date" value="{{ old('check_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $in }}"></div>
            <div><label class="mb-1 block text-sm font-medium">Lokasi</label>
                <select name="location_id" required class="{{ $in }}"><option value="">Pilih...</option>
                    @foreach ($locations->groupBy(fn ($l) => $l->region->name) as $rn => $ls)<optgroup label="{{ $rn }}">@foreach ($ls as $l)<option value="{{ $l->id }}" @selected(old('location_id') == $l->id)>{{ $l->name }}</option>@endforeach</optgroup>@endforeach
                </select><p class="mt-1 text-xs text-slate-500">Wilayah mengikuti lokasi yang dipilih.</p></div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('checklists.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a>
            <button :disabled="loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="clipboard-check" class="ui-action-icon" aria-hidden="true"></i>Buat dan isi checklist</button>
        </div>
    </form>
</div>
@endsection
