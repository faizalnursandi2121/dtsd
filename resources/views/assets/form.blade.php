@extends('layouts.app')
@php $editing = (bool) $asset; @endphp
@section('title', $editing ? 'Edit Asset' : 'Tambah Asset')
@section('heading', $editing ? 'Edit Asset' : 'Tambah Asset')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $v = fn ($k, $d = null) => old($k, $asset?->$k ?? $d);
    $isSA = auth()->user()->isSuperAdmin();
    $lab = 'mb-1 block text-sm font-medium';
@endphp
<div class="mx-auto max-w-3xl">
    <a href="{{ route('assets.index', ['category' => $category->id]) }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Data Asset</a>

    <form method="POST" action="{{ $editing ? route('assets.update', $asset) : route('assets.store') }}" enctype="multipart/form-data" class="space-y-5 bento-card p-5 " x-data="{ loading: false }" @submit="loading = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <input type="hidden" name="category_id" value="{{ $category->id }}">

        <div>
            <label class="{{ $lab }}">Kategori</label>
            @if ($editing)
                <input value="{{ $category->name }}" disabled class="{{ $in }} bg-slate-100">
            @else
                <select class="{{ $in }}" data-asset-category data-url="{{ route('assets.create') }}" aria-label="Kategori">
                    @foreach ($categories as $id => $n)<option value="{{ $id }}" @selected($id == $category->id)>{{ $n }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Isian yang sesuai dipertahankan saat kategori berubah. File perlu dipilih kembali.</p>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="{{ $lab }}">Sub Kategori</label>
                <select name="sub_category_id" required class="{{ $in }}"><option value="">Pilih...</option>
                    @foreach ($subs as $id => $n)<option value="{{ $id }}" @selected($v('sub_category_id') == $id)>{{ $n }}</option>@endforeach</select></div>
            <div><label class="{{ $lab }}">Merek</label><input name="brand" value="{{ $v('brand') }}" required class="{{ $in }}"></div>
            <div><label class="{{ $lab }}">Type</label><input name="type" value="{{ $v('type') === '-' ? '' : $v('type') }}" class="{{ $in }}" placeholder="Boleh dikosongkan"></div>

            @if ($category->uses_serial)
                <div><label class="{{ $lab }}">Serial Number <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input name="serial_number" value="{{ $v('serial_number') }}" class="{{ $in }}">
                    <p class="mt-1 text-xs text-slate-500">Jika diisi, jumlah otomatis 1 dan tidak boleh sama dengan asset lain.</p></div>
            @endif
            @if ($category->uses_unit)
                <div><label class="{{ $lab }}">Satuan</label>
                    <select name="unit" required class="{{ $in }}">@foreach (['Unit', 'Pack', 'Pcs', 'Meter', 'Box', 'Roll'] as $s)<option @selected($v('unit', 'Unit') === $s)>{{ $s }}</option>@endforeach</select></div>
            @endif
            @if ($category->uses_min_stock)
                <div><label class="{{ $lab }}">Stok Minimum</label><input type="number" min="0" name="min_stock" value="{{ $v('min_stock', 0) }}" required class="{{ $in }}"></div>
            @endif
            @if ($category->uses_condition)
                <div><label class="{{ $lab }}">Kondisi</label>
                    <select name="item_condition" required class="{{ $in }}">@foreach (['Baru', 'Baik', 'Rusak'] as $s)<option @selected($v('item_condition', 'Baik') === $s)>{{ $s }}</option>@endforeach</select></div>
            @endif
            @if ($category->uses_status)
                <div><label class="{{ $lab }}">Status barang</label>
                    <select name="status" required class="{{ $in }}">@foreach (['Installed' => 'Installed (terpasang di lokasi)', 'Idle' => 'Idle (ada di lokasi, tidak terpasang)', 'Stock' => 'Stock (persediaan di gudang)'] as $k => $lbl)<option value="{{ $k }}" @selected($v('status', 'Stock') === $k)>{{ $lbl }}</option>@endforeach</select></div>
            @endif
            @if ($category->uses_size)
                <div><label class="{{ $lab }}">Ukuran</label><input name="size" value="{{ $v('size') }}" required maxlength="20" class="{{ $in }}" placeholder="Contoh: L, XL, 42"></div>
            @endif

            <div>
                <label class="{{ $lab }}">Jumlah</label>
                @if ($editing)
                    <input value="{{ $asset->quantity }}" disabled class="{{ $in }} bg-slate-100">
                    <p class="mt-1 text-xs text-slate-500">Jumlah hanya berubah lewat tab Masuk &amp; Keluar di Data Asset.</p>
                @else
                    <input type="number" min="0" name="quantity" value="{{ old('quantity', 1) }}" required class="{{ $in }}">
                    <p class="mt-1 text-xs text-slate-500">Dicatat sebagai stok awal. Sesudahnya ubah lewat tab Masuk &amp; Keluar di Data Asset.</p>
                @endif
            </div>

            <div><label class="{{ $lab }}">Lokasi</label>
                <select name="location_id" required class="{{ $in }}"><option value="">Pilih...</option>
                    @foreach ($locations->groupBy(fn ($l) => $l->region->name) as $region => $locs)
                        <optgroup label="{{ $region }}">@foreach ($locs as $l)<option value="{{ $l->id }}" @selected($v('location_id') == $l->id)>{{ $l->name }}</option>@endforeach</optgroup>
                    @endforeach</select></div>

            <div><label class="{{ $lab }}">User Pengelola</label>
                @if ($isSA)
                    <select name="manager_id" required class="{{ $in }}"><option value="">Pilih...</option>
                        @foreach ($managers as $m)<option value="{{ $m->id }}" @selected($v('manager_id') == $m->id)>{{ $m->name }}{{ $m->region ? ' · '.$m->region->name : '' }}</option>@endforeach</select>
                @else
                    <input value="{{ auth()->user()->name }}" disabled class="{{ $in }} bg-slate-100">
                @endif</div>
        </div>

        <div><label class="{{ $lab }}">Keterangan</label><textarea name="notes" rows="3" class="{{ $in }}">{{ $v('notes') }}</textarea></div>

        @if ($category->uses_photo)
            @if ($editing)
                <a href="{{ route('assets.photos', $asset) }}" class="flex items-center justify-between gap-3 rounded-xl border border-navy-200 bg-navy-50 p-4 text-sm hover:bg-navy-100">
                    <span class="flex items-center gap-3"><i data-lucide="camera" class="h-5 w-5 text-navy-700"></i><span><span class="font-semibold text-navy-900">Foto pengecekan (audit)</span><br><span class="text-slate-600">{{ $asset->photos()->count() }} foto tersimpan. Klik untuk mengelola.</span></span></span>
                    <i data-lucide="chevron-right" class="h-4 w-4 text-navy-700"></i>
                </a>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 p-4">
                    <label class="{{ $lab }}">Foto kondisi barang <span class="font-normal text-slate-400">(opsional, bisa ditambah nanti)</span></label>
                    <input type="file" name="photos[]" accept="image/*" multiple class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-navy-800">
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div><label class="{{ $lab }}">Tanggal pengecekan</label><input type="date" name="taken_on" value="{{ old('taken_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $in }}"></div>
                        <div><label class="{{ $lab }}">Keterangan foto</label><input name="caption" value="{{ old('caption') }}" maxlength="200" class="{{ $in }}" placeholder="Contoh: Kondisi awal"></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Format JPG, PNG, atau WebP. Maksimal 6 foto sekali unggah, 5 MB per foto.</p>
                </div>
            @endif
        @endif

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('assets.index', ['category' => $category->id]) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a>
            <button :disabled="loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="loading ? 'Menyimpan...' : 'Simpan'"></span></button>
        </div>
    </form>
</div>
@endsection
