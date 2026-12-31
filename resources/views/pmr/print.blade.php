<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
 @page { size: A4 portrait; margin: 14mm 12mm 16mm 12mm; }
 body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #111; margin: 0; }
 .bar { background: #0f1f3d; color: #fff; padding: 10px 16px; font-family: Arial, sans-serif; font-size: 13px; }
 .bar button { background: #fff; color: #0f1f3d; border: 0; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-weight: 600; margin-left: 8px; }
 @media print { .bar { display: none; } }
 @media screen { body { background: #e5e7eb; } .sheet { max-width: 794px; margin: 16px auto; background: #fff; padding: 24px; box-shadow: 0 1px 6px rgba(0,0,0,.2); } }
 .foot { position: fixed; bottom: -11mm; left: 0; right: 0; font-size: 8px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 2px; }
 .foot .pg::after { content: "Halaman " counter(page); float: right; }
 @media screen { .foot { display: none; } }
</style>
{!! '<style>'.$css.'</style>' !!}
</head><body>
@if (! $pdf)
<div class="bar">Pratinjau cetak A4 <button onclick="window.print()">Cetak</button> <button onclick="window.close(); setTimeout(function () { if (history.length > 1) { history.back(); } else { location.href = '{{ route('pmr.edit', $report) }}'; } }, 150);">Tutup</button></div>
@endif
<div class="foot">{{ $meta['footer'] }} <span class="pg"></span></div>
<div class="sheet">{!! $html !!}</div>
</body></html>
