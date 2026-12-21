@extends('layouts.app')
@section('title', $wi->title)
@section('heading', 'Work Instruction')
@section('content')
@php $isSA = auth()->user()->isSuperAdmin(); @endphp
<div class="mx-auto max-w-3xl" x-data="{ del: false, loading: false }">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 print:hidden">
        <a href="{{ route('wi.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-600 hover:text-navy-800"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali</a>
        <div class="flex flex-wrap gap-2">
            <button onclick="window.print()" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="printer" class="h-4 w-4"></i> Cetak</button>
            <a href="{{ route('wi.pdf', $wi) }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="download" class="h-4 w-4"></i> Unduh PDF</a>
            @if ($isSA)
                <a href="{{ route('wi.edit', $wi) }}" class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="pencil" class="h-4 w-4"></i> Edit</a>
                <button @click="del = true" class="flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"><i data-lucide="trash-2" class="h-4 w-4"></i> Hapus</button>
            @endif
        </div>
    </div>

    <article class="bento-card p-6  print:shadow-none print:ring-0">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Work Instruction · {{ $wi->category }}</p>
        <h1 class="mt-1 text-xl font-bold text-navy-900">{{ $wi->doc_number ?: $number.'.' }} {{ $wi->title }}</h1>
        @if ($wi->description)<p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $wi->description }}</p>@endif

        @if ($wi->doc_number || $wi->revision || $wi->issued_on || $wi->department)
            <dl class="mt-4 grid gap-2 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                @if ($wi->doc_number)<div><dt class="text-xs text-slate-500">No. Dokumen</dt><dd class="font-semibold text-navy-900">{{ $wi->doc_number }}</dd></div>@endif
                @if ($wi->revision)<div><dt class="text-xs text-slate-500">Revisi</dt><dd class="font-semibold text-navy-900">{{ $wi->revision }}</dd></div>@endif
                @if ($wi->issued_on)<div><dt class="text-xs text-slate-500">Tanggal Terbit</dt><dd class="font-semibold text-navy-900">{{ $wi->issued_on->format('d/m/Y') }}</dd></div>@endif
                @if ($wi->department)<div><dt class="text-xs text-slate-500">Departemen</dt><dd class="font-semibold text-navy-900">{{ $wi->department }}</dd></div>@endif
            </dl>
        @endif

        @if ($wi->purpose || $wi->scope || $wi->responsibility || $wi->tools || $wi->definitions)
            <h2 class="mt-6 mb-2 text-sm font-semibold text-navy-900">0. Informasi Dokumen</h2>
            <div class="space-y-3 text-sm text-slate-700">
                @foreach (['purpose' => '0.1 Tujuan', 'scope' => '0.2 Ruang Lingkup', 'responsibility' => '0.3 Tanggung Jawab', 'tools' => '0.4 Alat & Perlengkapan', 'definitions' => '0.5 Definisi & Singkatan'] as $k => $lbl)
                    @if ($wi->$k)<div><p class="font-medium text-navy-800">{{ $lbl }}</p><p class="whitespace-pre-line">{{ $wi->$k }}</p></div>@endif
                @endforeach
            </div>
        @endif

        <h2 class="mt-6 mb-2 text-sm font-semibold text-navy-900">Bagian A — Langkah Kerja</h2>
        <div class="space-y-5">
            @foreach ($groups as $g)
                <section>
                    @if ($g['name'])<h3 class="mb-2 rounded-lg bg-navy-800 px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white">{{ $g['number'] }}. {{ $g['name'] }}</h3>@endif
                    <ol class="space-y-2">
                        @foreach ($g['rows'] as $r)
                            <li class="flex gap-3 rounded-lg bg-slate-50 p-3 text-sm print:break-inside-avoid"><span class="w-10 shrink-0 font-semibold text-navy-800">{{ $r['no'] }}</span><span>@if ($r['row']->title)<span class="font-semibold text-navy-900">{{ $r['row']->title }} — </span>@endif{{ $r['row']->description }}</span></li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
        </div>

        @if ($wi->attachments->isNotEmpty())
            <h2 class="mt-6 mb-2 text-sm font-semibold text-navy-900">Lampiran</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($wi->attachments as $a)
                    @if ($a->isImage())
                        <figure class="overflow-hidden rounded-lg ring-1 ring-slate-200">
                            <img src="{{ route('wi.attachment', [$a, 'inline' => 1]) }}" alt="{{ $a->original_name }}" class="max-h-64 w-full object-contain">
                            <figcaption class="flex items-center justify-between gap-2 bg-slate-50 px-3 py-2 text-xs"><span class="truncate">{{ $a->original_name }}</span><a href="{{ route('wi.attachment', $a) }}" class="print:hidden font-medium text-navy-600 hover:underline"><i data-lucide="download" class="ui-action-icon" aria-hidden="true"></i>Unduh</a></figcaption>
                        </figure>
                    @else
                        <a href="{{ route('wi.attachment', $a) }}" class="flex items-center gap-3 rounded-lg p-3 text-sm ring-1 ring-slate-200 hover:bg-slate-50">
                            <i data-lucide="file-text" class="h-5 w-5 shrink-0 text-navy-600"></i>
                            <span class="min-w-0"><span class="block truncate font-medium">{{ $a->original_name }}</span><span class="text-xs text-slate-500">{{ number_format($a->size_bytes / 1024, 0, ',', '.') }} KB · klik untuk mengunduh</span></span>
                        </a>
                    @endif
                @endforeach
            </div>
        @endif
        <p class="mt-6 text-xs text-slate-400">Diperbarui {{ $wi->updated_at->format('d/m/Y H:i') }}@if($wi->creator) · dibuat oleh {{ $wi->creator->name }}@endif</p>
    </article>

    @if ($isSA)
        <div data-ui-dialog role="dialog" aria-modal="true" tabindex="-1" x-show="del" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @mousedown.self="del = false">
            <form method="POST" action="{{ route('wi.destroy', $wi) }}" @submit="loading = true" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
                @csrf @method('DELETE')
                <h2 class="text-lg font-semibold text-navy-900">Hapus Work Instruction ini?</h2>
                <p class="mt-1 text-sm text-slate-600">"{{ $wi->title }}" akan dihapus dari daftar. Checklist yang sudah dibuat dari WI ini tetap tersimpan.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="del = false" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="x" class="ui-action-icon" aria-hidden="true"></i>Batal</button>
                    <button :disabled="loading" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"><i data-lucide="trash-2" class="ui-action-icon" aria-hidden="true"></i>Ya, hapus</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
