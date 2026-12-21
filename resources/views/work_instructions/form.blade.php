@extends('layouts.app')
@php $editing = (bool) $wi; @endphp
@section('title', $editing ? 'Edit Work Instruction' : 'Tambah Work Instruction')
@section('heading', $editing ? 'Edit Work Instruction' : 'Tambah Work Instruction')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $raw = old('steps', $wi ? $wi->steps->map(fn ($x) => ['section' => $x->section, 'title' => $x->title, 'parameter' => \App\Http\Controllers\WorkInstructionController::cleanParameter((string) $x->parameter)])->all() : [['section' => '', 'title' => '', 'parameter' => '', 'description' => '']]);
    $initial = collect($raw)->values()->map(fn ($t, $i) => ['id' => $i + 1, 'section' => (string) ($t['section'] ?? ''), 'title' => (string) ($t['title'] ?? ''), 'parameter' => (string) ($t['parameter'] ?? ''), 'description' => (string) ($t['description'] ?? '')])->all();
    if (! $initial) { $initial = [['id' => 1, 'section' => '', 'title' => '', 'parameter' => '', 'description' => '']]; }
@endphp
<div class="mx-auto max-w-3xl">
    <a href="{{ $editing ? route('wi.show', $wi) : route('wi.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali</a>
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('wi.update', $wi) : route('wi.store') }}" class="space-y-5 bento-card p-5 "
          x-data="{ steps: @js($initial), next: {{ count($initial) + 1 }}, loading: false,
            add() { const l = this.steps[this.steps.length - 1]; this.steps.push({ id: this.next++, section: l ? l.section : '', title: '', parameter: '' }); },
            remove(i) { if (this.steps.length > 1) this.steps.splice(i, 1); },
            move(i, d) { const j = i + d; if (j < 0 || j >= this.steps.length) return; const t = this.steps[i]; this.steps[i] = this.steps[j]; this.steps[j] = t; this.steps = [...this.steps]; } }"
          @submit="loading = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div><label class="mb-1 block text-sm font-medium">Judul</label><input name="title" value="{{ old('title', $wi?->title) }}" required class="{{ $in }}" placeholder="Contoh: Pengecekan Access Point Down"></div>
        <div><label class="mb-1 block text-sm font-medium">Kategori</label><input name="category" value="{{ old('category', $wi?->category) }}" required list="kategori-wi" class="{{ $in }}" placeholder="Contoh: Troubleshooting"><datalist id="kategori-wi">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist></div>
        <div><label class="mb-1 block text-sm font-medium">Deskripsi</label><textarea name="description" rows="3" class="{{ $in }}">{{ old('description', $wi?->description) }}</textarea></div>

        <div class="rounded-xl bg-slate-50 p-4">
            <p class="mb-3 text-sm font-semibold text-navy-900">Informasi dokumen <span class="font-normal text-slate-500">(opsional)</span></p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="mb-1 block text-xs text-slate-500">No. Dokumen</label><input name="doc_number" value="{{ old('doc_number', $wi?->doc_number) }}" maxlength="50" class="{{ $in }}" placeholder="WI-SD-001"></div>
                <div><label class="mb-1 block text-xs text-slate-500">Revisi</label><input name="revision" value="{{ old('revision', $wi?->revision) }}" maxlength="20" class="{{ $in }}" placeholder="00"></div>
                <div><label class="mb-1 block text-xs text-slate-500">Tanggal Terbit</label><input type="date" name="issued_on" value="{{ old('issued_on', $wi?->issued_on?->toDateString()) }}" class="{{ $in }}"></div>
                <div><label class="mb-1 block text-xs text-slate-500">Departemen</label><input name="department" value="{{ old('department', $wi?->department) }}" maxlength="150" class="{{ $in }}"></div>
            </div>
            <div class="mt-3 space-y-3">
                @foreach (['purpose' => '0.1 Tujuan', 'scope' => '0.2 Ruang Lingkup', 'responsibility' => '0.3 Tanggung Jawab', 'tools' => '0.4 Alat & Perlengkapan', 'definitions' => '0.5 Definisi & Singkatan'] as $k => $lbl)
                    <div><label class="mb-1 block text-xs text-slate-500">{{ $lbl }}</label><textarea name="{{ $k }}" rows="2" class="{{ $in }}">{{ old($k, $wi?->$k) }}</textarea></div>
                @endforeach
            </div>
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between"><label class="text-sm font-medium">Langkah pekerjaan</label><span class="text-xs text-slate-500" x-text="steps.length + ' langkah'"></span></div>
            <div class="space-y-3">
                <template x-for="(s, i) in steps" :key="s.id">
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="w-8 shrink-0 text-center text-sm font-semibold text-navy-800" x-text="(i + 1)"></span>
                            <input :name="'steps[' + i + '][section]'" x-model="s.section" maxlength="150" class="{{ $in }}" placeholder="Area pemeriksaan, mis. KELISTRIKAN (kosongkan bila tanpa area)">
                            <div class="flex shrink-0">
                                <button type="button" @click="move(i, -1)" :disabled="i === 0" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 disabled:opacity-30" aria-label="Naikkan"><i data-lucide="arrow-up" class="h-4 w-4"></i></button>
                                <button type="button" @click="move(i, 1)" :disabled="i === steps.length - 1" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 disabled:opacity-30" aria-label="Turunkan"><i data-lucide="arrow-down" class="h-4 w-4"></i></button>
                                <button type="button" @click="remove(i)" :disabled="steps.length === 1" class="rounded-lg p-2 text-red-600 hover:bg-red-50 disabled:opacity-30" aria-label="Hapus langkah"><i data-lucide="x" class="h-4 w-4"></i></button>
                            </div>
                        </div>
                        <input :name="'steps[' + i + '][title]'" x-model="s.title" maxlength="200" class="{{ $in }}" placeholder="Item pemeriksaan, mis. Gembok Utama">
                        <textarea :name="'steps[' + i + '][parameter]'" x-model="s.parameter" maxlength="500" rows="2" class="{{ $in }} mt-2" placeholder="Parameter / standar pengecekan, mis. Gembok pagar dan pintu shelter berfungsi baik, tidak seret."></textarea>
                    </div>
                </template>
            </div>
            <button type="button" @click="add()" class="mt-2 flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"><i data-lucide="plus" class="h-4 w-4"></i> Tambah langkah</button>
            <p class="mt-1 text-xs text-slate-500">Isi area, item, dan parameter pemeriksaan; uraian langkah dibuat otomatis. Baris dengan nama area yang sama dikelompokkan; nomor tampil otomatis (1.1, 1.2, ... lalu 2.1, ...) dan sama di Form Checklist.</p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Lampiran <span class="font-normal text-slate-400">(jpg, png, pdf, doc, xls; maks 5 MB per file, 10 file)</span></label>
            @if ($editing && $wi->attachments->isNotEmpty())
                <div class="mb-2 space-y-1">
                    @foreach ($wi->attachments as $a)
                        <label class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm"><input type="checkbox" name="remove_attachments[]" value="{{ $a->id }}" class="rounded border-slate-300"> <span class="truncate">{{ $a->original_name }}</span><span class="ml-auto shrink-0 text-xs text-red-600">centang untuk menghapus</span></label>
                    @endforeach
                </div>
            @endif
            <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-navy-800 hover:file:bg-navy-100">
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ $editing ? route('wi.show', $wi) : route('wi.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a>
            <button :disabled="loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="loading ? 'Menyimpan...' : 'Simpan'"></span></button>
        </div>
    </form>
</div>
@endsection
