<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Work Instruction</title>
<style>
 @page { margin: 18mm 16mm; }
 body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
 .kat { font-size: 9px; color: #64748b; text-transform: uppercase; }
 h1 { font-size: 16px; color: #0f1f3d; margin: 2px 0 6px; }
 h2 { font-size: 12px; color: #1b3a6b; margin: 14px 0 5px; }
 h3 { font-size: 10px; background: #0e2040; color: #fff; padding: 4px 6px; margin: 12px 0 0; text-transform: uppercase; }
 table { width: 100%; border-collapse: collapse; }
 td { border-bottom: 1px solid #e2e8f0; padding: 4px; vertical-align: top; }
 tr { page-break-inside: avoid; }
 td.no { width: 34px; font-weight: bold; color: #1b3a6b; }
 table.info td { border: 1px solid #cbd5e1; }
 table.info td.k { width: 110px; background: #f1f5f9; color: #475569; }
 p { margin: 2px 0 6px; }
 .doc + .doc { page-break-before: always; }
 .bar { background: #0f1f3d; color: #fff; padding: 10px 16px; font-family: Arial, sans-serif; font-size: 13px; }
 .bar button { background: #fff; color: #0f1f3d; border: 0; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-weight: 600; margin-left: 8px; }
 @media print { .bar { display: none; } }
 @media screen { body { background: #e5e7eb; } .doc { max-width: 794px; margin: 16px auto; background: #fff; padding: 28px; box-shadow: 0 1px 6px rgba(0,0,0,.2); } }
 .meta { margin-top: 18px; font-size: 9px; color: #94a3b8; }
</style></head><body>
@if (! empty($print))
<div class="bar">Pratinjau cetak A4 <button onclick="window.print()">Cetak</button> <button onclick="window.close()">Tutup</button></div>
@endif
@php $docs = $docs ?? [['wi' => $wi, 'number' => $number, 'groups' => $groups]]; @endphp
@foreach ($docs as $d)
@include('work_instructions._pdf_content', $d)
@endforeach
</body></html>
