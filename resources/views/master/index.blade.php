@extends('layouts.app')
@section('title', 'Master Data · '.$cfg['title'])
@section('heading', 'Master Data')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $blank = [];
    foreach ($cfg['fields'] as $f) { $blank[$f['key']] = $f['type'] === 'check' ? false : ''; }
    $reopen = $errors->any() && old('_ui_form') === 'master';
    $editId = old('_ui_mode') === 'edit' && ctype_digit((string) old('_ui_id')) ? (int) old('_ui_id') : null;
    $rowData = function ($r) use ($cfg) {
        $d = [];
        foreach ($cfg['fields'] as $f) { $d[$f['key']] = $f['type'] === 'check' ? (bool) $r->{$f['key']} : (string) $r->{$f['key']}; }
        return $d;
    };
@endphp

<div x-data="{
        form: { open: @js($reopen), mode: @js($editId ? 'edit' : 'add'), action: @js($editId ? route('master.update', [$entity, $editId]) : route('master.store', $entity)), data: @js($reopen ? array_merge($blank, old(), ['id' => $editId]) : $blank), loading: false },
        del: { open: false, action: '', name: '', loading: false },
        add() { this.form = { open: true, mode: 'add', action: '{{ route('master.store', $entity) }}', data: @js($blank), loading: false } },
        edit(data, action) { data.id = action.split('/').pop(); this.form = { open: true, mode: 'edit', action: action, data: data, loading: false } },
        ask(name, action) { this.del = { open: true, action: action, name: name, loading: false } }
     }" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { form.open = false; del.open = false }">

    @include('master._tabs', ['active' => $entity])

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex gap-2">
            <input name="q" value="{{ $q }}" placeholder="Cari nama..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-64 focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200">
            <button class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-600 hover:bg-slate-50" aria-label="Cari"><i data-lucide="search" class="h-4 w-4"></i></button>
            @if ($q !== '')<a href="{{ route('master.index', $entity) }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        </form>
        <button @click="add()" class="flex items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900">
            <i data-lucide="plus" class="h-4 w-4"></i> Tambah {{ $cfg['title'] }}
        </button>
    </div>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center ">
            <i data-lucide="inbox" class="mx-auto h-10 w-10 text-slate-300"></i>
            <p class="mt-3 font-medium text-slate-700">{{ $q !== '' ? 'Data tidak ditemukan' : 'Belum ada data '.strtolower($cfg['title']) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $q !== '' ? 'Coba kata kunci lain.' : 'Klik tombol Tambah untuk mulai.' }}</p>
        </div>
    @else
        {{-- Tabel (tablet dan desktop) --}}
        <div class="hidden overflow-hidden bento-card md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        @foreach (array_keys($cfg['columns']) as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach
                        @if ($cfg['active'])<th class="px-4 py-3">Status</th>@endif
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $r)
                        <tr>
                            @foreach ($cfg['columns'] as $fn)<td class="px-4 py-3">{{ $fn($r) }}</td>@endforeach
                            @if ($cfg['active'])
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $r->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                            @endif
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <button @click='edit({{ json_encode($rowData($r)) }}, "{{ route('master.update', [$entity, $r->id]) }}")' class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></button>
                                    @if ($cfg['active'])
                                        <form method="POST" action="{{ route('master.toggle', [$entity, $r->id]) }}">@csrf @method('PATCH')
                                            <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i data-lucide="{{ $r->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4"></i></button>
                                        </form>
                                    @endif
                                    <button @click='ask({{ json_encode($r->name) }}, "{{ route('master.destroy', [$entity, $r->id]) }}")' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (HP) --}}
        <div class="space-y-3 md:hidden">
            @foreach ($rows as $r)
                <div class="bento-card p-4 ">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold text-navy-900">{{ $r->name }}</p>
                        @if ($cfg['active'])
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $r->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        @endif
                    </div>
                    <dl class="mt-2 space-y-1 text-sm">
                        @foreach ($cfg['columns'] as $h => $fn)
                            @continue($h === 'Nama')
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $h }}</dt><dd class="text-right">{{ $fn($r) }}</dd></div>
                        @endforeach
                    </dl>
                    <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                        <button @click='edit({{ json_encode($rowData($r)) }}, "{{ route('master.update', [$entity, $r->id]) }}")' class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="pencil" class="h-4 w-4"></i> Edit</button>
                        @if ($cfg['active'])
                            <form method="POST" action="{{ route('master.toggle', [$entity, $r->id]) }}" class="flex-1">@csrf @method('PATCH')
                                <button class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700">{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                        <button @click='ask({{ json_encode($r->name) }}, "{{ route('master.destroy', [$entity, $r->id]) }}")' class="rounded-lg border border-red-200 px-3 py-2 text-red-600" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    {{-- Modal tambah/edit --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="form.open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 sm:items-center sm:p-4" @mousedown.self="form.open = false">
        <form method="POST" :action="form.action" @submit="form.loading = true" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:rounded-2xl">
            @csrf
            <input type="hidden" name="_ui_form" value="master">
            <input type="hidden" name="_ui_mode" :value="form.mode">
            <input type="hidden" name="_ui_id" :value="form.data.id || ''">
            <input type="hidden" name="_method" :value="form.mode === 'edit' ? 'PUT' : 'POST'">
            <h2 class="mb-4 text-lg font-semibold text-navy-900" x-text="(form.mode === 'edit' ? 'Edit ' : 'Tambah ') + '{{ $cfg['title'] }}'"></h2>
            @if ($reopen)<x-form-errors />@endif
            <div class="space-y-4">
                @foreach ($cfg['fields'] as $f)
                    @if ($f['type'] === 'check')
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $f['key'] }}" value="1" x-model="form.data.{{ $f['key'] }}" class="rounded border-slate-300"> {{ $f['label'] }}</label>
                    @else
                        <div>
                            <label class="mb-1 block text-sm font-medium">{{ $f['label'] }}</label>
                            @if ($f['type'] === 'select')
                                <select name="{{ $f['key'] }}" x-model="form.data.{{ $f['key'] }}" required class="{{ $in }}">
                                    <option value="">Pilih...</option>
                                    @foreach ($options[$f['key']] as $val => $text)<option value="{{ $val }}">{{ $text }}</option>@endforeach
                                </select>
                            @else
                                <input type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" name="{{ $f['key'] }}" x-model="form.data.{{ $f['key'] }}" {{ $f['type'] === 'text' ? 'required' : '' }} class="{{ $in }}">
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="form.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="form.loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="form.loading ? 'Menyimpan...' : 'Simpan'"></span></button>
            </div>
        </form>
    </div>

    {{-- Konfirmasi hapus --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del.open = false">
        <form method="POST" :action="del.action" @submit="del.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-red-100 text-red-600"><i data-lucide="trash-2" class="h-5 w-5"></i></div>
            <h2 class="text-lg font-semibold text-navy-900">Hapus data ini?</h2>
            <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="del.name"></span> akan dihapus permanen. Data yang masih dipakai tidak bisa dihapus.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="del.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="del.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i><span x-text="del.loading ? 'Menghapus...' : 'Ya, hapus'"></span></button>
            </div>
        </form>
    </div>
</div>
@endsection
