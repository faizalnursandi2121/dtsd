<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<title>{{ $blank ? 'Form Checklist' : 'Checklist' }} - {{ $title }}</title>
<style>
 @page { size: A4 portrait; margin: 15mm; }
 * { box-sizing: border-box; }
 body { font-family: DejaVu Sans, Inter, Arial, sans-serif; font-size: 9.5px; color: #111; margin: 0; }
 h1 { font-size: 16px; margin: 0 0 2px; text-align: center; }
 .sub { text-align: center; font-size: 12px; margin-bottom: 12px; color: #333; }
 table { width: 100%; border-collapse: collapse; }
 .head td { padding: 3px 4px; border: 0; }
 .head td.l { width: 90px; }
 .line { border-bottom: 1px solid #555 !important; height: 16px; }
 .grid th, .grid td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
 .grid th { background: #e5e7eb; text-align: center; }
 .c { text-align: center; }
 .sec { background: #0e2040; color: #fff; font-weight: bold; padding: 4px 6px; margin-top: 10px; font-size: 10.5px; }
 .page + .page { page-break-before: always; }
 .pengesahan { page-break-inside: avoid; }
 .grid tr { page-break-inside: avoid; }
 .grid thead { display: table-header-group; }
 .grid td.no { width: 34px; text-align: center; }
 .grid td.ck { width: 44px; text-align: center; font-weight: bold; }
 .grid td.nt { width: 28%; }
 .sign { margin-top: 28px; }
 .sign td { width: 50%; text-align: center; padding: 0 20px; }
 .sign .box { height: 70px; }
 .sign .nm { border-top: 1px solid #333; padding-top: 3px; }
 .bar { background: #0f1f3d; color: #fff; padding: 10px 16px; font-family: Arial, sans-serif; font-size: 13px; }
 .bar button { background: #fff; color: #0f1f3d; border: 0; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-weight: 600; margin-left: 8px; }
 @media print { .bar { display: none; } }
 @media screen { .page { max-width: 794px; margin: 16px auto; background: #fff; padding: 28px; box-shadow: 0 1px 6px rgba(0,0,0,.2); } body { background: #e5e7eb; } }
</style></head>
<body>
@unless ($pdf)
<div class="bar">Pratinjau cetak A4 <button onclick="window.print()">Cetak</button> <button onclick="history.back()">Kembali</button></div>
@endunless
@php $list = $sheets ?? [compact('title', 'officer', 'date', 'region', 'location', 'doc', 'conclusion', 'groups')]; @endphp
@foreach ($list as $s)
@include('checklists._sheet_body', $s + ['blank' => $blank, 'showSign' => $loop->last, 'multi' => count($list) > 1])
@endforeach
</body></html>
