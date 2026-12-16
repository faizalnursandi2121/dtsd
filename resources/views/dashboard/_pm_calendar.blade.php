@php
    $m = $cal['month']; $start = $m->copy()->startOfMonth(); $lead = ($start->dayOfWeekIso + 6) % 7; $n = $m->daysInMonth;
    $color = function ($i) {
        if ($i->status === 'Selesai') return 'bg-emerald-500';
        if ($i->status === 'Pending') return 'bg-amber-500';
        if ($i->status === 'Menunggu Approval') return 'bg-violet-500';
        if ($i->status === 'Ditolak') return 'bg-orange-500';
        return $i->planned_date->lt(today()) ? 'bg-red-500' : 'bg-sky-500';
    };
    $prev = $m->copy()->subMonth()->format('Y-m'); $next = $m->copy()->addMonth()->format('Y-m');
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $bln3 = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
@endphp
<div class="mb-5 grid gap-3.5 lg:grid-cols-5">
    <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm lg:col-span-2">
        <div class="mb-3 flex items-center justify-between">
            <a href="{{ route('dashboard', array_merge(request()->query(), ['pm_bulan' => $prev])) }}" class="rounded p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Bulan sebelumnya"><i data-lucide="arrow-left" class="h-4 w-4"></i></a>
            <div class="text-center"><p class="text-sm font-semibold text-navy-900">Kalender Preventive Maintenance</p><p class="text-xs text-slate-500">{{ $bulan[$m->month - 1] }} {{ $m->year }}</p></div>
            <a href="{{ route('dashboard', array_merge(request()->query(), ['pm_bulan' => $next])) }}" class="rounded p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Bulan berikutnya"><i data-lucide="chevron-right" class="h-4 w-4"></i></a>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold uppercase text-slate-400">@foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)<div>{{ $h }}</div>@endforeach</div>
        <div class="mt-1 grid grid-cols-7 gap-1 text-center text-sm">
            @for ($i = 0; $i < $lead; $i++)<div></div>@endfor
            @for ($d = 1; $d <= $n; $d++)
                @php $isToday = $m->copy()->day($d)->isToday(); $list = $cal['days'][$d] ?? []; @endphp
                <div class="relative flex h-10 flex-col items-center justify-center rounded-md {{ $list ? 'bg-sky-50 font-bold text-navy-900 ring-1 ring-sky-300' : 'text-slate-700' }} {{ $isToday ? 'outline outline-2 outline-navy-700' : '' }}" @if ($list) title="{{ collect($list)->map(fn ($x) => $x->location->name.' ('.$x->label().')')->implode(', ') }}" @endif>
                    <span>{{ $d }}</span>
                    @if ($list)<span class="mt-0.5 flex gap-0.5">@foreach (array_slice($list, 0, 3) as $x)<span class="h-1.5 w-1.5 rounded-full {{ $color($x) }}"></span>@endforeach</span>@endif
                </div>
            @endfor
        </div>
        <div class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-slate-600">
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-sky-500"></span> Terjadwal</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-red-500"></span> Terlambat</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-500"></span> Pending</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-violet-500"></span> Menunggu approval</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-orange-500"></span> Perlu revisi</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> Terlaksana</span>
        </div>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm lg:col-span-3">
        <div class="mb-3 flex items-center justify-between"><p class="text-sm font-semibold text-navy-900">Jadwal PM Anda bulan ini</p><a href="{{ route('pm.index', ['mine' => 1]) }}" class="text-xs font-medium text-navy-700 hover:underline">Lihat semua &rsaquo;</a></div>
        @forelse ($cal['items'] as $i)
            @php $dt = $i->status === 'Selesai' && $i->realized_date ? $i->realized_date : $i->planned_date; @endphp
            <a href="{{ route('pm.index', ['mine' => 1]) }}" class="flex items-center gap-3 border-b border-slate-100 py-2 last:border-0 hover:bg-slate-50">
                <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-lg {{ $color($i) }} text-white"><span class="text-base font-bold leading-none">{{ $dt->day }}</span><span class="text-[9px] uppercase">{{ $bln3[$dt->month - 1] }}</span></span>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-navy-900">{{ $i->location->name }}</span><span class="text-xs text-slate-500">{{ $i->label() }}@if ($i->reschedule_count) · reschedule {{ $i->reschedule_count }}×@endif</span></span>
            </a>
        @empty
            <p class="py-6 text-center text-sm text-slate-500">Tidak ada jadwal PM pada bulan ini.</p>
        @endforelse
    </div>
</div>
