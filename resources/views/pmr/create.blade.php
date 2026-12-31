@extends('layouts.app')
@php
    $label = $type === 'harian' ? 'PM Harian' : 'PM Bulanan';
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
@endphp
@section('title', 'Isi '.$label)
@section('heading', 'Isi '.$label.' Baru')
@section('content')
<form method="POST" action="{{ route('pmr.store', $type) }}" class="max-w-xl bento-card space-y-4 p-5">
    @csrf
    <div>
        <label class="mb-1 block text-sm font-medium">Pelanggan / lokasi</label>
        <select name="location_id" required class="{{ $in }}"><option value="">— pilih —</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id', $loc) == $l->id)>{{ $l->region->name }} · {{ $l->name }}</option>@endforeach</select>
        @error('location_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div id="tplbox" @if ($templates->isEmpty()) hidden @endif>
        <label class="mb-1 block text-sm font-medium">Template {{ $label }}</label>
        <select name="pm_template_id" id="tplsel" class="{{ $in }}"></select>
        @error('pm_template_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-slate-500">Template ditentukan oleh Super Admin sesuai kebutuhan pelanggan.</p>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">{{ $type === 'harian' ? 'Tanggal PM' : 'Tanggal pelaksanaan PM' }}</label>
        <input type="date" name="report_date" required max="{{ now()->toDateString() }}" value="{{ old('report_date', now()->toDateString()) }}" class="{{ $in }}">
        @error('report_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-slate-500">{{ $type === 'harian' ? 'Satu laporan per lokasi per hari.' : 'Satu laporan per lokasi per bulan. Jika ada jadwal PM yang terbuka, laporan ini ditautkan ke jadwal tersebut.' }}</p>
    </div>
    <div class="flex justify-end gap-2">
        <a href="{{ route('pmr.index', $type) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
        <button class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900">Mulai mengisi</button>
    </div>
</form>
<script>
(function () {
  var T = {!! json_encode($templates->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'locs' => $t->locations->pluck('id')->all()])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!};
  var loc = document.querySelector('[name=location_id]'), sel = document.getElementById('tplsel'), box = document.getElementById('tplbox'), old = {{ (int) old('pm_template_id') }};
  function fill() {
    if (!T.length) return;
    var id = +loc.value, ok = T.filter(function (t) { return !t.locs.length || t.locs.indexOf(id) > -1; });
    sel.innerHTML = ''; box.hidden = !id;
    if (id && !ok.length) { var o = document.createElement('option'); o.value = ''; o.textContent = 'Tidak ada template tersedia — form standar dipakai'; sel.appendChild(o); return; }
    ok.forEach(function (t) { var o = document.createElement('option'); o.value = t.id; o.textContent = t.name; if (t.id === old) o.selected = true; sel.appendChild(o); });
  }
  loc.addEventListener('change', fill); fill();
})();
</script>
@endsection
