@extends('layouts.app')
@section('title', 'Jadwal PM')
@section('heading', 'Jadwal PM')
@section('content')
@php
    $me = auth()->user();
    $isSA = $me->isSuperAdmin();
    $sel = 'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $filtered = collect(array_merge(['status', 'location_id', 'bulan'], $isSA ? ['assigned_to', 'mine'] : []))->contains(fn ($k) => filled(request($k)));
    $badge = fn ($s) => match ($s) {
        'Terlaksana' => 'bg-emerald-100 text-emerald-800',
        'Pending' => 'bg-amber-100 text-amber-800',
        'Menunggu Approval' => 'bg-violet-100 text-violet-800',
        'Perlu Revisi' => 'bg-orange-100 text-orange-800',
        'Terlambat' => 'bg-red-100 text-red-700',
        'Terjadwal' => 'bg-sky-100 text-sky-800',
        'Dibatalkan' => 'bg-slate-200 text-slate-600',
        default => 'bg-amber-100 text-amber-800',
    };
@endphp
<div x-data="{ m: { type: '', open: false, action: '', title: '', loading: false, from: '' },
      ask(type, action, title, from) { this.m = { type, open: true, action, title, loading: false, from: from || '' } } }"
     @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { m.open = false }">

    <div class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs text-sky-900">
        Super Admin membuat jadwal PM untuk teknisi sesuai lokasinya. Satu jadwal dapat dikerjakan lebih dari satu teknisi. Setelah PM dilakukan, teknisi <b>mengirim laporan</b> (wajib upload file) dan PM baru berstatus <b>Terlaksana</b> setelah <b>disetujui Super Admin</b>. Teknisi juga bisa menandai <b>Pending</b> atau <b>Jadwalkan ulang</b> bila tidak bisa visit. Kuota per lokasi ada di menu <a href="{{ route('pm.quota') }}" class="font-semibold underline"><i data-lucide="calendar-clock" class="ui-action-icon" aria-hidden="true"></i>Kuota PM</a>.
    </div>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-navy-900">Daftar jadwal PM</h2>
        @if ($isSA)<a href="{{ route('pm.create') }}" class="flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="plus" class="h-4 w-4"></i> Buat Jadwal PM</a>@endif
    </div>

    <form method="GET" class="mb-4 bento-card p-3">
        <div class="grid gap-2 sm:grid-cols-2 {{ $isSA ? 'lg:grid-cols-5' : 'lg:grid-cols-3' }}">
            <select name="status" class="{{ $sel }}"><option value="">Semua status</option>@foreach (['Terjadwal' => 'Terjadwal', 'Terlambat' => 'Terlambat', 'Pending' => 'Pending', 'Menunggu Approval' => 'Menunggu Approval', 'Ditolak' => 'Perlu Revisi', 'Selesai' => 'Terlaksana', 'Dibatalkan' => 'Dibatalkan'] as $sv => $sl)<option value="{{ $sv }}" @selected(request('status') === $sv)>{{ $sl }}</option>@endforeach</select>
            <select name="location_id" class="{{ $sel }}"><option value="">Semua lokasi</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $l->region->name }} · {{ $l->name }}</option>@endforeach</select>
            @if ($isSA)<select name="assigned_to" class="{{ $sel }}"><option value="">Semua teknisi</option>@foreach ($admins as $id => $n)<option value="{{ $id }}" @selected(request('assigned_to') == $id)>{{ $n }}</option>@endforeach</select>@endif
            <input type="month" name="bulan" value="{{ request('bulan') }}" class="{{ $sel }}" title="Bulan rencana">
            @if ($isSA)<label class="flex items-center gap-2 px-1 text-sm text-slate-700"><input type="checkbox" name="mine" value="1" @checked(request('mine')) class="rounded border-slate-300"> Jadwal saya</label>@endif
        </div>
        <div class="mt-2 flex items-center gap-2"><button class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="filter" class="ui-action-icon" aria-hidden="true"></i>Terapkan</button>@if ($filtered)<a href="{{ route('pm.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-200"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Reset</a>@endif<span class="ml-auto">@include('partials.export-menu', ['route' => 'pm.export'])</span></div>
    </form>

    @if ($rows->isEmpty())
        <div class="bento-card p-10 text-center"><i data-lucide="calendar-clock" class="mx-auto h-10 w-10 text-slate-300"></i><p class="mt-3 font-medium text-slate-700">{{ $filtered ? 'Tidak ada jadwal yang cocok' : 'Belum ada jadwal PM' }}</p></div>
    @else
        <div class="overflow-x-auto bento-card">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs"><tr><th class="px-4 py-3">Wilayah · Lokasi</th><th class="px-4 py-3">Teknisi</th><th class="px-4 py-3">Tanggal PM</th><th class="px-4 py-3">Tanggal realisasi</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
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
                            @if ($p->result_notes)<p class="mt-1 max-w-[14rem] text-[11px] text-slate-500">{{ $p->result_notes }}</p>@endif
                            @if ($p->report_name)
                                <p class="mt-1 max-w-[14rem] text-[11px]"><a href="{{ route('pm.report', $p) }}" class="inline-flex items-center gap-1 font-medium text-navy-700 hover:underline"><i data-lucide="paperclip" class="h-3 w-3"></i> {{ \Illuminate\Support\Str::limit($p->report_name, 28) }}</a>
                                    @if ($p->submitted_at)<br><span class="text-slate-400">dikirim {{ $p->submitted_at->format('d/m/Y H:i') }} oleh {{ $p->submitter?->name }}</span>@endif</p>
                            @endif
                            @if ($p->review_notes)<p class="mt-1 max-w-[14rem] text-[11px] {{ $p->status === 'Ditolak' ? 'text-orange-700' : 'text-slate-500' }}">{{ $p->status === 'Ditolak' ? 'Alasan revisi: ' : 'Catatan approval: ' }}{{ $p->review_notes }}</p>@endif</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-1">
                                @if ($can)
                                    <button type="button" @click='ask("reschedule", "{{ route('pm.reschedule', $p) }}", {{ json_encode($p->location->name) }}, "{{ $p->planned_date->format('d/m/Y') }}")' class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="calendar-clock" class="ui-action-icon" aria-hidden="true"></i>Jadwalkan ulang</button>
                                    <button type="button" @click='ask("complete", "{{ route('pm.complete', $p) }}", {{ json_encode($p->location->name) }}, "")' class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"><i data-lucide="file-up" class="ui-action-icon" aria-hidden="true"></i>Kirim laporan</button>
                                    @if ($p->status !== 'Pending')<button type="button" @click='ask("pending", "{{ route('pm.pending', $p) }}", {{ json_encode($p->location->name) }}, "")' class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100"><i data-lucide="calendar-clock" class="ui-action-icon" aria-hidden="true"></i>Pending</button>@endif
                                @endif
                                @if ($isSA && $p->isAwaiting())
                                    <button type="button" @click='ask("approve", "{{ route('pm.approve', $p) }}", {{ json_encode($p->location->name) }}, "")' class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"><i data-lucide="circle-check" class="ui-action-icon" aria-hidden="true"></i>Setujui</button>
                                    <button type="button" @click='ask("reject", "{{ route('pm.reject', $p) }}", {{ json_encode($p->location->name) }}, "")' class="rounded-lg border border-orange-300 bg-orange-50 px-2.5 py-1.5 text-xs font-medium text-orange-800 hover:bg-orange-100"><i data-lucide="circle-alert" class="ui-action-icon" aria-hidden="true"></i>Tolak</button>
                                @endif
                                @if ($isSA)
                                    @if ($p->isOpen())<a href="{{ route('pm.edit', $p) }}" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Edit" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>@endif
                                    <button type="button" @click='ask("delete", "{{ route('pm.destroy', $p) }}", {{ json_encode($p->location->name) }}, "")' class="rounded-lg p-2 text-red-600 hover:bg-red-50" title="Hapus"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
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

    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="m.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="m.open = false">
        <form method="POST" :action="m.action" enctype="multipart/form-data" @submit="m.loading = true" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
            @csrf
            <template x-if="m.type === 'delete'"><input type="hidden" name="_method" value="DELETE"></template>
            <h2 class="text-lg font-semibold text-navy-900" x-text="m.type === 'reschedule' ? 'Jadwalkan ulang PM' : (m.type === 'complete' ? 'Kirim laporan PM' : (m.type === 'pending' ? 'Tandai PM pending' : (m.type === 'approve' ? 'Setujui laporan PM' : (m.type === 'reject' ? 'Tolak laporan PM' : 'Hapus jadwal PM?'))))"></h2>
            <p class="mt-1 text-sm text-slate-600" x-text="m.title"></p>
            <template x-if="m.type === 'reschedule'">
                <div class="mt-3 space-y-3">
                    <p class="text-xs text-slate-500">Tanggal rencana saat ini: <b x-text="m.from"></b></p>
                    <div><label class="mb-1 block text-sm font-medium">Tanggal baru</label><input type="date" name="to_date" required min="{{ now()->toDateString() }}" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Alasan tidak dapat visit</label><textarea name="reason" required maxlength="500" rows="2" class="{{ $in }}"></textarea></div>
                </div>
            </template>
            <template x-if="m.type === 'complete'">
                <div class="mt-3 space-y-3">
                    <div><label class="mb-1 block text-sm font-medium">Tanggal realisasi PM</label><input type="date" name="realized_date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Laporan PM (PDF, Word, Excel, atau foto; maks. 10 MB)</label><input type="file" name="report" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Catatan hasil <span class="font-normal text-slate-400">(opsional)</span></label><textarea name="result_notes" maxlength="2000" rows="3" class="{{ $in }}"></textarea></div>
                    <p class="text-xs text-slate-500">PM baru ditandai terlaksana setelah laporan disetujui Super Admin.</p>
                </div>
            </template>
            <template x-if="m.type === 'pending'">
                <div class="mt-3"><label class="mb-1 block text-sm font-medium">Alasan pending</label><textarea name="result_notes" required maxlength="2000" rows="3" class="{{ $in }}"></textarea>
                <p class="mt-1 text-xs text-slate-500">Jadwal tetap terbuka. Gunakan "Jadwalkan ulang" bila sudah ada tanggal pengganti.</p></div>
            </template>
            <template x-if="m.type === 'approve'"><div class="mt-3"><label class="mb-1 block text-sm font-medium">Catatan <span class="font-normal text-slate-400">(opsional)</span></label><textarea name="review_notes" maxlength="1000" rows="2" class="{{ $in }}"></textarea>
                <p class="mt-1 text-xs text-slate-500">PM akan ditandai Terlaksana dan dihitung pada kuota.</p></div></template>
            <template x-if="m.type === 'reject'"><div class="mt-3"><label class="mb-1 block text-sm font-medium">Alasan penolakan / bagian yang perlu direvisi</label><textarea name="review_notes" required maxlength="1000" rows="3" class="{{ $in }}"></textarea></div></template>
            <p x-show="m.type === 'delete'" class="mt-2 text-sm text-slate-600">Jadwal beserta riwayat jadwal ulangnya akan dihapus permanen.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="m.open = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                <button :disabled="m.loading" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60" :class="m.type === 'delete' ? 'bg-red-600 hover:bg-red-700' : 'bg-navy-800 hover:bg-navy-900'"><span x-show="m.type === 'delete'" x-cloak><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i></span><span x-show="m.type !== 'delete'" x-cloak><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i></span><span x-text="m.loading ? 'Menyimpan...' : (m.type === 'delete' ? 'Hapus' : 'Simpan')"></span></button>
            </div>
        </form>
    </div>
</div>
@endsection
