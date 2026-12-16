@php $tabs = ['wilayah' => ['Wilayah', route('master.index', 'wilayah')], 'pelanggan' => ['Pelanggan', route('master.pelanggan.index')], 'jenislayanan' => ['Jenis Layanan', route('master.jenis.index')], 'kategori' => ['Kategori Aset', route('master.index', 'kategori')], 'subkategori' => ['Sub Kategori', route('master.index', 'subkategori')]]; @endphp
<div class="mb-4 flex gap-1 overflow-x-auto bento-card p-1">
    @foreach ($tabs as $key => [$label, $url])
        <a href="{{ $url }}" class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium {{ $active === $key ? 'bg-navy-800 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
    @endforeach
</div>
