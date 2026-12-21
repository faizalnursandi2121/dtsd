@extends('layouts.app')
@section('title', 'Work Instruction')
@section('heading', 'Work Instruction')
@section('content')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
@endphp
<div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
    <form method="GET" class="flex flex-col gap-2 sm:flex-row">
        <input name="q" value="{{ $q }}" placeholder="Cari judul atau deskripsi..." class="{{ $sel }} sm:w-72">
        <select name="category" class="{{ $sel }}"><option value="">Semua kategori</option>@foreach ($categories as $c)<option @selected($cat === $c)>{{ $c }}</option>@endforeach</select>
        <div class="flex gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="search" class="ui-action-icon" aria-hidden="true"></i>Cari</button>
        @if ($q !== '' || $cat)<a href="{{ route('wi.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif</div>
    </form>
    @if ($isSA)<a href="{{ route('wi.create') }}" class="flex items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Tambah Work Instruction</a>@endif
</div>

@if ($rows->isEmpty())
    <div class="bento-card p-10 text-center ">
        <i data-lucide="book-open-check" class="mx-auto h-10 w-10 text-slate-300"></i>
        <p class="mt-3 font-medium text-slate-700">{{ ($q !== '' || $cat) ? 'Work Instruction tidak ditemukan' : 'Belum ada Work Instruction' }}</p>
    </div>
@else
    <form method="GET" x-data="{ pilih: [], semua: {{ json_encode($rows->pluck('id')->map(fn ($i) => (string) $i)->values()) }} }">
    <div class="sticky top-12 z-10 mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm">
        <label class="flex cursor-pointer items-center gap-2 font-medium text-slate-700"><input type="checkbox" class="rounded border-slate-300" :checked="pilih.length === semua.length && semua.length > 0" @change="pilih = $event.target.checked ? [...semua] : []"> Pilih semua</label>
        <span class="text-slate-500" x-text="pilih.length + ' template dipilih'"></span>
        <span class="ml-auto flex gap-2">
            <button type="submit" formaction="{{ route('wi.bulk.pdf') }}" :disabled="pilih.length === 0" class="rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-900 disabled:cursor-not-allowed disabled:opacity-40"><i data-lucide="download" class="ui-action-icon" aria-hidden="true"></i>Unduh PDF</button>
            <button type="submit" formaction="{{ route('wi.bulk.print') }}" formtarget="_blank" :disabled="pilih.length === 0" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"><i data-lucide="printer" class="ui-action-icon" aria-hidden="true"></i>Cetak</button>
        </span>
    </div>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($rows as $wi)
            <div class="relative" :class="pilih.includes('{{ $wi->id }}') ? 'rounded-xl ring-2 ring-navy-600' : ''">
            <label class="absolute bottom-4 right-4 z-[1] flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-600"><input type="checkbox" name="ids[]" value="{{ $wi->id }}" x-model="pilih" class="rounded border-slate-300"> Pilih</label>
            <a href="{{ route('wi.show', $wi) }}" class="block bento-card p-5  transition hover:ring-navy-600">
                <div class="flex items-start justify-between gap-2">
                    <span class="flex h-9 min-w-9 shrink-0 items-center justify-center rounded-lg bg-navy-50 px-2 text-sm font-bold text-navy-800">{{ $wi->doc_number ?: $wi->number() }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ $wi->category }}</span>
                </div>
                <h2 class="mt-3 font-semibold text-navy-900">{{ $wi->title }}</h2>
                <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $wi->description ?: 'Tanpa deskripsi.' }}</p>
                <p class="mt-3 flex gap-4 text-xs text-slate-500"><span>{{ $wi->steps_count }} langkah @if ($wi->revision) · Rev. {{ $wi->revision }}@endif</span><span>{{ $wi->attachments_count }} lampiran</span></p>
            </a>
            </div>
        @endforeach
    </div>
    </form>
    <div class="mt-4">{{ $rows->links() }}</div>
@endif
@endsection
