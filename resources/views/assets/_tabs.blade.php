@php $onAssets = request()->routeIs('assets.*'); @endphp
<div class="mb-4 bento-card overflow-hidden">
    <div class="flex gap-1 overflow-x-auto border-b border-slate-200 px-2 pt-2">
        <a href="{{ route('assets.index') }}" class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold {{ $onAssets ? 'border-navy-800 text-navy-800' : 'border-transparent text-slate-500 hover:text-navy-800' }}"><i data-lucide="barcode" class="h-4 w-4"></i> Daftar Asset</a>
        <a href="{{ route('transactions.index') }}" class="flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold {{ ! $onAssets ? 'border-navy-800 text-navy-800' : 'border-transparent text-slate-500 hover:text-navy-800' }}"><i data-lucide="arrow-left-right" class="h-4 w-4"></i> Masuk &amp; Keluar</a>
    </div>
    @if ($onAssets && isset($categories, $category))
        <div class="flex gap-1.5 overflow-x-auto bg-slate-50 px-3 py-2">
            @foreach ($categories as $c)
                <a href="{{ route('assets.index', ['category' => $c->id]) }}" class="whitespace-nowrap rounded-full px-3.5 py-1.5 text-xs font-semibold {{ $c->id === $category->id ? 'bg-navy-800 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100' }}">{{ $c->name }}</a>
            @endforeach
        </div>
    @endif
</div>
