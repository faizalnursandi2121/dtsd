@extends('layouts.app')
@php
    $me = auth()->user(); $isSA = $me->isSuperAdmin();
    $label = $report->typeLabel();
    $tabs = ['form' => 'Form '.$label, 'dok' => 'Dokumentasi '.($report->type === 'harian' ? 'Harian' : 'Bulanan')];
    $miss = session('missing', $missing ?? []);
@endphp
@section('title', $label.' - '.$report->location->name)
@section('heading', $label)
@section('content')
<div class="mb-4 bento-card flex flex-wrap items-center justify-between gap-3 p-4">
    <div>
        <p class="text-base font-semibold text-navy-900">{{ $report->location->name }} <span class="text-sm font-normal text-slate-500">· {{ $report->location->region->name }}</span></p>
        <p class="text-xs text-slate-500">{{ $label }} · {{ $report->periodLabel() }} · Teknisi: {{ $report->creator?->name }}
            @if ($report->isFinal()) · Final {{ $report->finalized_at?->format('d/m/Y H:i') }} oleh {{ $report->finalizer?->name }}@endif
            @if ($report->template_name) · Template: {{ $report->template_name }}@endif
            @if ($report->schedule) · Jadwal PM {{ $report->schedule->planned_date->format('d/m/Y') }}@endif</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $report->isFinal() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $report->status }}</span>
        <a href="{{ route('pmr.pdf', [$report, 'doc' => $doc]) }}" class="flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium hover:bg-slate-50"><i data-lucide="file-text" class="h-4 w-4"></i> PDF</a>
        <a href="{{ route('pmr.print', [$report, 'doc' => $doc]) }}" target="_blank" class="flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium hover:bg-slate-50"><i data-lucide="printer" class="h-4 w-4"></i> Cetak</a>
        @if ($isSA && $report->isFinal())
            <form method="POST" action="{{ route('pmr.reopen', $report) }}" onsubmit="return confirm('Buka kembali laporan ini agar Admin dapat memperbaikinya?')">@csrf<button class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800 hover:bg-amber-100">Buka kembali</button></form>
        @endif
        @if ($isSA || ($canEdit && $report->created_by === $me->id))
            <form method="POST" action="{{ route('pmr.destroy', $report) }}" onsubmit="return confirm('Hapus laporan beserta semua fotonya? Tindakan ini tidak dapat dibatalkan.')">@csrf @method('DELETE')<button class="rounded-lg border border-red-300 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button></form>
        @endif
    </div>
</div>

@if (session('success'))<div class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('success') }}</div>@endif
@if ($errors->any())<div class="mb-3 rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
@if ($miss)<div class="mb-3 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-900"><b>Foto wajib yang belum diunggah:</b> {{ collect($miss)->take(12)->implode(' · ') }}@if (count($miss) > 12) · dan {{ count($miss) - 12 }} lainnya @endif</div>@endif
@if (! $canEdit)<div class="mb-3 rounded-md border border-slate-200 bg-slate-50 px-4 py-2 text-xs text-slate-600">{{ $isSA ? 'Super Admin hanya melihat formulir ini.' : ($report->isFinal() ? 'Laporan sudah final dan terkunci.' : 'Anda tidak dapat mengubah laporan ini.') }}</div>@endif

<div class="mb-3 flex gap-1 border-b border-slate-200">
    @foreach ($tabs as $k => $t)
        <a href="{{ route('pmr.edit', [$report, 'tab' => $k]) }}" class="-mb-px border-b-2 px-4 py-2 text-sm font-medium {{ $doc === $k ? 'border-navy-800 text-navy-900' : 'border-transparent text-slate-500 hover:text-slate-800' }}">{{ $t }}</a>
    @endforeach
</div>

<style>{!! $css !!}</style>
@if ($canEdit)
<form method="POST" action="{{ route('pmr.update', $report) }}" id="pmform" data-upload="{{ route('pmr.photo.store', $report) }}" data-csrf="{{ csrf_token() }}">
    @csrf @method('PUT')
    <input type="hidden" name="doc" value="{{ $doc }}">
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 sm:p-5">{!! $html !!}</div>
    <div class="sticky bottom-0 z-10 mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-white/95 px-1 py-3 backdrop-blur">
        <a href="{{ route('pmr.index', $report->type) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
        <button name="aksi" value="simpan" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900">Simpan</button>
        @if ($miss)<button name="aksi" value="final" onclick="document.getElementById('lanjut').value=1; return confirm('Masih ada foto wajib yang belum diunggah. Tetap finalisasi? Laporan akan terkunci.')" class="rounded-lg border border-amber-400 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-100">Tetap finalisasi</button>
        @else<button name="aksi" value="final" onclick="return confirm('Finalisasi laporan? Setelah final, laporan terkunci{{ $report->type === 'bulanan' ? ' dan jadwal PM ditandai Terlaksana' : '' }}.')" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Simpan &amp; Finalisasi</button>@endif
        <input type="hidden" name="lanjut" id="lanjut" value="0">
    </div>
</form>
<script>{!! $js !!}</script>
@else
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-3 sm:p-5">{!! $html !!}</div>
    <div class="mt-4"><a href="{{ route('pmr.index', $report->type) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a></div>
@endif
@endsection
