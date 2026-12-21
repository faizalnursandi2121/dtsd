@extends('layouts.app')
@section('title', 'Data Karyawan')
@section('heading', 'Data Karyawan')
@section('content')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $qs = fn (array $x = []) => array_merge(request()->query(), $x);
    $sortLink = function ($k) use ($qs) { $d = request('sort') === $k && request('dir') !== 'desc' ? 'desc' : 'asc'; return route('employees.index', $qs(['sort' => $k, 'dir' => $d, 'page' => null])); };
    $arrow = fn ($k) => request('sort') === $k ? (request('dir') === 'desc' ? ' ▼' : ' ▲') : '';
    $filtered = collect(['q', 'location_id', 'status', 'job_title'])->contains(fn ($k) => filled(request($k)));
    $data = fn ($e) => ['id' => $e->id, 'nrp' => $e->nrp, 'full_name' => $e->full_name, 'job_title' => $e->job_title, 'whatsapp' => $e->whatsapp, 'email' => $e->email,
        'location_id' => (string) $e->location_id, 'status' => $e->status, 'wilayah' => $e->region_name, 'lokasi' => $e->loc_name, 'wa' => $e->waNumber()];
    $blank = ['nrp' => '', 'full_name' => '', 'job_title' => 'SD Staff', 'whatsapp' => '', 'email' => '', 'location_id' => '', 'status' => 'Aktif'];
    $editId = old('_ui_mode') === 'edit' && ctype_digit((string) old('_ui_id')) ? (int) old('_ui_id') : null;
@endphp

<div x-data="{
        form: { open: {{ $errors->any() && old('nrp') !== null ? 'true' : 'false' }}, mode: @js($editId ? 'edit' : 'add'), action: @js($editId ? route('employees.update', $editId) : route('employees.index')), data: @js(old('nrp') !== null ? array_merge($blank, old(), ['id' => $editId]) : $blank), loading: false },
        detail: { open: false, d: {} },
        del: { open: false, action: '', name: '', loading: false },
        add() { this.form = { open: true, mode: 'add', action: '{{ route('employees.index') }}', data: @js($blank), loading: false } },
        edit(d) { this.form = { open: true, mode: 'edit', action: '{{ url('karyawan') }}/' + d.id, data: d, loading: false } },
        ask(name, id) { this.del = { open: true, action: '{{ url('karyawan') }}/' + id, name: name, loading: false } }
     }" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { form.open = false; detail.open = false; del.open = false }">

    {{-- Tab wilayah --}}
    <div class="mb-4 flex gap-1 overflow-x-auto bento-card p-1 ">
        <a href="{{ route('employees.index') }}" class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium {{ ! $region ? 'bg-navy-800 text-white' : 'text-slate-600 hover:bg-slate-100' }}">Semua</a>
        @foreach ($regions as $id => $name)
            <a href="{{ route('employees.index', ['region_id' => $id]) }}" class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium {{ (string) $region === (string) $id ? 'bg-navy-800 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $name }}</a>
        @endforeach
    </div>

    <div class="mb-4 grid grid-cols-3 gap-3">
        <div class="bento-card p-4 "><p class="text-xs text-slate-500">Total karyawan</p><p class="text-2xl font-bold text-navy-900">{{ $counts['total'] }}</p></div>
        <div class="bento-card p-4 "><p class="text-xs text-slate-500">Aktif</p><p class="text-2xl font-bold text-emerald-600">{{ $counts['aktif'] }}</p></div>
        <div class="bento-card p-4 "><p class="text-xs text-slate-500">Nonaktif</p><p class="text-2xl font-bold text-slate-500">{{ $counts['nonaktif'] }}</p></div>
    </div>

    <form method="GET" class="mb-4 bento-card p-3 ">
        @if ($region)<input type="hidden" name="region_id" value="{{ $region }}">@endif
        @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}">@endif
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <input name="q" value="{{ request('q') }}" placeholder="Cari NRP, nama, WhatsApp, email..." class="{{ $sel }}">
            <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ ! $region ? $l->region->name.' · ' : '' }}{{ $l->name }}</option>@endforeach</select>
            <select name="status" class="{{ $sel }}"><option value="">Semua status</option><option @selected(request('status') === 'Aktif')>Aktif</option><option @selected(request('status') === 'Nonaktif')>Nonaktif</option></select>
            <select name="job_title" class="{{ $sel }}"><option value="">Semua jabatan</option>@foreach ($jobTitles as $j)<option @selected(request('job_title') === $j)>{{ $j }}</option>@endforeach</select>
        </div>
        <div class="mt-2 flex gap-2">
            <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
            @if ($filtered)<a href="{{ route('employees.index', $region ? ['region_id' => $region] : []) }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        </div>
    </form>

    <div class="mb-4 flex flex-wrap justify-end gap-2">
        <div x-data="{ o: false }" class="relative">
            <button type="button" @click="o = !o" @click.outside="o = false" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Ekspor</button>
            <div x-show="o" x-cloak class="absolute right-0 z-10 mt-1 w-44 overflow-hidden rounded-lg bg-white text-sm shadow-lg ring-1 ring-slate-200">
                <a href="{{ route('employees.export', $qs(['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Excel (.xlsx)</a>
                <a href="{{ route('employees.export', $qs(['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-text" class="h-4 w-4"></i> PDF</a>
            </div>
        </div>
        @if ($isSA)<button @click="add()" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="user-plus" class="h-4 w-4"></i> Tambah Karyawan</button>@endif
    </div>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center ">
            <i data-lucide="users" class="mx-auto h-10 w-10 text-slate-300"></i>
            <p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada karyawan yang cocok' : 'Belum ada data karyawan' }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $filtered ? 'Ubah atau reset filter.' : ($isSA ? 'Klik Tambah Karyawan untuk mulai.' : 'Belum ada data karyawan.') }}</p>
        </div>
    @else
        <div class="hidden overflow-hidden bento-card md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3"><a href="{{ $sortLink('nrp') }}">NRP{{ $arrow('nrp') }}</a></th><th class="px-4 py-3"><a href="{{ $sortLink('nama') }}">Nama{{ $arrow('nama') }}</a></th><th class="px-4 py-3"><a href="{{ $sortLink('jabatan') }}">Jabatan{{ $arrow('jabatan') }}</a></th><th class="px-4 py-3">WhatsApp</th><th class="px-4 py-3"><a href="{{ $sortLink('lokasi') }}">Penempatan{{ $arrow('lokasi') }}</a></th><th class="px-4 py-3"><a href="{{ $sortLink('status') }}">Status{{ $arrow('status') }}</a></th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $e)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $e->nrp }}</td>
                            <td class="px-4 py-3">{{ $e->full_name }}<br><span class="text-xs text-slate-500">{{ $e->email }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3"><span class="rounded-lg bg-navy-50 px-2 py-1 text-xs font-semibold text-navy-800">{{ $e->job_title }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $e->whatsapp }}</td>
                            <td class="px-4 py-3">{{ $e->loc_name }}<br><span class="text-xs text-slate-500">{{ $e->region_name }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $e->status === 'Aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $e->status }}</span></td>
                            <td class="px-4 py-3"><div class="flex justify-end gap-1">
                                <button @click='detail = { open: true, d: {{ json_encode($data($e)) }} }' class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Detail" aria-label="Detail"><i data-lucide="eye" class="h-4 w-4"></i></button>
                                @if ($isSA)
                                    <button @click='edit({{ json_encode($data($e)) }})' class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></button>
                                    <button @click='ask({{ json_encode($e->full_name) }}, {{ $e->id }})' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($rows as $e)
                <div class="bento-card p-4 ">
                    <div class="flex items-start justify-between gap-2">
                        <div><p class="font-semibold text-navy-900">{{ $e->full_name }}</p><p class="text-xs text-slate-500">{{ $e->nrp }} · {{ $e->job_title }}</p></div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $e->status === 'Aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $e->status }}</span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ $e->loc_name }} · {{ $e->region_name }}</p>
                    <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                        <button @click='detail = { open: true, d: {{ json_encode($data($e)) }} }' class="flex-1 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="eye" class="ui-action-icon" aria-hidden="true"></i>Detail</button>
                        @if ($isSA)
                            <button @click='edit({{ json_encode($data($e)) }})' class="flex-1 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="pencil" class="ui-action-icon" aria-hidden="true"></i>Edit</button>
                            <button @click='ask({{ json_encode($e->full_name) }}, {{ $e->id }})' class="rounded-lg border border-red-200 px-3 py-2 text-red-600" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    {{-- Detail --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="detail.open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @mousedown.self="detail.open = false">
        <div class="w-full max-w-md rounded-t-2xl bg-white p-5 shadow-xl sm:rounded-2xl">
            <div class="flex items-start justify-between"><div><h2 class="text-lg font-semibold text-navy-900" x-text="detail.d.full_name"></h2><p class="text-sm text-slate-500" x-text="detail.d.nrp"></p></div>
                <button @click="detail.open = false" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup"><i data-lucide="x" class="h-5 w-5"></i></button></div>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-xs text-slate-500">Jabatan</dt><dd class="font-medium" x-text="detail.d.job_title"></dd></div>
                <div><dt class="text-xs text-slate-500">Status</dt><dd class="font-medium" x-text="detail.d.status"></dd></div>
                <div><dt class="text-xs text-slate-500">Penempatan</dt><dd class="font-medium"><span x-text="detail.d.lokasi"></span> · <span x-text="detail.d.wilayah"></span></dd></div>
                <div><dt class="text-xs text-slate-500">No WhatsApp</dt><dd><a :href="'https://wa.me/' + detail.d.wa" target="_blank" rel="noopener" class="font-medium text-navy-600 hover:underline" x-text="detail.d.whatsapp"></a></dd></div>
                <div><dt class="text-xs text-slate-500">Email</dt><dd><a :href="'mailto:' + detail.d.email" class="font-medium text-navy-600 hover:underline" x-text="detail.d.email"></a></dd></div>
            </dl>
        </div>
    </div>

    @if ($isSA)
        <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="form.open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @mousedown.self="form.open = false">
            <form method="POST" :action="form.action" @submit="form.loading = true" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:rounded-2xl">
                @csrf
                <input type="hidden" name="_ui_mode" :value="form.mode">
                <input type="hidden" name="_ui_id" :value="form.data.id || ''">
                <input type="hidden" name="_method" :value="form.mode === 'edit' ? 'PUT' : 'POST'">
                <h2 class="mb-4 text-lg font-semibold text-navy-900" x-text="form.mode === 'edit' ? 'Edit Karyawan' : 'Tambah Karyawan'"></h2>
                <x-form-errors />
                <div class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium">NRP</label><input name="nrp" x-model="form.data.nrp" required class="{{ $in }}"></div>
                        <div><label class="mb-1 block text-sm font-medium">Status</label><select name="status" x-model="form.data.status" class="{{ $in }}"><option>Aktif</option><option>Nonaktif</option></select></div>
                    </div>
                    <div><label class="mb-1 block text-sm font-medium">Nama Lengkap</label><input name="full_name" x-model="form.data.full_name" required class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Jabatan</label><select name="job_title" x-model="form.data.job_title" required class="{{ $in }}">@foreach ($jobTitles as $j)<option>{{ $j }}</option>@endforeach</select></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium">No WhatsApp</label><input name="whatsapp" x-model="form.data.whatsapp" required inputmode="tel" placeholder="081234567890" class="{{ $in }}"></div>
                        <div><label class="mb-1 block text-sm font-medium">Email</label><input name="email" type="email" x-model="form.data.email" required class="{{ $in }}"></div>
                    </div>
                    <div><label class="mb-1 block text-sm font-medium">Penempatan (wilayah dan lokasi)</label>
                        <select name="location_id" x-model="form.data.location_id" required class="{{ $in }}"><option value="">Pilih...</option>
                            @foreach ($formLocations->groupBy(fn ($l) => $l->region->name) as $rn => $ls)<optgroup label="{{ $rn }}">@foreach ($ls as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</optgroup>@endforeach
                        </select></div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="form.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                    <button :disabled="form.loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="form.loading ? 'Menyimpan...' : 'Simpan'"></span></button>
                </div>
            </form>
        </div>

        <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del.open = false">
            <form method="POST" :action="del.action" @submit="del.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
                @csrf @method('DELETE')
                <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-red-100 text-red-600"><i data-lucide="trash-2" class="h-5 w-5"></i></div>
                <h2 class="text-lg font-semibold text-navy-900">Hapus karyawan ini?</h2>
                <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="del.name"></span> akan dihapus permanen. Untuk karyawan yang sudah tidak bekerja, lebih baik ubah statusnya menjadi Nonaktif.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="del.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                    <button :disabled="del.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i><span x-text="del.loading ? 'Menghapus...' : 'Ya, hapus'"></span></button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
