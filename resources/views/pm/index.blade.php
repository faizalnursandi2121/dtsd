@extends('layouts.app')
@section('title', 'Jadwal PM')
@section('heading', 'Jadwal PM')
@section('content')
@php
    $me = auth()->user();
    $isSA = $me->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(array_merge(['status', 'location_id', 'bulan'], $isSA ? ['assigned_to', 'mine'] : ['riwayat']))->contains(fn ($k) => filled(request($k)));
    $badge = fn ($s) => match ($s) {
        'Terlaksana' => 'bg-emerald-100 text-emerald-800',
        'Terlambat' => 'bg-red-100 text-red-700',
        'Terjadwal' => 'bg-sky-100 text-sky-800',
        'Dibatalkan' => 'bg-slate-200 text-slate-600',
        default => 'bg-amber-100 text-amber-800',
    };
@endphp
<div x-data="{ m: { type: '', open: false, action: '', title: '', loading: false, from: '' },
      ask(type, action, title) { this.m = { type, open: true, action, title, loading: false } } }"
     @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { m.open = false }">

    @if ($isSA)
        <div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
            Menu ini untuk <b>merencanakan jadwal PM</b> kepada Admin (teknisi) dan merangkum apakah PM tiap lokasi berkuota sudah terlaksana. Jadwal otomatis berstatus <b>Terlaksana</b> saat Admin memfinalisasi <b>Form PM Bulanan</b>. Rincian kuota per lokasi ada di <a href="{{ route('pm.quota') }}" class="font-semibold underline">Kuota PM</a>.
        </div>
        @if ($summary)
            <div class="mb-4 grid gap-3 sm:grid-cols-3">
                <div class="bento-card p-4"><p class="text-xs text-slate-500">Lokasi berkuota PM</p><p class="mt-1 text-2xl font-bold text-navy-900">{{ $summary['total'] }}</p></div>
                <a href="{{ route('pm.quota', ['bulan' => now()->format('Y-m'), 'status' => 'Sudah']) }}" class="bento-card p-4 hover:bg-slate-50"><p class="text-xs text-slate-500">Sudah terlaksana (bulan ini)</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['sudah'] }}</p></a>
                <a href="{{ route('pm.quota', ['bulan' => now()->format('Y-m'), 'status' => 'Belum']) }}" class="bento-card p-4 hover:bg-slate-50"><p class="text-xs text-slate-500">Belum terlaksana (bulan ini)</p><p class="mt-1 text-2xl font-bold text-red-600">{{ $summary['belum'] }}</p></a>
            </div>
        @endif
    @else
        <div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
            Halaman ini hanya <b>informasi jadwal PM</b> dari Super Admin. Setelah PM dilakukan, isi <a href="{{ route('pmr.index', 'bulanan') }}" class="font-semibold underline">PM Bulanan</a> (dan <a href="{{ route('pmr.index', 'harian') }}" class="font-semibold underline">PM Harian</a> bila ada). Jadwal yang sudah selesai otomatis hilang dari daftar ini.
        </div>
    @endif

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-navy-900">Daftar jadwal PM</h2>
        @if ($isSA)<a href="{{ route('pm.create') }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Buat Jadwal PM</a>@endif
    </div>

    <form method="GET" class="mb-4 bento-card p-3">
        <div class="grid gap-2 sm:grid-cols-2 {{ $isSA ? 'lg:grid-cols-5' : 'lg:grid-cols-3' }}">
            <select name="status" class="{{ $sel }}"><option value="">Semua status</option>@foreach (($isSA ? ['Terjadwal' => 'Terjadwal', 'Terlambat' => 'Terlambat', 'Selesai' => 'Terlaksana', 'Dibatalkan' => 'Dibatalkan'] : ['Terjadwal' => 'Terjadwal', 'Terlambat' => 'Terlambat']) as $sv => $sl)<option value="{{ $sv }}" @selected(request('status') === $sv)>{{ $sl }}</option>@endforeach</select>
            <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $l->region->name }} · {{ $l->name }}</option>@endforeach</select>
            @if ($isSA)<select name="assigned_to" class="{{ $sel }}"><option value="">Semua teknisi</option>@foreach ($admins as $id => $n)<option value="{{ $id }}" @selected(request('assigned_to') == $id)>{{ $n }}</option>@endforeach</select>@endif
            <input type="month" name="bulan" value="{{ request('bulan') }}" class="{{ $sel }}" title="Bulan rencana">
            @if ($isSA)<label class="flex items-center gap-2 px-1 text-sm text-slate-700"><input type="checkbox" name="mine" value="1" @checked(request('mine')) class="rounded border-slate-300"> Jadwal saya</label>@else<label class="flex items-center gap-2 px-1 text-sm text-slate-700"><input type="checkbox" name="riwayat" value="1" @checked(request('riwayat')) class="rounded border-slate-300"> Tampilkan yang sudah selesai</label>@endif
        </div>
        <div class="mt-2 flex items-center gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900">Terapkan</button>@if ($filtered)<a href="{{ route('pm.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200">Reset</a>@endif<span class="ml-auto">@include('partials.export-menu', ['route' => 'pm.export'])</span></div>
    </form>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center"><i data-lucide="calendar-clock" class="mx-auto h-10 w-10 text-slate-300"></i><p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada jadwal yang cocok' : 'Belum ada jadwal PM' }}</p></div>
    @else
        <div class="overflow-x-auto bento-card">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Wilayah · Lokasi</th><th class="px-4 py-3">Teknisi</th><th class="px-4 py-3">Tanggal PM</th><th class="px-4 py-3">Tanggal realisasi</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">{{ $isSA ? 'Aksi' : '' }}</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($rows as $p)
                    @php $can = $p->actionableBy($me) && $p->isOpen(); @endphp
                    <tr>
                        <td class="px-4 py-3"><span class="font-medium">{{ $p->location->name }}</span><br><span class="text-xs text-slate-500">{{ $p->location->region->name }}</span></td>
                        <td class="px-4 py-3">@foreach ($p->technicians as $tk)<div>{{ $tk->name }}@if ($tk->id === $me->id)<span class="ml-1 rounded bg-navy-50 px-1.5 py-0.5 text-[10px] font-semibold text-navy-800">Saya</span>@endif</div>@endforeach</td>
                        <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $p->planned_date->format('d/m/Y') }}
                            @if ($p->reschedule_count)<br><span class="inline-flex items-center gap-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800" title="Tanggal awal {{ $p->scheduled_date->format('d/m/Y') }}"><i data-lucide="calendar-clock" class="h-3 w-3"></i> Reschedule {{ $p->reschedule_count }}× · awal {{ $p->scheduled_date->format('d/m/Y') }}</span>@endif</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $p->realized_date ? $p->realized_date->format('d/m/Y') : '—' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge($p->label()) }}">{{ $p->label() }}</span>
                            @if ($p->report_name)<p class="mt-1 max-w-[14rem] text-[11px]"><a href="{{ route('pm.report', $p) }}" class="inline-flex items-center gap-1 font-medium text-navy-700 hover:underline"><i data-lucide="paperclip" class="h-3 w-3"></i> Laporan lama</a></p>@endif
                            @if ($p->pmReport)<p class="mt-1 text-[11px]"><a href="{{ route('pmr.edit', $p->pmReport) }}" class="font-medium text-navy-700 hover:underline">Lihat Form PM Bulanan</a></p>@endif</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-1">
                                @if ($isSA)
                                    @if ($p->isOpen())<a href="{{ route('pm.edit', $p) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>@endif
                                    <button type="button" @click='ask("delete", "{{ route('pm.destroy', $p) }}", {{ json_encode($p->location->name) }})' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                @elseif ($p->isOpen())
                                    <a href="{{ route('pmr.create', ['type' => 'bulanan', 'location_id' => $p->location_id]) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Isi PM Bulanan</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @if ($p->reschedule_count)
                        <tr class="bg-amber-50/50"><td colspan="6" class="px-4 py-1.5 text-[11px] text-slate-600">
                            @foreach ($p->reschedules()->with('user')->get() as $rs)<span class="mr-3">↻ {{ $rs->from_date->format('d/m/Y') }} → {{ $rs->to_date->format('d/m/Y') }} ({{ $rs->user->name }}): {{ $rs->reason }}</span>@endforeach
                        </td></tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    @if ($isSA)
    <div x-show="m.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="m.open = false">
        <form method="POST" :action="m.action" @submit="m.loading = true" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <h2 class="text-lg font-semibold text-navy-900">Hapus jadwal PM?</h2>
            <p class="mt-1 text-sm text-slate-600" x-text="m.title"></p>
            <p class="mt-2 text-sm text-slate-600">Jadwal beserta riwayat jadwal ulangnya akan dihapus permanen.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="m.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button :disabled="m.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60" x-text="m.loading ? 'Menghapus...' : 'Hapus'"></button>
            </div>
        </form>
    </div>
    @endif
</div>
@endsection
