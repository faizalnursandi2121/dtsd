@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('heading', 'Log Aktivitas')
@section('content')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(['q', 'action', 'from', 'to', 'region_id', 'user_id'])->contains(fn ($k) => filled(request($k)));
    $badge = ['tambah' => 'bg-emerald-100 text-emerald-700', 'ubah' => 'bg-sky-100 text-sky-700', 'hapus' => 'bg-red-100 text-red-700',
        'transaksi' => 'bg-amber-100 text-amber-700', 'ekspor' => 'bg-violet-100 text-violet-700'];
    $cls = fn ($a) => $badge[$a] ?? 'bg-slate-100 text-slate-600';
@endphp
<form method="GET" class="mb-4 bento-card p-3 ">
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <input name="q" value="{{ request('q') }}" placeholder="Cari deskripsi atau pengguna..." class="{{ $sel }}">
        <select name="action" class="{{ $sel }}"><option value="">Semua aksi</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst($a) }}</option>@endforeach</select>
        @if ($isSA)
            <select name="user_id" class="{{ $sel }}"><option value="">Semua pengguna</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected(request('user_id') == $id)>{{ $n }}</option>@endforeach</select>
            <select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected(request('region_id') == $id)>{{ $n }}</option>@endforeach</select>
        @endif
        <label class="flex items-center gap-2 text-sm text-slate-600">Dari <input type="date" name="from" value="{{ request('from') }}" class="{{ $sel }} flex-1"></label>
        <label class="flex items-center gap-2 text-sm text-slate-600">Sampai <input type="date" name="to" value="{{ request('to') }}" class="{{ $sel }} flex-1"></label>
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
        @if ($filtered)<a href="{{ route('logs.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        @unless ($isSA)<span class="text-xs text-slate-500">Hanya aktivitas di wilayah Anda.</span>@endunless
        <span class="ml-auto">@include('partials.export-menu', ['route' => 'logs.export'])</span>
    </div>
</form>

@if ($rows->isEmpty())
    <div class="bento-card p-10 text-center ">
        <i data-lucide="history" class="mx-auto h-10 w-10 text-slate-300"></i>
        <p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada log yang cocok' : 'Belum ada aktivitas tercatat' }}</p>
    </div>
@else
    <div class="space-y-2">
        @foreach ($rows as $l)
            <div class="bento-card p-4 ">
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                    <span class="rounded-full px-2.5 py-0.5 font-medium {{ $cls($l->action) }}">{{ ucfirst($l->action) }}</span>
                    <span>{{ $l->created_at->format('d/m/Y H:i:s') }}</span>
                    <span>·</span><span class="font-medium text-slate-700">{{ $l->user_name }}</span>
                    <span>·</span><span>{{ $l->subject_type }}</span>
                    @if ($l->region_id && isset($regionNames[$l->region_id]))<span>·</span><span>{{ $regionNames[$l->region_id] }}</span>@endif
                    @if ($isSA && $l->ip_address)<span class="ml-auto">{{ $l->ip_address }}</span>@endif
                </div>
                <p class="mt-1.5 text-sm text-slate-800">{{ $l->description }}</p>
                @if ($l->old_values || $l->new_values)
                    <details class="mt-2 text-xs">
                        <summary class="cursor-pointer font-medium text-navy-600">Lihat perubahan data</summary>
                        <div class="mt-2 grid gap-2 md:grid-cols-2">
                            @if ($l->old_values)<div><p class="mb-1 font-semibold text-slate-500">Sebelum</p><pre class="max-h-48 overflow-auto rounded-lg bg-slate-50 p-2 whitespace-pre-wrap break-words">{{ json_encode($l->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>@endif
                            @if ($l->new_values)<div><p class="mb-1 font-semibold text-slate-500">Sesudah</p><pre class="max-h-48 overflow-auto rounded-lg bg-slate-50 p-2 whitespace-pre-wrap break-words">{{ json_encode($l->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>@endif
                        </div>
                    </details>
                @endif
            </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $rows->links() }}</div>
@endif
@endsection
