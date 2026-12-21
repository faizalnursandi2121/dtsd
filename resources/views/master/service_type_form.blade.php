@extends('layouts.app')
@php $editing = (bool) $t; @endphp
@section('title', $editing ? 'Edit Jenis Layanan' : 'Tambah Jenis Layanan')
@section('heading', $editing ? 'Edit Jenis Layanan' : 'Tambah Jenis Layanan')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $lab = 'mb-1 block text-xs font-medium text-slate-600';
    $init = old('fields') !== null ? array_values(array_map(fn ($f) => ['id' => $f['id'] ?? null, 'name' => $f['name'] ?? '', 'field_type' => $f['field_type'] ?? 'text', 'options' => $f['options'] ?? ''], old('fields'))) : $fields;
@endphp
<div class="mx-auto max-w-3xl">
    <a href="{{ route('master.jenis.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Jenis Layanan</a>
    <form method="POST" action="{{ $editing ? route('master.jenis.update', $t) : route('master.jenis.store') }}" class="space-y-5"
          x-data="{ loading: false, fields: {{ json_encode($init) }}, add() { this.fields.push({ id: null, name: '', field_type: 'text', options: '' }) },
                    up(i) { if (i > 0) { const f = this.fields.splice(i, 1)[0]; this.fields.splice(i - 1, 0, f) } },
                    down(i) { if (i < this.fields.length - 1) { const f = this.fields.splice(i, 1)[0]; this.fields.splice(i + 1, 0, f) } } }" @submit="loading = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="bento-card p-5">
            <label class="{{ $lab }}">Nama jenis layanan</label>
            <input name="name" value="{{ old('name', $t?->name) }}" required maxlength="100" class="{{ $in }}" placeholder="Contoh: Internet Dedicated, VPN MPLS, CCTV">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="bento-card p-5">
            <div class="mb-3 flex items-center justify-between"><h2 class="text-sm font-semibold text-navy-900">Kolom isian</h2>
                <button type="button" @click="add()" class="flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah kolom</button></div>
            @error('fields')<p class="mb-2 text-xs text-red-600">{{ $message }}</p>@enderror
            <p x-show="fields.length === 0" class="text-sm text-slate-500">Belum ada kolom. Contoh: Bandwidth, CID, IP Address, Jumlah Kamera.</p>
            <template x-for="(f, i) in fields" :key="i">
                <div class="mb-3 rounded-lg border border-slate-200 p-3">
                    <input type="hidden" :name="'fields[' + i + '][id]'" :value="f.id || ''">
                    <div class="grid gap-2 sm:grid-cols-6">
                        <div class="sm:col-span-3"><label class="{{ $lab }}">Nama kolom</label><input :name="'fields[' + i + '][name]'" x-model="f.name" maxlength="100" class="{{ $in }}"></div>
                        <div class="sm:col-span-2"><label class="{{ $lab }}">Tipe isian</label>
                            <select :name="'fields[' + i + '][field_type]'" x-model="f.field_type" class="{{ $in }}">@foreach ($fieldTypes as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        <div class="flex items-end gap-1">
                            <button type="button" @click="up(i)" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs text-slate-600 hover:bg-slate-50" title="Naik">↑</button>
                            <button type="button" @click="down(i)" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs text-slate-600 hover:bg-slate-50" title="Turun">↓</button>
                            <button type="button" @click="fields.splice(i, 1)" class="rounded-lg border border-red-200 px-2.5 py-2 text-xs font-medium text-red-600 hover:bg-red-50" title="Hapus kolom">✕</button>
                        </div>
                    </div>
                    <div class="mt-2" x-show="f.field_type === 'select'" x-cloak><label class="{{ $lab }}">Daftar pilihan (satu per baris)</label><textarea :name="'fields[' + i + '][options]'" x-model="f.options" rows="3" maxlength="2000" class="{{ $in }}"></textarea></div>
                </div>
            </template>
            <p class="text-xs text-slate-500">Menghapus kolom akan menyembunyikan isiannya di semua layanan pelanggan yang memakai jenis ini.</p>
        </div>
        <div class="flex justify-end gap-2"><a href="{{ route('master.jenis.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a>
            <button :disabled="loading" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i>Simpan</button></div>
    </form>
</div>
@endsection
