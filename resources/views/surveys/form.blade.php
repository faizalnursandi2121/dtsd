@extends('layouts.app')
@php $editing = (bool) $s; @endphp
@section('title', $editing ? 'Edit Laporan Survei' : 'Tambah Laporan Survei')
@section('heading', $editing ? 'Edit Laporan Survei' : 'Tambah Laporan Survei')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $lab = 'mb-1 block text-sm font-medium';
    $v = fn ($k, $d = null) => old($k, $s?->$k ?? $d);
@endphp
<div class="mx-auto max-w-3xl">
    <a href="{{ route('surveys.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Data Survei</a>
    @if ($locations->isEmpty())
        <div class="bento-card p-6 text-sm text-slate-700">Anda belum memiliki lokasi yang dikelola. Minta Super Admin menugaskan lokasi lewat menu Kelola User.</div>
    @else
    <form method="POST" action="{{ $editing ? route('surveys.update', $s) : route('surveys.store') }}" enctype="multipart/form-data" class="space-y-5 bento-card p-5"
          x-data="{ loading: false, names: [], err: '',
            pick(e) { const fs = Array.from(e.target.files); this.err = '';
                if (fs.length > 10) { this.err = 'Maksimal 10 file sekali unggah.'; }
                if (fs.some(f => f.size > 10 * 1024 * 1024)) { this.err = 'Ukuran tiap file maksimal 10 MB.'; }
                this.names = fs.map(f => f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)'); } }"
          @submit="if (err) { $event.preventDefault(); return } loading = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div><label class="{{ $lab }}">Judul laporan</label><input name="title" value="{{ $v('title') }}" required maxlength="200" class="{{ $in }}" placeholder="Contoh: Survei jaringan Kantor Cikarang"></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="{{ $lab }}">Lokasi <span class="font-normal text-slate-400">(wilayah ikut lokasi)</span></label>
                <select name="location_id" required class="{{ $in }}"><option value="">Pilih lokasi...</option>
                    @foreach ($locations->groupBy(fn ($l) => $l->region->name) as $region => $ls)
                        <optgroup label="{{ $region }}">@foreach ($ls as $l)<option value="{{ $l->id }}" @selected($v('location_id') == $l->id)>{{ $l->name }}</option>@endforeach</optgroup>
                    @endforeach
                </select></div>
            <div><label class="{{ $lab }}">Tanggal survei</label><input type="date" name="survey_date" value="{{ old('survey_date', $s?->survey_date?->toDateString() ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $in }}"></div>
        </div>
        <div><label class="{{ $lab }}">Keterangan <span class="font-normal text-slate-400">(opsional)</span></label><textarea name="notes" rows="3" maxlength="3000" class="{{ $in }}" placeholder="Ringkasan hasil atau catatan survei">{{ $v('notes') }}</textarea></div>

        @if ($editing && $s->files->isNotEmpty())
            <div>
                <p class="{{ $lab }}">File saat ini <span class="font-normal text-slate-400">(centang untuk menghapus)</span></p>
                <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                    @foreach ($s->files as $f)
                        <li class="flex items-center justify-between gap-2 px-3 py-2"><span class="min-w-0 truncate"><a href="{{ route('surveys.file', $f) }}" target="_blank" class="text-navy-800 hover:underline">{{ $f->original_name }}</a> <span class="text-xs text-slate-500">{{ $f->sizeLabel() }}</span></span>
                            <label class="flex shrink-0 items-center gap-1.5 text-xs text-red-600"><input type="checkbox" name="remove_files[]" value="{{ $f->id }}" class="rounded border-slate-300"> Hapus</label></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <label class="{{ $lab }}">{{ $editing ? 'Tambah file' : 'File laporan' }} <span class="font-normal text-slate-400">(PDF, Word, Excel, PowerPoint, jpg/png · maks 10 MB per file)</span></label>
            <input type="file" name="files[]" multiple @unless($editing) required @endunless accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png" @change="pick($event)" class="block w-full rounded-lg border border-slate-300 bg-white p-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-navy-800 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white">
            <ul class="mt-2 space-y-0.5 text-xs text-slate-600"><template x-for="n in names"><li x-text="n"></li></template></ul>
            <p x-show="err" x-text="err" class="mt-1 text-sm text-red-600"></p>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <a href="{{ route('surveys.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</a>
            <button :disabled="loading" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="loading ? 'Menyimpan...' : 'Simpan'"></span></button>
        </div>
    </form>
    @endif
</div>
@endsection
