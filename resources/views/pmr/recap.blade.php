@extends('layouts.app')
@php $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200'; @endphp
@section('title', 'Rekap PM Harian')
@section('heading', 'Rekap PM Harian 1–31')
@section('content')
<form method="GET" class="mb-4 bento-card p-3">
    <div class="grid gap-2 sm:grid-cols-3">
        <select name="location_id" class="{{ $sel }}">@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($loc && $loc->id === $l->id)>{{ $l->region->name }} · {{ $l->name }}</option>@endforeach</select>
        <input type="month" name="bulan" value="{{ $bulan }}" class="{{ $sel }}">
        <div class="flex gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900">Tampilkan</button>
        @if ($loc)<a href="{{ route('pmr.recap', ['location_id' => $loc->id, 'bulan' => $bulan, 'format' => 'pdf']) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">PDF</a><a href="{{ route('pmr.recap', ['location_id' => $loc->id, 'bulan' => $bulan, 'format' => 'cetak']) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50">Cetak</a>@endif</div>
    </div>
</form>
@if (! $loc)
    <div class="bento-card p-10 text-center text-sm text-slate-600">Belum ada lokasi.</div>
@else
<p class="mb-2 text-xs text-slate-600">✓ normal · ✗ NOK/down · F foto/bukti kurang · — tidak dicek. Dibuat otomatis dari laporan PM Harian.</p>
<div class="overflow-x-auto bento-card">
    <table class="min-w-full border-collapse text-xs">
        <thead class="bg-slate-50"><tr><th class="sticky left-0 bg-slate-50 px-2 py-2 text-left">Item</th>@for ($d = 1; $d <= $days; $d++)<th class="px-1 py-2 text-center">{{ $d }}</th>@endfor</tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr class="border-t border-slate-100"><td class="sticky left-0 whitespace-nowrap bg-white px-2 py-1">{{ $r['l'] }}</td>@for ($d = 1; $d <= $days; $d++)@php $c = $r['cells'][$d]; @endphp<td class="px-1 py-1 text-center {{ in_array($c, ['✗', 'F'], true) ? 'font-bold text-red-600' : ($c === '✓' ? 'text-emerald-700' : 'text-slate-400') }}">{{ $c }}</td>@endfor</tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-3 grid gap-3 sm:grid-cols-3">
    <div class="bento-card p-3"><p class="text-xs text-slate-500">Total hari cek</p><p class="text-xl font-bold">{{ $count }}</p></div>
    <div class="bento-card p-3"><p class="text-xs text-slate-500">Hari normal</p><p class="text-xl font-bold text-emerald-700">{{ $normal }}</p></div>
    <div class="bento-card p-3"><p class="text-xs text-slate-500">Hari ada NOK/down</p><p class="text-xl font-bold text-red-600">{{ $nok }}</p></div>
</div>
@endif
@endsection
