<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Rekap PM Harian</title>
<style>
 @page { size: A4 landscape; margin: 10mm; }
 body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.5px; color: #111; margin: 0; }
 h1 { font-size: 13px; margin: 2px 0; color: #14284b; }
 table { width: 100%; border-collapse: collapse; }
 .m th, .m td { border: 1px solid #555; padding: 2px 1px; text-align: center; }
 .m th { background: #14284b; color: #fff; }
 .m td.l { text-align: left; white-space: nowrap; padding-left: 3px; }
 .bad { color: #b91c1c; font-weight: bold; }
 .sum td { border: 1px solid #555; padding: 3px 6px; }
 .sign td { width: 33%; text-align: center; padding-top: 4px; }
 .bar { background: #0f1f3d; color: #fff; padding: 10px 16px; font-family: Arial, sans-serif; font-size: 13px; }
 .bar button { background: #fff; color: #0f1f3d; border: 0; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-weight: 600; margin-left: 8px; }
 @media print { .bar { display: none; } }
</style></head><body>
@if (! $pdf)<div class="bar">Pratinjau cetak A4 landscape <button onclick="window.print()">Cetak</button> <button onclick="window.close(); setTimeout(function () { if (history.length > 1) { history.back(); } else { location.href = '{{ route('pmr.recap') }}'; } }, 150);">Tutup</button></div>@endif
@if ($logo)<img src="{{ $logo }}" alt="" style="height:30px;width:auto;">@endif
<h1>REKAP PREVENTIVE MAINTENANCE HARIAN</h1>
<p style="margin:0 0 4px;">Lokasi: <b>{{ $loc->name }}</b> · Periode: <b>{{ $month->translatedFormat('F Y') }}</b> · ✓ normal · ✗ NOK/down · F bukti kurang · — tidak dicek</p>
<table class="m">
    <tr><th style="text-align:left">Item</th>@for ($d = 1; $d <= $days; $d++)<th>{{ $d }}</th>@endfor</tr>
    @foreach ($rows as $r)
        <tr><td class="l">{{ $r['l'] }}</td>@for ($d = 1; $d <= $days; $d++)@php $c = $r['cells'][$d]; @endphp<td class="{{ in_array($c, ['✗', 'F'], true) ? 'bad' : '' }}">{{ $c }}</td>@endfor</tr>
    @endforeach
</table>
<table class="sum" style="margin-top:6px;width:60%"><tr><td>Total hari cek: <b>{{ $count }}</b></td><td>Hari normal: <b>{{ $normal }}</b></td><td>Hari ada NOK/down: <b>{{ $nok }}</b></td></tr></table>
<table class="sign" style="margin-top:8px"><tr><td>Dibuat oleh (Engineer)<br><br><br><br>(................................)</td><td>Diperiksa (Team Leader)<br><br><br><br>(................................)</td><td>Disetujui (PM)<br><br><br><br>(................................)</td></tr></table>
</body></html>
