<!doctype html>
<html lang="id">
<head>
    @include('layouts.head')
    <title>@yield('title', 'Dashboard') · Data Teknis Service Delivery</title>
</head>
<body class="font-sans text-[#333] antialiased"
      x-data="{ sidebar: false, mini: (() => { try { return localStorage.getItem('dtsd.mini') === '1' } catch (e) { return false } })(), menu: false, bell: false, pmModal: {{ ($pmPopup ?? false) ? 'true' : 'false' }},
        toggle() { if (window.innerWidth >= 1024) { this.mini = ! this.mini; try { localStorage.setItem('dtsd.mini', this.mini ? '1' : '0') } catch (e) {} } else { this.sidebar = ! this.sidebar } } }"
      @keydown.escape.window="menu = false; bell = false; pmModal = false">
@php
    $u = auth()->user();
    // Jumlah untuk lencana menu; gagal query tidak boleh merusak halaman
    try { $badgeAsset = \App\Models\Asset::visibleTo($u)->count(); } catch (\Throwable $e) { $badgeAsset = null; }
    $badgePm = null;
    try { $badgeEmp = \App\Models\Employee::count(); } catch (\Throwable $e) { $badgeEmp = null; }
    // [label, ikon, url, pola route, lencana, warna lencana]
    $groups = [
        'Utama' => [['Dashboard', 'gauge', route('dashboard'), 'dashboard', null, null]],
        'Data' => [
            ['Data Asset', 'barcode', route('assets.index'), ['assets.*', 'transactions.*'], $badgeAsset, 'bg-[#1AB394]'],
            ['Data Karyawan', 'users', route('employees.index'), 'employees.*', $badgeEmp, 'bg-[#0073B7]'],
            ['Data Survei', 'map-pinned', route('surveys.index'), 'surveys.*', null, null],
        ],
        'Data Preventive Maintenance' => [
            ['Kuota PM', 'calendar-check', route('pm.quota'), 'pm.quota', null, null],
            ['Jadwal PM', 'calendar-clock', route('pm.index'), ['pm.index', 'pm.create', 'pm.edit'], $badgePm, 'bg-[#8B5CF6]'],
            ['PM Harian', 'file-spreadsheet', route('pmr.index', 'harian'), 'pmr.harian', null, null],
            ['PM Bulanan', 'file-text', route('pmr.index', 'bulanan'), 'pmr.bulanan', null, null],
            ...($u->isSuperAdmin() ? [['Template', 'clipboard-check', route('pmt.index'), 'pmt.*', null, null]] : []),
        ],
        'Dokumen' => [
            ['Work Instruction', 'book-open-check', route('wi.index'), 'wi.*', null, null],
            ['Form Checklist', 'clipboard-check', route('checklists.index'), 'checklists.*', null, null],
        ],
    ];
    $admin = [];
    if ($u->isSuperAdmin()) {
        $admin[] = ['Kelola User', 'user-cog', route('users.index'), 'users.*', null, null];
        $admin[] = ['Master Data', 'database', route('master.pelanggan.index'), 'master.*', null, null];
    }
    $admin[] = ['Log Aktivitas', 'history', route('logs.index'), 'logs.*', null, null];
    $admin[] = ['Profil', 'circle-user', route('profile.edit'), 'profile.*', null, null];
    $groups['Sistem'] = $admin;
    // Notifikasi jadwal PM untuk teknisi (Admin): jadwal baru/berubah, jatuh tempo <= 3 hari, dan terlambat.
    $pmNotif = collect(); $pmNew = 0;
    if (! $u->isSuperAdmin()) {
        try {
            $unseen = \Illuminate\Support\Facades\DB::table('pm_schedule_technicians')->where('user_id', $u->id)->whereNull('seen_at')->pluck('pm_schedule_id')->all();
            $pmNotif = \App\Models\PmSchedule::with('location')
                ->whereHas('technicians', fn ($q) => $q->where('users.id', $u->id))->where('status', 'Terjadwal')
                ->where(fn ($q) => $q->whereIn('id', $unseen)->orWhereDate('planned_date', '<=', today()->addDays(3)))
                ->orderBy('planned_date')->limit(8)->get();
            $pmNotif->each(fn ($n) => $n->is_new = in_array($n->id, $unseen, true));
            $pmNew = $pmNotif->where('is_new', true)->count();
        } catch (\Throwable $e) { }
    }
    $pmPopup = $pmNew > 0 && ! session()->has('pm_popup_shown');
    if ($pmPopup) { session(['pm_popup_shown' => true]); }
    $initials = collect(preg_split('/\s+/', trim($u->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $quick = [['Data Asset', 'barcode', route('assets.index')], ['Masuk & Keluar Asset', 'arrow-left-right', route('transactions.index')], ['Data Karyawan', 'users', route('employees.index')], ['Work Instruction', 'book-open-check', route('wi.index')], ['Form Checklist', 'clipboard-check', route('checklists.index')]];
    $create = [['Masuk / Keluar Barang', 'arrow-left-right', route('transactions.index'), 'text-[#D81B60]'], ['Isi Form Checklist', 'clipboard-check', route('checklists.index'), 'text-[#F39C12]'], ['Laporan Survei', 'map-pinned', route('surveys.create'), 'text-[#0073B7]']];
    if ($u->isSuperAdmin()) { array_unshift($create, ['Asset Baru', 'barcode', route('assets.create'), 'text-[#1AB394]']); }
    if ($u->isSuperAdmin()) { $create[] = ['Work Instruction Baru', 'book-open-check', route('wi.create'), 'text-[#605CA8]']; }
@endphp

{{-- HEADER ATAS --}}
<header class="print:hidden fixed inset-x-0 top-0 z-40 flex h-12 items-center justify-between bg-navy-800 px-3 text-white shadow-md sm:px-4">
    <div class="flex items-center gap-2 sm:gap-3">
        <button @click="toggle()" title="Buka/tutup menu" aria-label="Buka atau tutup menu" class="rounded p-1.5 text-slate-200 transition hover:bg-navy-900 hover:text-white"><i data-lucide="menu" class="h-4 w-4"></i></button>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded bg-white text-navy-800"><i data-lucide="network" class="h-4 w-4"></i></span>
            <span class="leading-none"><span class="text-sm font-extrabold tracking-tight">DATA TEKNIS</span><span class="ml-1.5 hidden border-l border-white/25 pl-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300 md:inline-block">Service Delivery</span></span>
        </a>
        <div class="ml-4 hidden items-center gap-0.5 border-l border-white/15 pl-3 xl:flex">
            @foreach ($quick as [$ql, $qi, $qh])
                <a href="{{ $qh }}" title="{{ $ql }}" aria-label="{{ $ql }}" class="rounded px-2.5 py-2 text-slate-200 transition hover:bg-navy-900 hover:text-white"><i data-lucide="{{ $qi }}" class="h-4 w-4"></i></a>
            @endforeach
        </div>
    </div>
    <div class="flex items-center gap-2 sm:gap-3">
        <form method="GET" action="{{ route('assets.index') }}" class="hidden items-center sm:flex">
            <input name="q" type="text" placeholder="Cari asset..." class="h-7 w-40 rounded-l bg-white px-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-400 md:w-48" aria-label="Cari asset">
            <button type="submit" title="Cari" aria-label="Cari" class="flex h-7 items-center justify-center rounded-r border-l border-white/15 bg-[#2B547E] px-2.5 text-white transition hover:bg-[#356698]"><i data-lucide="search" class="h-3.5 w-3.5"></i></button>
        </form>
        @if (! $u->isSuperAdmin())
        <div class="relative" @click.outside="bell = false">
            <button @click="bell = ! bell" class="relative rounded p-1.5 text-slate-200 transition hover:bg-navy-900 hover:text-white" title="Notifikasi jadwal PM" aria-label="Notifikasi jadwal PM"><i data-lucide="calendar-clock" class="h-4 w-4"></i>
                @if ($pmNotif->count())<span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">{{ $pmNotif->count() }}</span>@endif</button>
            <div x-show="bell" x-cloak x-transition.opacity class="absolute right-0 z-50 mt-1.5 w-72 rounded-md border border-slate-200 bg-white text-xs text-slate-700 shadow-lg">
                <p class="border-b border-slate-100 px-3 py-2 font-semibold text-navy-900">Jadwal PM Anda</p>
                @forelse ($pmNotif as $n)
                    <a href="{{ route('pm.index', ['mine' => 1]) }}" class="block border-b border-slate-50 px-3 py-2 hover:bg-slate-50"><span class="font-medium">{{ $n->location->name }}</span>@if ($n->is_new) <span class="ml-1 rounded bg-sky-100 px-1 text-[10px] font-semibold text-sky-800">Baru</span>@endif
                        <br><span class="{{ $n->planned_date->lt(today()) ? 'text-red-600' : 'text-slate-500' }}">{{ $n->planned_date->format('d/m/Y') }}{{ $n->planned_date->lt(today()) ? ' · terlambat' : '' }}</span></a>
                @empty
                    <p class="px-3 py-3 text-slate-500">Tidak ada jadwal PM yang perlu perhatian.</p>
                @endforelse
                <a href="{{ route('pm.index', ['mine' => 1]) }}" class="block px-3 py-2 text-center font-medium text-navy-800 hover:bg-slate-50">Lihat semua jadwal saya</a>
            </div>
        </div>
        @endif
        <div class="relative" @click.outside="menu = false">
            <button @click="menu = ! menu" class="flex h-7 items-center gap-1 rounded px-2.5 text-xs font-medium text-slate-100 transition hover:bg-navy-900"><span>Buat Baru</span><i data-lucide="chevron-down" class="h-3 w-3"></i></button>
            <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 z-50 mt-1.5 w-52 rounded-md border border-slate-200 bg-white py-1 text-xs text-slate-700 shadow-lg">
                @foreach ($create as [$cl, $ci, $ch, $cc])
                    <a href="{{ $ch }}" class="flex items-center gap-2 px-3 py-2 hover:bg-slate-100"><i data-lucide="{{ $ci }}" class="h-3.5 w-3.5 {{ $cc }}"></i> {{ $cl }}</a>
                @endforeach
            </div>
        </div>
        <div class="flex items-center gap-2 border-l border-white/15 pl-2 sm:pl-3">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2" title="Profil">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-sky-500 text-[11px] font-bold text-white">{{ $initials }}</span>
                <span class="hidden text-xs font-medium text-slate-100 md:inline">{{ $u->name }}</span>
            </a>
            <span class="h-2 w-2 rounded-full bg-emerald-400" title="{{ $u->roleLabel() }} online"></span>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button title="Keluar" aria-label="Keluar" class="rounded p-1.5 text-slate-300 transition hover:bg-navy-900 hover:text-white"><i data-lucide="log-out" class="h-4 w-4"></i></button>
            </form>
        </div>
    </div>
</header>

{{-- Latar gelap saat menu HP terbuka --}}
<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar=false" class="fixed inset-0 z-30 bg-black/50 lg:hidden print:hidden"></div>

{{-- SIDEBAR GELAP --}}
<aside class="print:hidden fixed bottom-0 left-0 top-12 z-30 flex w-56 -translate-x-full flex-col justify-between bg-snipe-side text-snipe-text transition-all duration-200 lg:translate-x-0"
       :class="{ 'translate-x-0': sidebar, 'lg:w-56': ! mini, 'lg:w-14': mini }">
    <nav class="min-h-0 flex-1 overflow-y-auto py-2">
        @foreach ($groups as $title => $items)
            <p class="px-4 pb-1 pt-3 text-[10px] font-bold uppercase tracking-widest text-slate-500" :class="{ 'lg:hidden': mini }">{{ $title }}</p>
            <div class="hidden border-t border-white/10 pb-1 pt-1" :class="{ 'lg:block': mini }"></div>
            @foreach ($items as [$label, $icon, $href, $pattern, $badge, $bc])
                @php
                    $on = request()->routeIs(...(array) $pattern);
                    if (in_array($pattern, ['pmr.harian', 'pmr.bulanan'], true)) {
                        $ty = substr($pattern, 4); $rp = request()->route(); $rr = $rp?->parameter('report');
                        $curType = $rp?->parameter('type') ?? ($rr instanceof \App\Models\PmReport ? $rr->type : (request()->routeIs('pmr.recap') ? 'harian' : null));
                        $on = request()->routeIs('pmr.*') && $curType === $ty;
                    }
                @endphp
                <a href="{{ $href }}" title="{{ $label }}" @if ($on) aria-current="page" @endif class="nav-link {{ $on ? 'nav-link-active' : '' }}" :class="{ 'lg:justify-center lg:px-0': mini }">
                    <i data-lucide="{{ $icon }}" class="h-4 w-4 shrink-0 {{ $on ? 'text-[#00A65A]' : '' }}"></i>
                    <span class="min-w-0 flex-1 truncate" :class="{ 'lg:hidden': mini }">{{ $label }}</span>
                    @if ($badge !== null)<span class="rounded px-1.5 font-mono text-[10px] text-white {{ $bc }}" :class="{ 'lg:hidden': mini }">{{ $badge }}</span>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="shrink-0 border-t border-white/10 p-3 text-[11px] text-slate-400" :class="{ 'lg:hidden': mini }">
        <p class="truncate font-semibold text-slate-200">{{ $u->roleLabel() }}</p>
        <p class="mt-0.5 flex items-center gap-1 truncate text-[10px] text-emerald-400"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span> Online{{ $u->region ? ' • '.$u->region->name : '' }}</p>
    </div>
</aside>

<div class="min-w-0 pt-12 transition-all duration-200 print:pl-0 print:pt-0" :class="mini ? 'lg:pl-14' : 'lg:pl-56'">
    <main class="w-full p-4 sm:p-5 print:p-0">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 print:hidden">
            <h1 class="text-xl font-semibold tracking-tight text-slate-800">@yield('heading', 'Dashboard')</h1>
            <div class="flex items-center gap-1.5 text-xs text-slate-500"><a href="{{ route('dashboard') }}" class="flex items-center gap-1 hover:text-navy-800"><i data-lucide="house" class="h-3.5 w-3.5"></i> Home</a><span>/</span><span class="font-medium text-slate-700">@yield('heading', 'Dashboard')</span></div>
        </div>
        @if (session('temp_password'))
            <div class="mb-4 rounded-xl border border-navy-200 bg-navy-50 p-4 text-sm" x-data="{ copied: false }">
                <p class="font-semibold text-navy-900">Password sementara (hanya tampil sekali)</p>
                <p class="mt-1 text-slate-700">Email: <span class="font-medium">{{ session('temp_password')['email'] }}</span></p>
                <div class="mt-2 flex items-center gap-2">
                    <code class="rounded-lg bg-white px-3 py-1.5 text-base font-semibold tracking-wide ring-1 ring-slate-200">{{ session('temp_password')['password'] }}</code>
                    <button type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium hover:bg-slate-50"
                        @click="navigator.clipboard.writeText('{{ session('temp_password')['password'] }}'); copied = true" x-text="copied ? 'Tersalin' : 'Salin'"></button>
                </div>
                <p class="mt-2 text-xs text-slate-500">User wajib menggantinya saat login pertama.</p>
            </div>
        @endif
        @if (session('warning'))
            <div class="mb-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i><span>{{ session('warning') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">
                <ul class="list-inside list-disc space-y-0.5">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif
        @if ($pmPopup ?? false)
        <div x-show="pmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="pmModal = false">
            <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl">
                <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-sky-100 text-sky-700"><i data-lucide="calendar-clock" class="h-5 w-5"></i></div>
                <h2 class="text-lg font-semibold text-navy-900">Anda mendapat jadwal PM</h2>
                <p class="mt-1 text-sm text-slate-600">Super Admin telah menjadwalkan Preventive Maintenance untuk Anda:</p>
                <ul class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                    @foreach ($pmNotif->where('is_new', true) as $n)<li class="flex items-center justify-between gap-2 px-3 py-2"><span class="font-medium">{{ $n->location->name }}</span><span class="shrink-0 text-slate-600">{{ $n->planned_date->format('d/m/Y') }}</span></li>@endforeach
                </ul>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="pmModal = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Nanti</button>
                    <a href="{{ route('pm.index', ['mine' => 1]) }}" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900">Lihat jadwal</a>
                </div>
            </div>
        </div>
        @endif
        @yield('content')
    </main>
</div>

@if (session('success'))
    <div x-data="{ s: true }" x-init="setTimeout(() => s = false, 4500)" x-show="s" x-transition x-cloak
         class="fixed right-4 top-16 z-50 flex max-w-sm items-center gap-2 rounded-xl bg-navy-900 px-4 py-3 text-sm font-medium text-white shadow-lg" role="status">
        <i data-lucide="circle-check" class="h-5 w-5 shrink-0 text-emerald-400"></i><span>{{ session('success') }}</span>
    </div>
@endif

@stack('scripts')
</body>
</html>
