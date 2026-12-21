@extends('layouts.app')
@section('title', $s->title)
@section('heading', 'Detail Laporan Survei')
@section('content')
@php $me = auth()->user(); $can = $s->manageableBy($me); @endphp
<div class="mx-auto max-w-3xl" x-data="{ del: false, loading: false }" @keydown.escape.window="del = false">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('surveys.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali</a>
        @if ($can)
            <div class="flex gap-2">
                <a href="{{ route('surveys.edit', $s) }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="pencil" class="h-4 w-4"></i> Edit</a>
                <button @click="del = true" class="flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"><i data-lucide="trash-2" class="h-4 w-4"></i> Hapus</button>
            </div>
        @endif
    </div>
    <article class="bento-card p-6">
        <h1 class="text-xl font-bold text-navy-900">{{ $s->title }}</h1>
        <dl class="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-slate-500">Wilayah</dt><dd class="font-semibold text-navy-900">{{ $s->location->region->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">Lokasi</dt><dd class="font-semibold text-navy-900">{{ $s->location->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">Tanggal survei</dt><dd class="font-semibold text-navy-900">{{ $s->survey_date->format('d/m/Y') }}</dd></div>
            <div><dt class="text-xs text-slate-500">Pengelola (pengunggah)</dt><dd class="font-semibold text-navy-900">{{ $s->uploader->name }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Diunggah</dt><dd>{{ $s->created_at->format('d/m/Y H:i') }}@if ($s->updated_at->gt($s->created_at->addMinute())) · diperbarui {{ $s->updated_at->format('d/m/Y H:i') }}@endif</dd></div>
        </dl>
        @if ($s->notes)<div class="mt-4"><p class="text-xs font-medium text-slate-500">Keterangan</p><p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $s->notes }}</p></div>@endif

        <h2 class="mb-2 mt-6 text-sm font-semibold text-navy-900">File laporan ({{ $s->files->count() }})</h2>
        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
            @foreach ($s->files as $f)
                <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                    <span class="flex min-w-0 items-center gap-2"><i data-lucide="file-text" class="h-4 w-4 shrink-0 text-slate-400"></i><span class="truncate font-medium">{{ $f->original_name }}</span><span class="shrink-0 text-xs text-slate-500">{{ $f->sizeLabel() }}</span></span>
                    <span class="flex gap-2">
                        @if ($f->previewable())<a href="{{ route('surveys.file', $f) }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="eye" class="ui-action-icon" aria-hidden="true"></i>Lihat</a>@endif
                        <a href="{{ route('surveys.file', [$f, 'unduh' => 1]) }}" class="flex items-center gap-1 rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-900"><i data-lucide="download" class="h-3.5 w-3.5"></i> Unduh</a>
                    </span>
                </li>
            @endforeach
        </ul>
    </article>

    @if ($can)
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del = false">
        <form method="POST" action="{{ route('surveys.destroy', $s) }}" @submit="loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <h2 class="text-lg font-semibold text-navy-900">Hapus laporan survei?</h2>
            <p class="mt-1 text-sm text-slate-600">Laporan beserta seluruh filenya akan dihapus permanen.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="del = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i><span x-text="loading ? 'Menghapus...' : 'Ya, hapus'"></span></button>
            </div>
        </form>
    </div>
    @endif
</div>
@endsection
