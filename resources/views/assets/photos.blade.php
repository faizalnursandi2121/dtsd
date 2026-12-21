@extends('layouts.app')
@section('title', 'Foto Pengecekan')
@section('heading', 'Foto Pengecekan (Audit)')
@section('content')
@php
    $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $lab = 'mb-1 block text-sm font-medium';
    $kondisi = ['Baru' => 'bg-sky-100 text-sky-700', 'Baik' => 'bg-emerald-100 text-emerald-700', 'Rusak' => 'bg-red-100 text-red-700'];
@endphp
<div class="mx-auto max-w-5xl space-y-5" x-data="{ light: { open: false, src: '', cap: '' } }" @keydown.escape.window="if ($event.target.tagName !== 'SELECT') { light.open = false }">
    <a href="{{ route('assets.index', ['category' => $category->id]) }}" class="inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Data Asset</a>

    {{-- Ringkasan item + status audit --}}
    <div class="bento-card p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $category->name }}</p>
                <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $asset->subCategory->name }} · {{ $asset->brand }}{{ $asset->type && $asset->type !== '-' ? ' '.$asset->type : '' }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $asset->location->name }}, {{ $asset->location->region->name }} · Pengelola {{ $asset->manager->name }}</p>
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                    @if ($asset->size)<span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600">Ukuran {{ $asset->size }}</span>@endif
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600">Jumlah {{ $asset->quantity }} {{ $asset->unit }}</span>
                    @if ($asset->item_condition)<span class="rounded-full px-2.5 py-0.5 font-medium {{ $kondisi[$asset->item_condition] ?? 'bg-slate-100 text-slate-600' }}">{{ $asset->item_condition }}</span>@endif
                </div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3 text-sm sm:min-w-64">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $audit['tone'] }}"><i data-lucide="calendar-check" class="h-3.5 w-3.5"></i> {{ $audit['label'] }}</span>
                <dl class="mt-2 space-y-1 text-xs text-slate-500">
                    <div class="flex justify-between gap-4"><dt>Foto terakhir</dt><dd class="font-medium text-slate-800">{{ $last?->format('d/m/Y') ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Audit berikutnya</dt><dd class="font-medium text-slate-800">{{ $due?->format('d/m/Y') ?? 'Segera unggah foto' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Jumlah foto</dt><dd class="font-medium text-slate-800">{{ $photos->count() }} / {{ $max }}</dd></div>
                </dl>
                <p class="mt-2 text-[11px] text-slate-400">Pengecekan dilakukan setiap 3 bulan.</p>
            </div>
        </div>
    </div>

    {{-- Unggah foto --}}
    <form method="POST" action="{{ route('assets.photos.store', $asset) }}" enctype="multipart/form-data" class="bento-card space-y-4 p-5"
          x-data="photoUploader()" @submit="busy = true">
        @csrf
        <div class="flex items-center gap-2"><i data-lucide="camera" class="h-5 w-5 text-navy-700"></i><h3 class="font-semibold text-slate-900">Unggah foto baru</h3></div>

        <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-6 text-center hover:border-navy-400 hover:bg-navy-50/50">
            <i data-lucide="upload" class="h-6 w-6 text-slate-400"></i>
            <span class="text-sm font-medium text-slate-700">Pilih foto atau ambil dari kamera</span>
            <span class="text-xs text-slate-500">JPG, PNG, WebP. Maksimal 6 foto sekali unggah. Foto otomatis diperkecil agar cepat terkirim.</span>
            <input x-ref="input" type="file" name="photos[]" accept="image/*" multiple class="sr-only" @change="pick($event)">
        </label>

        <div x-show="previews.length" x-cloak class="grid grid-cols-3 gap-2 sm:grid-cols-6">
            <template x-for="p in previews" :key="p.url">
                <img :src="p.url" class="aspect-square w-full rounded-lg object-cover ring-1 ring-slate-200" alt="Pratinjau foto">
            </template>
        </div>
        <p x-show="note" x-text="note" class="text-xs text-amber-700"></p>

        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="{{ $lab }}">Tanggal pengecekan</label><input type="date" name="taken_on" value="{{ old('taken_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $in }}"></div>
            <div><label class="{{ $lab }}">Keterangan <span class="font-normal text-slate-400">(opsional)</span></label><input name="caption" value="{{ old('caption') }}" maxlength="200" class="{{ $in }}" placeholder="Contoh: Pengecekan Q1, kondisi baik"></div>
        </div>
        <div class="flex justify-end">
            <button :disabled="busy || !previews.length" class="rounded-lg bg-navy-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-800 disabled:opacity-50"><i data-lucide="upload" class="ui-action-icon" aria-hidden="true"></i><span x-text="busy ? 'Mengunggah...' : 'Unggah foto'"></span></button>
        </div>
    </form>

    {{-- Galeri --}}
    <div>
        <h3 class="mb-2 text-sm font-semibold text-navy-900">Riwayat foto</h3>
        @if ($photos->isEmpty())
            <div class="bento-card p-10 text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><i data-lucide="image" class="h-6 w-6"></i></div>
                <p class="font-medium text-slate-700">Belum ada foto untuk item ini</p>
                <p class="mt-1 text-sm text-slate-500">Unggah foto pertama sebagai bukti pengecekan.</p>
            </div>
        @else
            @foreach ($photos->groupBy(fn ($p) => $p->taken_on->format('Y-m-d')) as $tgl => $group)
                <p class="mb-2 mt-4 text-xs font-semibold uppercase tracking-wider text-slate-400 first:mt-0">{{ \Carbon\Carbon::parse($tgl)->translatedFormat('d F Y') }}</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($group as $p)
                        <figure class="bento-card overflow-hidden">
                            <button type="button" class="block w-full" @click="light = { open: true, src: '{{ route('assets.photos.file', $p) }}', cap: {{ json_encode(($p->caption ?: 'Foto pengecekan').' · '.$p->taken_on->format('d/m/Y')) }} }" aria-label="Perbesar foto">
                                <img src="{{ route('assets.photos.file', $p) }}" loading="lazy" alt="{{ $p->caption ?: 'Foto pengecekan' }}" class="aspect-[4/3] w-full object-cover">
                            </button>
                            <figcaption class="flex items-start justify-between gap-2 p-3 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-800">{{ $p->caption ?: 'Tanpa keterangan' }}</p>
                                    <p class="truncate text-slate-500">{{ $p->uploader?->name ?? '-' }} · {{ $p->created_at->format('H:i') }}</p>
                                </div>
                                <form method="POST" action="{{ route('assets.photos.destroy', $p) }}" onsubmit="return confirm('Hapus foto ini?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Hapus foto" aria-label="Hapus foto"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                </form>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>

    {{-- Perbesar foto --}}
    <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="light.open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-navy-950/80 p-4" @mousedown.self="light.open = false">
        <button type="button" @click="light.open = false" class="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" aria-label="Tutup"><i data-lucide="x" class="h-5 w-5"></i></button>
        <img :src="light.src" alt="" class="max-h-[80vh] max-w-full rounded-xl shadow-2xl">
        <p class="mt-3 text-sm text-white" x-text="light.cap"></p>
    </div>
</div>

@push('scripts')
<script>
/* Perkecil foto di browser (maks 1600 px, JPEG) agar tidak melewati batas ukuran unggahan server. */
function photoUploader() {
    return {
        previews: [], busy: false, note: '',
        async pick(e) {
            const files = Array.from(e.target.files || []).slice(0, 6);
            this.previews = []; this.note = '';
            if (e.target.files.length > 6) this.note = 'Hanya 6 foto pertama yang dipakai.';
            const out = new DataTransfer();
            for (const f of files) {
                let use = f;
                try { use = await shrink(f); } catch (err) { use = f; }
                out.items.add(use);
                this.previews.push({ url: URL.createObjectURL(use) });
            }
            e.target.files = out.files;
        }
    };
}
function shrink(file) {
    return new Promise((resolve, reject) => {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return resolve(file);
        const img = new Image(); const url = URL.createObjectURL(file);
        img.onload = () => {
            const max = 1600, k = Math.min(1, max / Math.max(img.width, img.height));
            const c = document.createElement('canvas'); c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(b => { URL.revokeObjectURL(url); if (!b || b.size >= file.size) return resolve(file);
                resolve(new File([b], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' })); }, 'image/jpeg', 0.82);
        };
        img.onerror = () => { URL.revokeObjectURL(url); reject(); };
        img.src = url;
    });
}
</script>
@endpush
@endsection
