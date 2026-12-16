<div class="doc">
<div class="kat">Work Instruction · {{ $wi->category }}</div>
<h1>{{ $wi->doc_number ?: $number.'.' }} {{ $wi->title }}</h1>
@if ($wi->description)<p>{!! nl2br(e($wi->description)) !!}</p>@endif
@if ($wi->doc_number || $wi->revision || $wi->issued_on || $wi->department)
<table class="info">
    @if ($wi->doc_number)<tr><td class="k">No. Dokumen</td><td>{{ $wi->doc_number }}</td></tr>@endif
    @if ($wi->revision)<tr><td class="k">Revisi</td><td>{{ $wi->revision }}</td></tr>@endif
    @if ($wi->issued_on)<tr><td class="k">Tanggal Terbit</td><td>{{ $wi->issued_on->format('d/m/Y') }}</td></tr>@endif
    @if ($wi->department)<tr><td class="k">Departemen</td><td>{{ $wi->department }}</td></tr>@endif
</table>
@endif
@if ($wi->purpose || $wi->scope || $wi->responsibility || $wi->tools || $wi->definitions)
<h2>0. Informasi Dokumen</h2>
@foreach (['purpose' => '0.1 Tujuan', 'scope' => '0.2 Ruang Lingkup', 'responsibility' => '0.3 Tanggung Jawab', 'tools' => '0.4 Alat & Perlengkapan', 'definitions' => '0.5 Definisi & Singkatan'] as $k => $lbl)
    @if ($wi->$k)<p><b>{{ $lbl }}</b><br>{!! nl2br(e($wi->$k)) !!}</p>@endif
@endforeach
@endif
<h2>Bagian A — Langkah Kerja</h2>
@foreach ($groups as $g)
    @if ($g['name'])<h3>{{ $g['number'] }}. {{ $g['name'] }}</h3>@endif
    <table>@foreach ($g['rows'] as $r)<tr><td class="no">{{ $r['no'] }}</td><td>@if ($r['row']->title)<b>{{ $r['row']->title }}</b> — @endif{{ $r['row']->description }}</td></tr>@endforeach</table>
@endforeach
@if ($wi->attachments->isNotEmpty())
    <h2>Lampiran</h2>
    <ul>@foreach ($wi->attachments as $a)<li>{{ $a->original_name }}</li>@endforeach</ul>
    <p class="meta">File lampiran dapat diunduh dari halaman Work Instruction di website.</p>
@endif
<p class="meta">Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
</div>
