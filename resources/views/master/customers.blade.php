@extends('layouts.app')
@section('title', 'Master Data')
@section('heading', 'Master Data')
@section('content')
@php
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(['q', 'region_id', 'status'])->contains(fn ($k) => filled(request($k)));
@endphp
<div x-data="{ del: { open: false, action: '', name: '', loading: false }, ask(n, a) { this.del = { open: true, action: a, name: n, loading: false } } }"
     @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { del.open = false }">
    @include('master._tabs', ['active' => 'pelanggan'])

    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" class="flex flex-col gap-2 sm:flex-row">
            <input name="q" value="{{ $q }}" placeholder="Cari pelanggan atau alamat..." class="{{ $sel }} sm:w-64">
            <select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(request('region_id') == $id)>{{ $n }}</option>@endforeach</select>
            <select name="status" class="{{ $sel }}"><option value="">Semua status</option><option value="aktif" @selected(request('status') === 'aktif')>Aktif</option><option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option></select>
            <div class="flex gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="search" class="ui-action-icon" aria-hidden="true"></i>Cari</button>@if ($filtered)<a href="{{ route('master.pelanggan.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif</div>
        </form>
        <div class="flex gap-2">@include('partials.export-menu', ['route' => 'master.pelanggan.export'])<a href="{{ route('master.pelanggan.create') }}" class="flex items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Tambah Pelanggan</a></div>
    </div>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center"><i data-lucide="inbox" class="mx-auto h-10 w-10 text-slate-300"></i><p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Pelanggan tidak ditemukan' : 'Belum ada pelanggan' }}</p></div>
    @else
        <div class="overflow-x-auto bento-card">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Pelanggan</th><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">Alamat</th><th class="px-4 py-3">Kontak PIC</th><th class="px-4 py-3">Layanan</th><th class="px-4 py-3">Kuota PM</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($rows as $r)
                    <tr class="align-top">
                        <td class="px-4 py-3 font-medium text-navy-900">{{ $r->name }}</td>
                        <td class="px-4 py-3">{{ $r->region?->name }}</td>
                        <td class="max-w-[14rem] px-4 py-3 text-xs text-slate-600">{{ $r->address ?: '—' }}</td>
                        <td class="px-4 py-3 text-xs">@forelse ($r->contacts as $k)<div><b>{{ $k->name }}</b>@if ($k->position) <span class="text-slate-500">({{ $k->position }})</span>@endif<br><span class="text-slate-500">{{ collect([$k->phone, $k->email])->filter()->implode(' · ') }}</span></div>@empty — @endforelse</td>
                        <td class="px-4 py-3 text-xs">@forelse ($r->services as $s)<div class="mb-1"><b>{{ $s->name }}</b> @if ($s->type)<span class="rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-semibold text-sky-800">{{ $s->type->name }}</span>@endif
                            @foreach (collect($s->details ?? [])->take(3) as $fid => $val)<br><span class="text-slate-500">{{ $fieldNames[$fid] ?? 'Kolom' }}: {{ $val }}</span>@endforeach</div>@empty — @endforelse</td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs">{{ $r->pm_interval_months ? $r->pm_interval_months.' bulan sekali' : '—' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $r->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('master.pelanggan.edit', $r) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                <form method="POST" action="{{ route('master.pelanggan.toggle', $r) }}">@csrf @method('PATCH')<button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i data-lucide="toggle-right" class="h-4 w-4"></i></button></form>
                                <button type="button" @click='ask({{ json_encode($r->name) }}, "{{ route('master.pelanggan.destroy', $r) }}")' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del.open = false">
        <form method="POST" :action="del.action" @submit="del.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <h2 class="text-lg font-semibold text-navy-900">Hapus pelanggan?</h2>
            <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="del.name"></span> beserta PIC dan layanannya akan dihapus. Pelanggan yang masih dipakai data lain tidak bisa dihapus.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="del.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="del.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Ya, hapus</button>
            </div>
        </form>
    </div>
</div>
@endsection
