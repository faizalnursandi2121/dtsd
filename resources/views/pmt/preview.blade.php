@extends('layouts.app')
@section('title', 'Pratinjau template')
@section('heading', 'Pratinjau: '.$tpl->name)
@section('content')
@php $names = $tpl->type === 'harian' ? ['form' => 'Form PM Harian', 'dok' => 'Dokumentasi Harian'] : ['form' => 'Form PM Bulanan', 'dok' => 'Dokumentasi Bulanan']; @endphp
@if ($draft)
<div class="mb-3 flex flex-wrap gap-2"><button type="button" onclick="window.close(); setTimeout(function () { location.href = '{{ route('pmt.index') }}'; }, 200);" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke editor (tutup pratinjau)</button></div>
<div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-900">Pratinjau <b>{{ $names[$doc] }}</b> dari draf yang belum disimpan. Tutup tab ini lalu klik "Simpan template" di editor.</div>
<style>{!! $css !!}</style>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 sm:p-5">{!! $html !!}</div>
@else
<div class="mb-3 flex flex-wrap items-center justify-between gap-2">
    <div class="flex gap-1 border-b border-slate-200">
        @foreach ($names as $k => $n)<a href="{{ route('pmt.preview', [$tpl, 'doc' => $k]) }}" class="-mb-px border-b-2 px-4 py-2 text-sm font-medium {{ $doc === $k ? 'border-navy-800 text-navy-900' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $n }}</a>@endforeach
    </div>
    <div class="flex gap-2"><a href="{{ route('pmt.index') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke daftar</a><a href="{{ route('pmt.edit', $tpl) }}" class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900">Ubah template</a></div>
</div>
<style>{!! $css !!}</style>
<div class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 sm:p-5">{!! $html !!}</div>
@endif
@endsection
