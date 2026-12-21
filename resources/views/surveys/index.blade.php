@extends('layouts.app')
@section('title', 'Data Survei')
@section('heading', 'Data Survei')
@section('content')
@php
    $me = auth()->user();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(['q', 'region_id', 'location_id', 'uploader_id', 'mine', 'from', 'to'])->contains(fn ($k) => filled(request($k)));
@endphp
<div x-data="{ del: { open: false, action: '', name: '', loading: false }, ask(n, a) { this.del = { open: true, action: a, name: n, loading: false } } }"
     @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { del.open = false }">

    <div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
        Semua laporan survei dapat dilihat dan diunduh oleh seluruh pengguna. Anda hanya dapat menambah laporan untuk lokasi yang Anda kelola, dan mengubah atau menghapus laporan yang Anda unggah sendiri{{ $me->isSuperAdmin() ? ' (Super Admin dapat mengelola semuanya)' : '' }}.
    </div>

    <form method="GET" class="mb-4 bento-card p-3">
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
            <input name="q" value="{{ request('q') }}" placeholder="Cari judul, keterangan, lokasi..." class="{{ $sel }} lg:col-span-2">
            <select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(request('region_id') == $id)>{{ $n }}</option>@endforeach</select>
            <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $l->region->name }} · {{ $l->name }}</option>@endforeach</select>
            <select name="uploader_id" class="{{ $sel }}"><option value="">Semua pengelola</option>@foreach ($uploaders as $id => $n)<option value="{{ $id }}" @selected(request('uploader_id') == $id)>{{ $n }}</option>@endforeach</select>
            <label class="flex items-center gap-2 px-1 text-sm text-slate-700"><input type="checkbox" name="mine" value="1" @checked(request('mine')) class="rounded border-slate-300"> Laporan saya</label>
            <div class="flex items-center gap-2 lg:col-span-2"><input type="date" name="from" value="{{ request('from') }}" class="{{ $sel }} w-full" title="Dari tanggal"><span class="text-slate-400">–</span><input type="date" name="to" value="{{ request('to') }}" class="{{ $sel }} w-full" title="Sampai tanggal"></div>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
            @if ($filtered)<a href="{{ route('surveys.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        </div>
    </form>

    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-slate-600">{{ $rows->total() }} laporan{{ $filtered ? ' (sesuai filter)' : '' }}</p>
        <div class="flex gap-2">@include('partials.export-menu', ['route' => 'surveys.export'])<a href="{{ route('surveys.create') }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Tambah Laporan Survei</a></div>
    </div>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center">
            <i data-lucide="map-pinned" class="mx-auto h-10 w-10 text-slate-300"></i>
            <p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada laporan yang cocok' : 'Belum ada laporan survei' }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $filtered ? 'Ubah atau reset filter.' : 'Klik Tambah Laporan Survei untuk mulai.' }}</p>
        </div>
    @else
        <div class="hidden overflow-hidden bento-card md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Judul laporan</th><th class="px-4 py-3">Wilayah · Lokasi</th><th class="px-4 py-3">Pengelola</th><th class="px-4 py-3 text-center">File</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $s)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $s->survey_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3"><a href="{{ route('surveys.show', $s) }}" class="font-medium text-navy-800 hover:underline">{{ $s->title }}</a></td>
                            <td class="px-4 py-3"><span class="font-medium">{{ $s->location->region->name }}</span><br><span class="text-xs text-slate-500">{{ $s->location->name }}</span></td>
                            <td class="px-4 py-3">{{ $s->uploader->name }}@if ((int) $s->uploaded_by === (int) $me->id) <span class="ml-1 rounded bg-navy-50 px-1.5 py-0.5 text-[10px] font-semibold text-navy-800">Saya</span>@endif</td>
                            <td class="px-4 py-3 text-center"><span class="inline-flex items-center gap-1 text-slate-600"><i data-lucide="paperclip" class="h-3.5 w-3.5"></i>{{ $s->files_count }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('surveys.show', $s) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Lihat" aria-label="Lihat"><i data-lucide="eye" class="h-4 w-4"></i></a>
                                    @if ($s->manageableBy($me))
                                        <a href="{{ route('surveys.edit', $s) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                        <button type="button" @click='ask({{ json_encode($s->title) }}, "{{ route('surveys.destroy', $s) }}")' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="space-y-3 md:hidden">
            @foreach ($rows as $s)
                <div class="bento-card p-4">
                    <a href="{{ route('surveys.show', $s) }}" class="font-semibold text-navy-800">{{ $s->title }}</a>
                    <p class="mt-1 text-sm text-slate-600">{{ $s->location->region->name }} · {{ $s->location->name }}</p>
                    <p class="text-xs text-slate-500">{{ $s->survey_date->format('d/m/Y') }} · {{ $s->uploader->name }} · {{ $s->files_count }} file</p>
                    @if ($s->manageableBy($me))
                        <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                            <a href="{{ route('surveys.edit', $s) }}" class="flex-1 rounded-lg border border-slate-300 py-2 text-center text-sm font-medium text-slate-700"><i data-lucide="pencil" class="ui-action-icon" aria-hidden="true"></i>Edit</a>
                            <button type="button" @click='ask({{ json_encode($s->title) }}, "{{ route('surveys.destroy', $s) }}")' class="flex-1 rounded-lg border border-red-200 py-2 text-sm font-medium text-red-600"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Hapus</button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del.open = false">
        <form method="POST" :action="del.action" @submit="del.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-red-100 text-red-600"><i data-lucide="trash-2" class="h-5 w-5"></i></div>
            <h2 class="text-lg font-semibold text-navy-900">Hapus laporan survei?</h2>
            <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="del.name"></span> beserta seluruh filenya akan dihapus permanen.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="del.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="del.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i><span x-text="del.loading ? 'Menghapus...' : 'Ya, hapus'"></span></button>
            </div>
        </form>
    </div>
</div>
@endsection
