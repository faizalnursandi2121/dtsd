@extends('layouts.app')
@section('title', 'Master Data · Jenis Layanan')
@section('heading', 'Master Data')
@section('content')
<div x-data="{ del: { open: false, action: '', name: '' } }" @keydown.escape.window="del.open = false">
    @include('master._tabs', ['active' => 'jenislayanan'])
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Setiap pelanggan dapat memiliki jenis layanan yang berbeda. Atur kolom isian untuk tiap jenis, lalu pilih jenisnya saat mengisi layanan pelanggan.</p>
        <a href="{{ route('master.jenis.create') }}" class="flex shrink-0 items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Tambah Jenis Layanan</a>
    </div>
    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center"><i data-lucide="inbox" class="mx-auto h-10 w-10 text-slate-300"></i><p class="mt-3 font-medium text-slate-700">Belum ada jenis layanan</p></div>
    @else
    <div class="overflow-x-auto bento-card">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Jenis layanan</th><th class="px-4 py-3">Kolom isian</th><th class="px-4 py-3">Dipakai</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($rows as $r)
                <tr class="align-top">
                    <td class="px-4 py-3 font-medium text-navy-900">{{ $r->name }}</td>
                    <td class="px-4 py-3"><div class="flex flex-wrap gap-1">@forelse ($r->fields as $f)<span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">{{ $f->name }} <span class="text-slate-400">· {{ \App\Http\Controllers\ServiceTypeController::FIELD_TYPES[$f->field_type] ?? $f->field_type }}</span></span>@empty <span class="text-xs text-slate-400">Belum ada kolom</span>@endforelse</div></td>
                    <td class="px-4 py-3 text-xs">{{ $used[$r->id] ?? 0 }} layanan</td>
                    <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $r->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="px-4 py-3"><div class="flex justify-end gap-1">
                        <a href="{{ route('master.jenis.edit', $r) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                        <form method="POST" action="{{ route('master.jenis.toggle', $r) }}">@csrf @method('PATCH')<button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i data-lucide="toggle-right" class="h-4 w-4"></i></button></form>
                        <button type="button" @click='del = { open: true, action: "{{ route('master.jenis.destroy', $r) }}", name: {{ json_encode($r->name) }} }' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del.open = false">
        <form method="POST" :action="del.action" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">@csrf @method('DELETE')
            <h2 class="text-lg font-semibold text-navy-900">Hapus jenis layanan?</h2>
            <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="del.name"></span> beserta kolomnya akan dihapus. Jenis yang masih dipakai pelanggan tidak bisa dihapus.</p>
            <div class="mt-5 flex justify-end gap-2"><button type="button" @click="del.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button><button class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Ya, hapus</button></div>
        </form>
    </div>
</div>
@endsection
