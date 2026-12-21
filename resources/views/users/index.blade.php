@extends('layouts.app')
@section('title', 'Kelola User')
@section('heading', 'Kelola User')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $blank = ['name' => '', 'email' => '', 'role' => 'admin', 'region_id' => '', 'location_ids' => []];
    $reopen = $errors->any() && old('_ui_form') === 'user';
    $editId = old('_ui_mode') === 'edit' && ctype_digit((string) old('_ui_id')) ? (int) old('_ui_id') : null;
    $rowData = fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'region_id' => (string) $u->region_id,
        'location_ids' => $u->locations->pluck('id')->map(fn ($x) => (string) $x)->values()->all()];
    // Ringkasan akses untuk kolom Wilayah: Super Admin semua, Admin wilayah + jumlah lokasi.
    $akses = fn ($u) => $u->isSuperAdmin() ? ['Semua wilayah', 'Semua lokasi'] : [$u->region?->name ?? '-', $u->locations->count().' lokasi'];
@endphp
<div x-data="{
        locs: @js($locMap),
        form: { open: @js($reopen), mode: @js($editId ? 'edit' : 'add'), action: @js($editId ? route('users.update', $editId) : route('users.store')), data: @js($reopen ? array_merge($blank, old(), ['id' => $editId]) : $blank), loading: false },
        conf: { open: false, text: '', action: '', btn: '', danger: false, loading: false },
        add() { this.form = { open: true, mode: 'add', action: '{{ route('users.store') }}', data: @js($blank), loading: false } },
        edit(d, a) { this.form = { open: true, mode: 'edit', action: a, data: d, loading: false } },
        ask(text, action, btn, danger, method) { this.conf = { open: true, text: text, action: action, btn: btn, danger: danger, method: method || '', loading: false } }
     }" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { form.open = false; conf.open = false }">

    @if ($requests->isNotEmpty())
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
            <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold text-amber-900"><i data-lucide="key-round" class="h-4 w-4"></i> Permintaan reset password ({{ $requests->count() }})</h2>
            <div class="space-y-2">
                @foreach ($requests as $req)
                    <div class="flex flex-col gap-2 rounded-lg bg-white p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                        <div><p class="font-medium">{{ $req->user->name }} <span class="font-normal text-slate-500">· {{ $req->user->email }}</span></p>
                            <p class="text-xs text-slate-500">{{ $req->created_at->format('d/m/Y H:i') }}@if($req->user->region) · {{ $req->user->region->name }}@endif</p></div>
                        <div class="flex gap-2">
                            <button type="button" @click='ask({{ json_encode("Reset password {$req->user->name}? Password lama tidak berlaku lagi dan user otomatis keluar.") }}, "{{ route('users.reset', $req->user) }}", "Ya, reset", false)' class="rounded-lg bg-navy-800 px-3 py-2 text-xs font-semibold text-white hover:bg-navy-900"><i data-lucide="key-round" class="ui-action-icon" aria-hidden="true"></i>Reset password</button>
                            <button type="button" @click='ask("Tolak permintaan reset password ini?", "{{ route('users.reject', $req) }}", "Ya, tolak", true)' class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="circle-alert" class="ui-action-icon" aria-hidden="true"></i>Tolak</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex gap-2">
            <input name="q" value="{{ $q }}" placeholder="Cari nama atau email..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-72 focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200">
            <button class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-600 hover:bg-slate-50" aria-label="Cari"><i data-lucide="search" class="h-4 w-4"></i></button>
            @if ($q !== '')<a href="{{ route('users.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
        </form>
        <button @click="add()" class="flex items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="user-plus" class="h-4 w-4"></i> Tambah User</button>
    </div>

    @if ($users->isEmpty())
        <div class="bento-card p-10 text-center ">
            <i data-lucide="inbox" class="mx-auto h-10 w-10 text-slate-300"></i>
            <p class="mt-3 font-medium text-slate-700">User tidak ditemukan</p>
        </div>
    @else
        <div class="hidden overflow-hidden bento-card md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Peran</th><th class="px-4 py-3">Wilayah dan lokasi</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                            <td class="px-4 py-3">{{ $u->email }}</td>
                            <td class="px-4 py-3">{{ $u->roleLabel() }}</td>
                            <td class="px-4 py-3">@php [$w, $l] = $akses($u); @endphp<span class="font-medium">{{ $w }}</span><br><span class="text-xs text-slate-500" @if(! $u->isSuperAdmin()) title="{{ $u->locations->pluck('name')->implode(', ') }}" @endif>{{ $l }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <button @click='edit({{ json_encode($rowData($u)) }}, "{{ route('users.update', $u) }}")' class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></button>
                                    <button @click='ask({{ json_encode("Reset password {$u->name}? Password lama tidak berlaku lagi dan user otomatis keluar.") }}, "{{ route('users.reset', $u) }}", "Ya, reset", false)' class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Reset password" aria-label="Reset password"><i data-lucide="key-round" class="h-4 w-4"></i></button>
                                    @if ($u->id !== auth()->id())
                                        <button @click='ask({{ json_encode(($u->is_active ? "Nonaktifkan " : "Aktifkan ").$u->name."?") }}, "{{ route('users.toggle', $u) }}", "{{ $u->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}", {{ $u->is_active ? 'true' : 'false' }}, "PATCH")' class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><i data-lucide="{{ $u->is_active ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4"></i></button>
                                        <button @click='ask({{ json_encode("Hapus permanen user {$u->name}? Hanya bisa jika user belum punya riwayat data. Jika sudah, gunakan Nonaktifkan.") }}, "{{ route('users.destroy', $u) }}", "Ya, hapus", true, "DELETE")' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($users as $u)
                <div class="bento-card p-4 ">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><p class="font-semibold text-navy-900">{{ $u->name }}</p><p class="truncate text-sm text-slate-500">{{ $u->email }}</p></div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    @php([$w, $l] = $akses($u))
                    <p class="mt-2 text-sm text-slate-600">{{ $u->roleLabel() }} · {{ $w }} · {{ $l }}</p>
                    <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                        <button @click='edit({{ json_encode($rowData($u)) }}, "{{ route('users.update', $u) }}")' class="flex-1 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="pencil" class="ui-action-icon" aria-hidden="true"></i>Edit</button>
                        <button @click='ask({{ json_encode("Reset password {$u->name}? Password lama tidak berlaku lagi dan user otomatis keluar.") }}, "{{ route('users.reset', $u) }}", "Ya, reset", false)' class="flex-1 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="key-round" class="ui-action-icon" aria-hidden="true"></i>Reset password</button>
                        @if ($u->id !== auth()->id())
                            <button @click='ask({{ json_encode(($u->is_active ? "Nonaktifkan " : "Aktifkan ").$u->name."?") }}, "{{ route('users.toggle', $u) }}", "{{ $u->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}", {{ $u->is_active ? 'true' : 'false' }}, "PATCH")' class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            <button @click='ask({{ json_encode("Hapus permanen user {$u->name}? Hanya bisa jika user belum punya riwayat data. Jika sudah, gunakan Nonaktifkan.") }}, "{{ route('users.destroy', $u) }}", "Ya, hapus", true, "DELETE")' class="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Hapus</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    @endif

    {{-- Modal tambah/edit --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="form.open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @mousedown.self="form.open = false">
        <form method="POST" :action="form.action" @submit="form.loading = true" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl sm:rounded-2xl">
            @csrf
            <input type="hidden" name="_ui_form" value="user">
            <input type="hidden" name="_ui_mode" :value="form.mode">
            <input type="hidden" name="_ui_id" :value="form.data.id || ''">
            <input type="hidden" name="_method" :value="form.mode === 'edit' ? 'PUT' : 'POST'">
            <h2 class="mb-4 text-lg font-semibold text-navy-900" x-text="form.mode === 'edit' ? 'Edit User' : 'Tambah User'"></h2>
            @if ($reopen)<x-form-errors />@endif
            <div class="space-y-4">
                <div><label for="user-name" class="mb-1 block text-sm font-medium">Nama</label><input id="user-name" name="name" x-model="form.data.name" required class="{{ $in }}" @error('name') aria-invalid="true" aria-describedby="user-name-error" @enderror>@error('name')<p id="user-name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                <div><label for="user-email" class="mb-1 block text-sm font-medium">Email</label><input id="user-email" name="email" type="email" x-model="form.data.email" required class="{{ $in }}" @error('email') aria-invalid="true" aria-describedby="user-email-error" @enderror>@error('email')<p id="user-email-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1 block text-sm font-medium">Peran</label>
                    <select name="role" x-model="form.data.role" class="{{ $in }}"><option value="admin">Admin</option><option value="super_admin">Super Admin</option></select></div>
                <div x-show="form.data.role === 'admin'"><label class="mb-1 block text-sm font-medium">Wilayah</label>
                    <select name="region_id" x-model="form.data.region_id" @change="form.data.location_ids = []" :disabled="form.data.role !== 'admin'" class="{{ $in }}">
                        <option value="">Pilih wilayah...</option>
                        @foreach ($regions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                    </select></div>
                <div x-show="form.data.role === 'admin'">
                    <div class="mb-1 flex items-center justify-between">
                        <label class="block text-sm font-medium">Lokasi yang dikelola</label>
                        <button type="button" x-show="(locs[form.data.region_id] || []).length" @click="form.data.location_ids = (locs[form.data.region_id] || []).map(l => l.id)" class="text-xs font-semibold text-navy-700 hover:underline"><i data-lucide="circle-check" class="ui-action-icon" aria-hidden="true"></i>Pilih semua</button>
                    </div>
                    <p x-show="!form.data.region_id" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">Pilih wilayah dulu, lalu centang lokasi yang boleh dikelola Admin ini.</p>
                    <div x-show="form.data.region_id" class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                        <template x-for="l in (locs[form.data.region_id] || [])" :key="l.id">
                            <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-slate-50">
                                <input type="checkbox" name="location_ids[]" :value="l.id" x-model="form.data.location_ids" :disabled="form.data.role !== 'admin'" class="h-4 w-4 rounded border-slate-300 text-navy-700">
                                <span x-text="l.name"></span>
                            </label>
                        </template>
                        <p x-show="!(locs[form.data.region_id] || []).length" class="p-2 text-xs text-slate-500">Wilayah ini belum punya lokasi aktif. Tambahkan di Master Data.</p>
                    </div>
                    <p class="mt-1 text-xs text-slate-500"><span x-text="(form.data.location_ids || []).length"></span> lokasi dipilih. Admin hanya melihat dan mengelola asset di lokasi ini.</p>
                </div>
                <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600" x-show="form.data.role === 'super_admin'">Super Admin otomatis mengelola semua wilayah dan lokasi.</p>
                <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600" x-show="form.mode === 'add'">Password sementara dibuat otomatis dan ditampilkan sekali setelah disimpan.</p>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="form.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="form.loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i><span x-text="form.loading ? 'Menyimpan...' : 'Simpan'"></span></button>
            </div>
        </form>
    </div>

    {{-- Konfirmasi umum --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="conf.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="conf.open = false">
        <form method="POST" :action="conf.action" @submit="conf.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf
            <input type="hidden" name="_method" :value="conf.method || (conf.action.endsWith('/status') ? 'PATCH' : 'POST')">
            <h2 class="text-lg font-semibold text-navy-900">Konfirmasi</h2>
            <p class="mt-1 text-sm text-slate-600" x-text="conf.text"></p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="conf.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="conf.loading" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60" :class="conf.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-navy-800 hover:bg-navy-900'"><span x-show="conf.method === 'DELETE'" x-cloak><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i></span><span x-show="conf.danger && conf.method !== 'DELETE'" x-cloak><i data-lucide="circle-alert" class="ui-action-icon" aria-hidden="true"></i></span><span x-show="!conf.danger" x-cloak><i data-lucide="circle-check" class="ui-action-icon" aria-hidden="true"></i></span><span x-text="conf.loading ? 'Memproses...' : conf.btn"></span></button>
            </div>
        </form>
    </div>
</div>
@endsection
