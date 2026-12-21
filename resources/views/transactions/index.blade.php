@extends('layouts.app')
@section('title', 'Data Asset')
@section('heading', 'Data Asset')
@section('content')
@include('assets._tabs')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(['type', 'from', 'to', 'location_id', 'q', 'region_id', 'manager_id'])->contains(fn ($k) => filled(request($k)));
    $reopen = $errors->any() && old('type') !== null;
@endphp

<div x-data="{
        map: @js($assetMap),
        form: { open: {{ $reopen ? 'true' : 'false' }}, type: @js(old('type', 'Masuk')), asset: @js((string) old('asset_id', '')), loading: false },
        batal: { open: false, action: '', name: '', loading: false },
        get cur() { return this.map[this.form.asset] || null; },
        ask(name, action) { this.batal = { open: true, action: action, name: name, loading: false }; }
     }" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { form.open = false; batal.open = false }">

    <form method="GET" class="mb-4 bento-card p-3 ">
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <input name="q" value="{{ request('q') }}" placeholder="Cari item atau keterangan..." class="{{ $sel }} lg:col-span-2">
            <select name="type" class="{{ $sel }}"><option value="">Semua jenis</option><option @selected(request('type') === 'Masuk')>Masuk</option><option @selected(request('type') === 'Keluar')>Keluar</option></select>
            <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $isSA ? $l->region->name.' · ' : '' }}{{ $l->name }}</option>@endforeach</select>
            @if ($isSA)
                <select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(request('region_id') == $id)>{{ $n }}</option>@endforeach</select>
                <select name="manager_id" class="{{ $sel }}"><option value="">Semua pengelola</option>@foreach ($managers as $id => $n)<option value="{{ $id }}" @selected(request('manager_id') == $id)>{{ $n }}</option>@endforeach</select>
            @endif
            <label class="flex items-center gap-2 text-sm text-slate-600">Dari <input type="date" name="from" value="{{ request('from') }}" class="{{ $sel }} flex-1"></label>
            <label class="flex items-center gap-2 text-sm text-slate-600">Sampai <input type="date" name="to" value="{{ request('to') }}" class="{{ $sel }} flex-1"></label>
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
            @if ($filtered)<a href="{{ route('transactions.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        </div>
    </form>

    <div class="mb-4 flex flex-wrap justify-end gap-2">
        <div x-data="{ o: false }" class="relative">
            <button type="button" @click="o = !o" @click.outside="o = false" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Ekspor</button>
            <div x-show="o" x-cloak class="absolute right-0 z-10 mt-1 w-44 overflow-hidden rounded-lg bg-white text-sm shadow-lg ring-1 ring-slate-200">
                <a href="{{ route('transactions.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Excel (.xlsx)</a>
                <a href="{{ route('transactions.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-text" class="h-4 w-4"></i> PDF</a>
            </div>
        </div>
        <a href="{{ route('assets.create') }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" title="Untuk barang yang belum terdaftar di Data Asset"><i data-lucide="package-open" class="h-4 w-4"></i> Barang Masuk Baru</a>
        <button @click="form.open = true" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Catat Transaksi</button>
    </div>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center ">
            <i data-lucide="arrow-left-right" class="mx-auto h-10 w-10 text-slate-300"></i>
            <p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi' }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $filtered ? 'Ubah atau reset filter.' : 'Klik Catat Transaksi untuk menambah stok masuk atau keluar.' }}</p>
        </div>
    @else
        <div class="hidden overflow-hidden bento-card md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Item</th><th class="px-4 py-3 text-right">Jumlah</th><th class="px-4 py-3 text-right">Stok</th><th class="px-4 py-3">Lokasi / Pengelola</th><th class="px-4 py-3">Keterangan</th>@if ($isSA)<th class="px-4 py-3"></th>@endif</tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $t)
                        <tr class="{{ $t->voided_at ? 'bg-slate-50 text-slate-400' : '' }}">
                            <td class="whitespace-nowrap px-4 py-3">{{ $t->trx_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $t->type === 'Masuk' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $t->type }}</span></td>
                            <td class="px-4 py-3">{{ $t->asset?->label() }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">{{ $t->type === 'Masuk' ? '+' : '-' }}{{ number_format($t->quantity, 0, ',', '.') }} {{ $t->asset?->unit }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-500">{{ $t->stock_before }} → {{ $t->stock_after }}</td>
                            <td class="px-4 py-3">{{ $t->location->name }}<br><span class="text-xs text-slate-500">{{ $t->manager->name }}</span></td>
                            <td class="px-4 py-3">{{ $t->notes }}@if ($t->voided_at)<br><span class="text-xs font-medium text-red-600">Dibatalkan: {{ $t->void_reason }}</span>@endif</td>
                            @if ($isSA)
                                <td class="px-4 py-3 text-right">
                                    @unless ($t->voided_at)
                                        <button @click='ask({{ json_encode($t->type.' '.$t->quantity.' - '.($t->asset?->label() ?? '')) }}, "{{ route('transactions.void', $t->id) }}")' class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batalkan</button>
                                    @endunless
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($rows as $t)
                <div class="bento-card p-4  {{ $t->voided_at ? 'opacity-60' : '' }}">
                    <div class="flex items-center justify-between">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $t->type === 'Masuk' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $t->type }}</span>
                        <span class="text-xs text-slate-500">{{ $t->trx_date->format('d/m/Y') }}</span>
                    </div>
                    <p class="mt-2 font-medium text-navy-900">{{ $t->asset?->label() }}</p>
                    <p class="text-sm"><span class="font-semibold">{{ $t->type === 'Masuk' ? '+' : '-' }}{{ number_format($t->quantity, 0, ',', '.') }} {{ $t->asset?->unit }}</span> <span class="text-slate-500">· stok {{ $t->stock_before }} → {{ $t->stock_after }}</span></p>
                    <p class="mt-1 text-xs text-slate-500">{{ $t->location->name }} · {{ $t->manager->name }}</p>
                    @if ($t->notes)<p class="mt-1 text-sm">{{ $t->notes }}</p>@endif
                    @if ($t->voided_at)<p class="mt-1 text-xs font-medium text-red-600">Dibatalkan: {{ $t->void_reason }}</p>
                    @elseif ($isSA)<button @click='ask({{ json_encode($t->type.' '.$t->quantity.' - '.($t->asset?->label() ?? '')) }}, "{{ route('transactions.void', $t->id) }}")' class="mt-3 w-full rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batalkan</button>@endif
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    {{-- Modal catat transaksi --}}
    <div x-show="form.open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @mousedown.self="form.open = false">
        <form method="POST" action="{{ route('transactions.store') }}" @submit="form.loading = true" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:rounded-2xl">
            @csrf
            <h2 class="mb-4 text-lg font-semibold text-navy-900">Catat Transaksi</h2>
            @if ($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
            <div class="space-y-4">
                <div>
                    <span class="mb-1 block text-sm font-medium">Jenis</span>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium" :class="form.type === 'Masuk' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-slate-300 text-slate-600'"><input type="radio" name="type" value="Masuk" x-model="form.type" class="sr-only"> Masuk</label>
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium" :class="form.type === 'Keluar' ? 'border-amber-500 bg-amber-50 text-amber-700' : 'border-slate-300 text-slate-600'"><input type="radio" name="type" value="Keluar" x-model="form.type" class="sr-only"> Keluar</label>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Item</label>
                    <select name="asset_id" x-model="form.asset" required class="{{ $in }}">
                        <option value="">Pilih item...</option>
                        @foreach ($assetMap as $id => $a)<option value="{{ $id }}">{{ $a['label'] }} · {{ $a['lokasi'] }} (stok {{ $a['stok'] }} {{ $a['unit'] }})</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Item baru ditambahkan lewat menu Data Asset.</p>
                </div>
                <div x-show="cur" class="grid grid-cols-3 gap-2 rounded-lg bg-slate-50 p-3 text-xs">
                    <div><p class="text-slate-500">Lokasi</p><p class="font-medium" x-text="cur?.lokasi"></p></div>
                    <div><p class="text-slate-500">Pengelola</p><p class="font-medium" x-text="cur?.pengelola"></p></div>
                    <div><p class="text-slate-500">Stok saat ini</p><p class="font-medium"><span x-text="cur?.stok"></span> <span x-text="cur?.unit"></span></p></div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium">Jumlah</label><input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" required class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Tanggal</label><input type="date" name="trx_date" value="{{ old('trx_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $in }}"></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium">Keterangan</label><textarea name="notes" rows="2" class="{{ $in }}">{{ old('notes') }}</textarea></div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="form.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="form.loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="form.loading ? 'Menyimpan...' : 'Simpan'"></span></button>
            </div>
        </form>
    </div>

    {{-- Batalkan transaksi (Super Admin) --}}
    <div x-show="batal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="batal.open = false">
        <form method="POST" :action="batal.action" @submit="batal.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf
            <h2 class="text-lg font-semibold text-navy-900">Batalkan transaksi?</h2>
            <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="batal.name"></span><br>Stok dikembalikan dan transaksi tetap tercatat sebagai dibatalkan.</p>
            <label class="mt-3 mb-1 block text-sm font-medium">Alasan pembatalan</label>
            <input name="void_reason" required maxlength="255" class="{{ $in }}">
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="batal.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="arrow-left" class="ui-action-icon" aria-hidden="true"></i>Kembali</button>
                <button :disabled="batal.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i><span x-text="batal.loading ? 'Memproses...' : 'Ya, batalkan'"></span></button>
            </div>
        </form>
    </div>
</div>
@endsection
