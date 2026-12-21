@extends('layouts.app')
@php $editing = (bool) $c; @endphp
@section('title', $editing ? 'Edit Pelanggan' : 'Tambah Pelanggan')
@section('heading', $editing ? 'Edit Pelanggan' : 'Tambah Pelanggan')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $lab = 'mb-1 block text-xs font-medium text-slate-600';
    $oc = old('contacts');
    $os = old('services');
    $initC = $oc !== null ? array_values($oc) : $contacts;
    $initS = $os !== null ? array_map(fn ($s) => ['type_id' => $s['type_id'] ?? '', 'name' => $s['name'] ?? '', 'f' => (object) ($s['f'] ?? [])], array_values($os)) : $services;
@endphp
<div class="mx-auto max-w-5xl">
    <a href="{{ route('master.pelanggan.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Master Data</a>
    <form method="POST" action="{{ $editing ? route('master.pelanggan.update', $c) : route('master.pelanggan.store') }}" class="space-y-5"
          x-data="{ loading: false, contacts: {{ json_encode($initC) }}, services: {{ json_encode($initS) }}, types: {{ json_encode($types) }},
                    addC() { this.contacts.push({ name: '', position: '', phone: '', email: '' }) },
                    addS() { this.services.push({ type_id: '', name: '', f: {} }) },
                    fieldsOf(tid) { const t = this.types.find(x => String(x.id) === String(tid)); return t ? t.fields : [] } }" @submit="loading = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="bento-card p-5">
            <h2 class="mb-3 text-sm font-semibold text-navy-900">Data pelanggan</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="{{ $lab }}">Wilayah</label>
                    <select name="region_id" required class="{{ $in }}"><option value="">Pilih wilayah...</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(old('region_id', $c?->region_id) == $id)>{{ $n }}</option>@endforeach</select></div>
                <div><label class="{{ $lab }}">Nama pelanggan</label><input name="name" value="{{ old('name', $c?->name) }}" required maxlength="150" class="{{ $in }}"></div>
                <div class="sm:col-span-2"><label class="{{ $lab }}">Alamat</label><textarea name="address" rows="2" maxlength="1000" class="{{ $in }}">{{ old('address', $c?->address) }}</textarea></div>
                <div><label class="{{ $lab }}">Kuota PM (Preventive Maintenance)</label>
                    <select name="pm_interval_months" class="{{ $in }}"><option value="">Tanpa PM rutin</option><option value="1" @selected(old('pm_interval_months', $c?->pm_interval_months) == 1)>1 bulan sekali</option><option value="3" @selected(old('pm_interval_months', $c?->pm_interval_months) == 3)>3 bulan sekali</option></select></div>
            </div>
        </div>

        <div class="bento-card p-5">
            <div class="mb-3 flex items-center justify-between"><h2 class="text-sm font-semibold text-navy-900">Kontak PIC</h2>
                <button type="button" @click="addC()" class="flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah PIC</button></div>
            <p x-show="contacts.length === 0" class="text-sm text-slate-500">Belum ada PIC.</p>
            <template x-for="(k, i) in contacts" :key="i">
                <div class="mb-3 grid gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-5">
                    <div><label class="{{ $lab }}">Nama</label><input :name="'contacts[' + i + '][name]'" x-model="k.name" maxlength="120" class="{{ $in }}"></div>
                    <div><label class="{{ $lab }}">Jabatan</label><input :name="'contacts[' + i + '][position]'" x-model="k.position" maxlength="120" class="{{ $in }}"></div>
                    <div><label class="{{ $lab }}">Telepon</label><input :name="'contacts[' + i + '][phone]'" x-model="k.phone" maxlength="50" class="{{ $in }}"></div>
                    <div><label class="{{ $lab }}">Email</label><input type="email" :name="'contacts[' + i + '][email]'" x-model="k.email" maxlength="150" class="{{ $in }}"></div>
                    <div class="flex items-end"><button type="button" @click="contacts.splice(i, 1)" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Hapus</button></div>
                </div>
            </template>
        </div>

        <div class="bento-card p-5">
            <div class="mb-3 flex items-center justify-between"><h2 class="text-sm font-semibold text-navy-900">Layanan</h2>
                <button type="button" @click="addS()" class="flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah layanan</button></div>
            <p class="mb-3 text-xs text-slate-500">Pilih jenis layanan, kolom isian menyesuaikan jenisnya. Jenis dan kolomnya diatur di <a href="{{ route('master.jenis.index') }}" class="font-medium text-navy-700 underline">Master Data &rsaquo; Jenis Layanan</a>.</p>
            <p x-show="services.length === 0" class="text-sm text-slate-500">Belum ada layanan.</p>
            <template x-for="(s, i) in services" :key="i">
                <div class="mb-3 rounded-lg border border-slate-200 p-3">
                    <div class="grid gap-2 sm:grid-cols-5">
                        <div class="sm:col-span-2"><label class="{{ $lab }}">Jenis layanan</label>
                            <select :name="'services[' + i + '][type_id]'" x-model="s.type_id" required class="{{ $in }}"><option value="">Pilih jenis...</option>
                                <template x-for="tp in types" :key="tp.id"><option :value="String(tp.id)" :selected="String(tp.id) === String(s.type_id)" x-text="tp.name"></option></template></select></div>
                        <div class="sm:col-span-2"><label class="{{ $lab }}">Nama / keterangan layanan</label><input :name="'services[' + i + '][name]'" x-model="s.name" maxlength="150" class="{{ $in }}" placeholder="Contoh: Internet Kantor Pusat"></div>
                        <div class="flex items-end"><button type="button" @click="services.splice(i, 1)" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Hapus layanan</button></div>
                    </div>
                    <p x-show="s.type_id && fieldsOf(s.type_id).length === 0" x-cloak class="mt-2 text-xs text-slate-500">Jenis ini belum punya kolom isian.</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                        <template x-for="f in fieldsOf(s.type_id)" :key="s.type_id + '-' + f.id">
                            <div :class="f.type === 'textarea' ? 'sm:col-span-3' : ''"><label class="{{ $lab }}" x-text="f.name"></label>
                                <template x-if="f.type === 'select'"><select :name="'services[' + i + '][f][' + f.id + ']'" x-model="s.f[f.id]" class="{{ $in }}"><option value="">-</option><template x-for="o in f.options" :key="o"><option :value="o" x-text="o"></option></template></select></template>
                                <template x-if="f.type === 'textarea'"><textarea :name="'services[' + i + '][f][' + f.id + ']'" x-model="s.f[f.id]" rows="2" maxlength="500" class="{{ $in }}"></textarea></template>
                                <template x-if="f.type !== 'select' && f.type !== 'textarea'"><input :type="f.type === 'number' ? 'number' : (f.type === 'date' ? 'date' : 'text')" step="any" :name="'services[' + i + '][f][' + f.id + ']'" x-model="s.f[f.id]" maxlength="500" class="{{ $in }}"></template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex justify-end gap-2"><a href="{{ route('master.pelanggan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a>
            <button :disabled="loading" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i>Simpan</button></div>
    </form>
</div>
@endsection
