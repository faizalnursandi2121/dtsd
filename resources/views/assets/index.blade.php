@extends('layouts.app')
@section('title', 'Data Asset')
@section('heading', 'Data Asset')
@section('content')
@php
    $isSA = auth()->user()->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $qs = fn (array $extra = []) => array_merge(request()->query(), $extra);
    $sortLink = function ($key) use ($qs) {
        $dir = request('sort') === $key && request('dir') !== 'desc' ? 'desc' : 'asc';
        return route('assets.index', $qs(['sort' => $key, 'dir' => $dir, 'page' => null]));
    };
    $arrow = fn ($key) => request('sort') === $key ? (request('dir') === 'desc' ? ' ▼' : ' ▲') : '';
    $filtered = filled($f['location_id']) || filled($f['sub_category_id']) || $f['q'] !== '' || filled($f['status'] ?? null) || ($isSA && (filled($f['region_id']) || filled($f['manager_id'])));
    $us = (bool) $category->uses_status;
    $stBadge = ['Installed' => 'bg-emerald-100 text-emerald-700', 'Idle' => 'bg-amber-100 text-amber-700', 'Stock' => 'bg-sky-100 text-sky-700'];
    $stHint = ['Installed' => 'Terpasang di lokasi', 'Idle' => 'Ada di lokasi, tidak terpasang/dipakai', 'Stock' => 'Persediaan di gudang'];
    $kondisiBadge = ['Baru' => 'bg-sky-100 text-sky-700', 'Baik' => 'bg-emerald-100 text-emerald-700', 'Rusak' => 'bg-red-100 text-red-700'];
@endphp

<div x-data="{
        detail: { open: false, loading: false, title: '', rows: [], error: '' },
        del: { open: false, action: '', name: '', loading: false },
        async openDetail(url, title) {
            this.detail = { open: true, loading: true, title: title, rows: [], error: '' };
            try { const r = await fetch(url, { headers: { 'Accept': 'application/json' } }); if (!r.ok) throw 0; this.detail.rows = await r.json(); }
            catch (e) { this.detail.error = 'Gagal memuat rincian. Muat ulang halaman lalu coba lagi.'; }
            this.detail.loading = false;
        },
        ask(name, action) { this.del = { open: true, action: action, name: name, loading: false }; }
     }" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { detail.open = false; del.open = false }">

    @include('assets._tabs')

    {{-- Filter --}}
    <form method="GET" class="mb-4 bento-card p-3 ">
        <input type="hidden" name="category" value="{{ $category->id }}">
        @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="dir" value="{{ request('dir') }}">@endif
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
            <input name="q" value="{{ $f['q'] }}" placeholder="Cari merek, type, serial..." class="{{ $sel }} lg:col-span-2">
            @if ($isSA)
                <select name="region_id" class="{{ $sel }}"><option value="">Semua wilayah</option>@foreach ($regions as $id => $n)<option value="{{ $id }}" @selected($f['region_id'] == $id)>{{ $n }}</option>@endforeach</select>
            @endif
            <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected($f['location_id'] == $l->id)>{{ $isSA ? $l->region->name.' · ' : '' }}{{ $l->name }}</option>@endforeach</select>
            @if ($isSA)
                <select name="manager_id" class="{{ $sel }}"><option value="">Semua pengelola</option>@foreach ($managers as $m)<option value="{{ $m->id }}" @selected($f['manager_id'] == $m->id)>{{ $m->name }}</option>@endforeach</select>
            @endif
            <select name="sub_category_id" class="{{ $sel }}"><option value="">Semua sub kategori</option>@foreach ($subs as $id => $n)<option value="{{ $id }}" @selected($f['sub_category_id'] == $id)>{{ $n }}</option>@endforeach</select>
            @if ($us)<select name="status" class="{{ $sel }}"><option value="">Semua status</option>@foreach ($stBadge as $k => $cls)<option value="{{ $k }}" @selected(($f['status'] ?? null) === $k)>{{ $k }}</option>@endforeach</select>@endif
        </div>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>
            @if ($filtered)<a href="{{ route('assets.index', ['category' => $category->id]) }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif
            @unless ($isSA)<span class="text-xs text-slate-500">Data dibatasi pada asset yang Anda kelola di wilayah Anda.</span>@endunless
        </div>
    </form>

    @if ($us && $statusSummary !== null)
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($stBadge as $k => $cls)
                <a href="{{ route('assets.index', $qs(['status' => ($f['status'] ?? null) === $k ? null : $k, 'page' => null])) }}" title="{{ $stHint[$k] }}" class="flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm {{ ($f['status'] ?? null) === $k ? 'border-navy-800 ring-1 ring-navy-800' : 'border-slate-200' }} bg-white hover:bg-slate-50"><span class="rounded px-1.5 py-0.5 text-xs font-semibold {{ $cls }}">{{ $k }}</span><span class="font-mono font-bold text-navy-900">{{ number_format($statusSummary[$k] ?? 0, 0, ',', '.') }}</span><span class="hidden text-xs text-slate-500 sm:inline">{{ $stHint[$k] }}</span></a>
            @endforeach
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">
            Total {{ $category->name }}@if($filtered) (sesuai filter)@endif:
            @forelse ($summary as $unit => $total)
                <span class="font-semibold text-navy-900">{{ number_format($total, 0, ',', '.') }}{{ $category->uses_unit ? ' '.$unit : '' }}</span>@unless($loop->last), @endunless
            @empty <span class="font-semibold text-navy-900">0</span> @endforelse
        </p>
        <div class="flex flex-wrap gap-2">
            <div x-data="{ o: false }" class="relative">
                <button type="button" @click="o = !o" @click.outside="o = false" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Ekspor</button>
                <div x-show="o" x-cloak class="absolute right-0 z-10 mt-1 w-44 overflow-hidden rounded-lg bg-white text-sm shadow-lg ring-1 ring-slate-200">
                    <a href="{{ route('assets.export', $qs(['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Excel (.xlsx)</a>
                    <a href="{{ route('assets.export', $qs(['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-text" class="h-4 w-4"></i> PDF</a>
                </div>
            </div>
            @if ($isSA)<a href="{{ route('assets.create', ['category' => $category->id]) }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Tambah Asset</a>@endif
        </div>
    </div>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center ">
            <i data-lucide="package-open" class="mx-auto h-10 w-10 text-slate-300"></i>
            <p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada asset yang cocok' : 'Belum ada asset '.$category->name }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $filtered ? 'Ubah atau reset filter.' : 'Klik Tambah Asset untuk mulai.' }}</p>
        </div>
    @else
        <div class="hidden overflow-hidden bento-card md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3"><a href="{{ $sortLink('wilayah') }}">Wilayah{{ $arrow('wilayah') }}</a></th>
                        <th class="px-4 py-3"><a href="{{ $sortLink('sub') }}">Sub Kategori{{ $arrow('sub') }}</a></th>
                        <th class="px-4 py-3"><a href="{{ $sortLink('brand') }}">Merek{{ $arrow('brand') }}</a></th>
                        <th class="px-4 py-3"><a href="{{ $sortLink('type') }}">Type{{ $arrow('type') }}</a></th>
                        <th class="px-4 py-3 text-right"><a href="{{ $sortLink('total') }}">Jumlah{{ $arrow('total') }}</a></th>
                        @if ($us)<th class="px-4 py-3">Status</th>@endif
                        <th class="px-4 py-3"><a href="{{ $sortLink('diperbarui') }}">Diperbarui{{ $arrow('diperbarui') }}</a></th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $r)
                        @php $durl = route('assets.detail', ['category' => $category->id, 'region_id' => $r->region_id, 'sub_id' => $r->sub_id, 'brand' => $r->brand, 'type' => $r->type, 'unit' => $r->unit]); $title = $r->sub.' · '.$r->brand.($r->type !== '-' ? ' '.$r->type : '').' · '.$r->wilayah; @endphp
                        <tr>
                            <td class="px-4 py-3">{{ $r->wilayah }}</td>
                            <td class="px-4 py-3">{{ $r->sub }}</td>
                            <td class="px-4 py-3 font-medium">{{ $r->brand }}</td>
                            <td class="px-4 py-3">{{ $r->type }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-navy-900">{{ number_format($r->total, 0, ',', '.') }}{{ $category->uses_unit ? ' '.$r->unit : '' }}</td>
                            @if ($us)<td class="px-4 py-3"><div class="flex flex-wrap gap-1">@foreach (['Installed' => $r->n_installed ?? 0, 'Idle' => $r->n_idle ?? 0, 'Stock' => $r->n_stock ?? 0] as $k => $n)@if ($n > 0)<span title="{{ $stHint[$k] }}" class="rounded px-1.5 py-0.5 text-xs font-semibold {{ $stBadge[$k] }}">{{ $k }} {{ (int) $n }}</span>@endif @endforeach</div></td>@endif
                            <td class="px-4 py-3 text-slate-500">{{ \Carbon\Carbon::parse($r->diperbarui)->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-right"><button @click='openDetail("{{ $durl }}", {{ json_encode($title) }})' class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="list" class="h-3.5 w-3.5"></i> Detail ({{ $r->baris }})</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($rows as $r)
                @php $durl = route('assets.detail', ['category' => $category->id, 'region_id' => $r->region_id, 'sub_id' => $r->sub_id, 'brand' => $r->brand, 'type' => $r->type, 'unit' => $r->unit]); $title = $r->sub.' · '.$r->brand.($r->type !== '-' ? ' '.$r->type : '').' · '.$r->wilayah; @endphp
                <div class="bento-card p-4 ">
                    <div class="flex items-start justify-between gap-2">
                        <div><p class="font-semibold text-navy-900">{{ $r->brand }} {{ $r->type !== '-' ? $r->type : '' }}</p><p class="text-sm text-slate-500">{{ $r->sub }}</p></div>
                        <p class="shrink-0 text-lg font-bold text-navy-900">{{ number_format($r->total, 0, ',', '.') }}<span class="text-xs font-medium text-slate-500">{{ $category->uses_unit ? ' '.$r->unit : '' }}</span></p>
                    </div>
                    @if ($us)<div class="mt-2 flex flex-wrap gap-1">@foreach (['Installed' => $r->n_installed ?? 0, 'Idle' => $r->n_idle ?? 0, 'Stock' => $r->n_stock ?? 0] as $k => $n)@if ($n > 0)<span class="rounded px-1.5 py-0.5 text-xs font-semibold {{ $stBadge[$k] }}">{{ $k }} {{ (int) $n }}</span>@endif @endforeach</div>@endif
                    <p class="mt-1 text-xs text-slate-500">{{ $r->wilayah }} · {{ \Carbon\Carbon::parse($r->diperbarui)->format('d/m/Y H:i') }}</p>
                    <button @click='openDetail("{{ $durl }}", {{ json_encode($title) }})' class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-300 py-2 text-sm font-medium text-slate-700"><i data-lucide="list" class="h-4 w-4"></i> Detail ({{ $r->baris }})</button>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>
    @endif

    {{-- Modal detail --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="detail.open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @mousedown.self="detail.open = false">
        <div class="flex max-h-[90vh] w-full max-w-4xl flex-col rounded-t-2xl bg-white shadow-xl sm:rounded-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 p-4">
                <div><h2 class="text-lg font-semibold text-navy-900">Rincian asset</h2><p class="text-sm text-slate-500" x-text="detail.title"></p></div>
                <button @click="detail.open = false" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <div class="overflow-y-auto p-4">
                <p x-show="detail.loading" class="py-8 text-center text-sm text-slate-500">Memuat...</p>
                <p x-show="detail.error" x-text="detail.error" class="py-8 text-center text-sm text-red-600"></p>
                <div class="space-y-3" x-show="!detail.loading && !detail.error">
                    <template x-for="r in detail.rows" :key="r.id">
                        <div class="rounded-xl border border-slate-200 p-3 text-sm">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-navy-900"><span x-text="r.lokasi"></span> <span class="font-normal text-slate-500">· <span x-text="r.pengelola"></span></span></p>
                                    <p class="text-xs text-slate-500">Diperbarui <span x-text="r.diperbarui"></span></p>
                                </div>
                                <div class="flex gap-1">
                                    <a x-show="r.foto" :href="r.foto" class="inline-flex items-center gap-1 rounded-lg border border-navy-200 bg-navy-50 px-3 py-1.5 text-xs font-semibold text-navy-800 hover:bg-navy-100"><i data-lucide="camera" class="h-3.5 w-3.5"></i> Foto <span x-text="'(' + r.jumlah_foto + ')'"></span></a>
                                    <a :href="r.edit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="pencil" class="ui-action-icon" aria-hidden="true"></i>Edit</a>
                                    <button type="button" @click="detail.open = false; ask((r.serial ? 'SN ' + r.serial : r.lokasi), r.hapus)" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Hapus</button>
                                </div>
                            </div>
                            <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 sm:grid-cols-4">
                                <div><dt class="text-xs text-slate-500">Jumlah</dt><dd class="font-medium"><span x-text="r.jumlah"></span> <span x-text="r.satuan" class="text-slate-500"></span></dd></div>
                                <div x-show="r.serial"><dt class="text-xs text-slate-500">Serial Number</dt><dd class="font-medium" x-text="r.serial"></dd></div>
                                <div x-show="r.status"><dt class="text-xs text-slate-500">Status</dt><dd><span class="rounded px-1.5 py-0.5 text-xs font-semibold" :class="{ 'bg-emerald-100 text-emerald-700': r.status === 'Installed', 'bg-amber-100 text-amber-700': r.status === 'Idle', 'bg-sky-100 text-sky-700': r.status === 'Stock' }" x-text="r.status"></span></dd></div>
                                <div x-show="r.kondisi"><dt class="text-xs text-slate-500">Kondisi</dt><dd class="font-medium" x-text="r.kondisi"></dd></div>
                                <div x-show="r.ukuran"><dt class="text-xs text-slate-500">Ukuran</dt><dd class="font-medium" x-text="r.ukuran"></dd></div>
                                <div x-show="r.foto"><dt class="text-xs text-slate-500">Foto terakhir</dt><dd class="font-medium" x-text="r.foto_terakhir || 'Belum ada'"></dd></div>
                                <div x-show="r.keterangan" class="col-span-2 sm:col-span-4"><dt class="text-xs text-slate-500">Keterangan</dt><dd x-text="r.keterangan"></dd></div>
                            </dl>
                        </div>
                    </template>
                    <p x-show="detail.rows.length === 0" class="py-6 text-center text-sm text-slate-500">Tidak ada rincian.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Konfirmasi hapus --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del.open = false">
        <form method="POST" :action="del.action" @submit="del.loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            @csrf @method('DELETE')
            <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-red-100 text-red-600"><i data-lucide="trash-2" class="h-5 w-5"></i></div>
            <h2 class="text-lg font-semibold text-navy-900">Hapus asset ini?</h2>
            <p class="mt-1 text-sm text-slate-600"><span class="font-medium" x-text="del.name"></span> akan dihapus dari daftar. Riwayat transaksinya tetap tersimpan.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="del.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="del.loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i><span x-text="del.loading ? 'Menghapus...' : 'Ya, hapus'"></span></button>
            </div>
        </form>
    </div>
</div>
@endsection
