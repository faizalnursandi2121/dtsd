@extends('layouts.app')
@section('title', 'Template PM')
@section('heading', 'Template PM')
@section('content')
<div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
    Template menentukan <b>bagian form PM Harian / PM Bulanan</b> yang muncul pada login Admin, serta item pemeriksaan tambahan sesuai kebutuhan pelanggan. Admin hanya dapat memilih template yang berstatus <b>Tampil</b> dan berlaku untuk pelanggannya. Laporan yang sudah dibuat tidak berubah bila template diedit atau dihapus.
</div>
<div class="mb-3 flex flex-wrap items-center justify-between gap-2">
    <h2 class="text-sm font-semibold text-navy-900">Daftar template</h2>
    <div class="flex gap-2">
        <a href="{{ route('pmt.create', ['type' => 'harian']) }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Template PM Harian</a>
        <a href="{{ route('pmt.create', ['type' => 'bulanan']) }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Template PM Bulanan</a>
    </div>
</div>
@if (session('success'))<div class="mb-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('success') }}</div>@endif
@if ($rows->isEmpty())
    <div class="bento-card p-10 text-center text-sm text-slate-600">Belum ada template. Tanpa template aktif, Admin memakai form standar lengkap.</div>
@else
<div class="overflow-x-auto bento-card">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Nama template</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Isi</th><th class="px-4 py-3">Pelanggan</th><th class="px-4 py-3">Dipakai</th><th class="px-4 py-3">Tampil di Admin</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @foreach ($rows as $t)
            <tr>
                <td class="px-4 py-3"><span class="font-medium">{{ $t->name }}</span>@if ($t->description)<br><span class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($t->description, 80) }}</span>@endif</td>
                <td class="px-4 py-3">{{ $t->type === 'harian' ? 'PM Harian' : 'PM Bulanan' }}</td>
                <td class="px-4 py-3 text-xs text-slate-600">{{ $t->hiddenCount() ? $t->hiddenCount().' bagian disembunyikan' : 'Semua bagian' }}@if ($t->extraCount())<br>+ {{ $t->extraCount() }} item tambahan @endif</td>
                <td class="px-4 py-3 text-xs">{{ $t->locations_count ? $t->locations_count.' pelanggan' : 'Semua pelanggan' }}</td>
                <td class="px-4 py-3 text-xs">{{ $used[$t->id] ?? 0 }} laporan</td>
                <td class="px-4 py-3">
                    <form method="POST" action="{{ route('pmt.toggle', $t) }}">@csrf
                        <button class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $t->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}" title="Klik untuk mengubah">{{ $t->is_active ? 'Tampil' : 'Disembunyikan' }}</button>
                    </form>
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap justify-end gap-1">
                        <a href="{{ route('pmt.preview', $t) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50">Pratinjau</a>
                        <a href="{{ route('pmt.edit', $t) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                        <form method="POST" action="{{ route('pmt.duplicate', $t) }}">@csrf<button class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50">Duplikat</button></form>
                        <form method="POST" action="{{ route('pmt.destroy', $t) }}" onsubmit="return confirm('Hapus template ini? Laporan yang sudah dibuat tidak terpengaruh.')">@csrf @method('DELETE')<button class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button></form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
