<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<style>
 @page { margin: 28px 30px; }
 body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1e293b; }
 h1 { font-size: 15px; color: #0f1f3d; margin: 0 0 2px; }
 h2 { font-size: 11px; color: #1b3a6b; margin: 16px 0 4px; }
 p.meta { margin: 0 0 8px; color: #64748b; }
 table { width: 100%; border-collapse: collapse; }
 thead { display: table-header-group; }
 tr { page-break-inside: avoid; }
 th { background: #0f1f3d; color: #fff; text-align: left; padding: 3px 5px; }
 td { border-bottom: 1px solid #e2e8f0; padding: 2px 5px; vertical-align: top; }
 td.no, th.no { width: 22px; text-align: right; color: #64748b; }
 p.total { margin: 6px 0 0; font-weight: bold; color: #0f1f3d; }
 tr:nth-child(even) td { background: #f8fafc; }
</style></head><body>
<h1>{{ $title }}</h1>
<p class="meta">Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
@foreach ($sheets as $s)
    <h2>{{ $s['title'] }} ({{ count($s['rows']) }} baris)</h2>
    <table>
        <thead><tr><th class="no">No</th>@foreach ($s['headings'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($s['rows'] as $row)
            <tr><td class="no">{{ $loop->iteration }}</td>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($s['headings']) + 1 }}">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="total">Total: {{ count($s['rows']) }} baris</p>
@endforeach
</body></html>
