{{-- Tombol Ekspor (Excel / PDF). Membawa filter yang sedang aktif. Pemakaian: @include('partials.export-menu', ['route' => 'pm.export']) --}}
<div x-data="{ o: false }" class="relative">
    <button type="button" @click="o = !o" @click.outside="o = false" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Ekspor</button>
    <div x-show="o" x-cloak class="absolute right-0 z-10 mt-1 w-44 overflow-hidden rounded-lg bg-white text-sm shadow-lg ring-1 ring-slate-200">
        <a href="{{ route($route, array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Excel (.xlsx)</a>
        <a href="{{ route($route, array_merge(request()->query(), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2.5 hover:bg-slate-50"><i data-lucide="file-text" class="h-4 w-4"></i> PDF</a>
    </div>
</div>
