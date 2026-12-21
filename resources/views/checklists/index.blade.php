@extends('layouts.app')
@section('title', 'Form Checklist')
@section('heading', 'Form Checklist')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm text-slate-600">Template berasal dari Work Instruction. Centang satu atau lebih template, lalu unduh/cetak form kosong sekaligus; atau ubah satu template menjadi Form Checklist untuk diisi online.</p>
    <a href="{{ route('checklists.history') }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="history" class="h-4 w-4"></i> Riwayat checklist</a>
</div>
@if ($templates->isEmpty())
    <p class="mb-6 bento-card p-5 text-sm text-slate-500 ">Belum ada Work Instruction, sehingga belum ada form checklist.</p>
@else
    <form method="GET" x-data="{ pilih: [], semua: {{ json_encode($templates->pluck('id')->map(fn ($i) => (string) $i)->values()) }} }">
    <div class="sticky top-12 z-10 mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-sm">
        <label class="flex cursor-pointer items-center gap-2 font-medium text-slate-700"><input type="checkbox" class="rounded border-slate-300" :checked="pilih.length === semua.length && semua.length > 0" @change="pilih = $event.target.checked ? [...semua] : []"> Pilih semua template</label>
        <span class="text-slate-500" x-text="pilih.length + ' template dipilih'"></span>
        <span class="ml-auto flex gap-2">
            <button type="submit" formaction="{{ route('checklists.blank.multi.pdf') }}" :disabled="pilih.length === 0" class="rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-900 disabled:cursor-not-allowed disabled:opacity-40"><i data-lucide="download" class="ui-action-icon" aria-hidden="true"></i>Unduh form kosong (PDF)</button>
            <button type="submit" formaction="{{ route('checklists.blank.multi.print') }}" formtarget="_blank" :disabled="pilih.length === 0" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"><i data-lucide="printer" class="ui-action-icon" aria-hidden="true"></i>Cetak form kosong</button>
        </span>
    </div>
    <div class="grid gap-3 lg:grid-cols-2">
        @foreach ($templates as $wi)
            <div class="bento-card p-4 " :class="pilih.includes('{{ $wi->id }}') ? 'ring-2 ring-navy-600' : ''">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-medium text-navy-900">{{ $wi->doc_number ?: $wi->number().'.' }} {{ $wi->title }}</p>
                        <p class="text-xs text-slate-500">{{ $wi->category }} · {{ $wi->steps_count }} item pemeriksaan</p>
                    </div>
                    <label class="flex shrink-0 cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-600"><input type="checkbox" name="wi[]" value="{{ $wi->id }}" x-model="pilih" class="rounded border-slate-300"> Pilih</label>
                </div>
                <div class="mt-3">
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('checklists.create', $wi) }}" class="rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-900"><i data-lucide="clipboard-check" class="ui-action-icon" aria-hidden="true"></i>Ubah jadi Form Checklist</a>
                        <a href="{{ route('checklists.blank.pdf', $wi) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="ui-action-icon" aria-hidden="true"></i>Unduh PDF</a>
                        <a href="{{ route('checklists.blank.print', $wi) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="printer" class="ui-action-icon" aria-hidden="true"></i>Cetak</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    </form>
@endif
@endsection
