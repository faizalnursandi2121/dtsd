<div class="page">
    <h1>CHECKLIST WORK INSTRUCTION</h1>
    <div class="sub">{{ $title }}@if ($doc && $doc->doc_number)<br><span style="font-size:10px">No. Dokumen: {{ $doc->doc_number }} | Revisi: {{ $doc->revision ?: '-' }}@if ($doc->issued_on) | Tanggal Terbit: {{ $doc->issued_on->format('d/m/Y') }}@endif</span>@endif</div>
    <p style="font-size:9.5px;font-style:italic;margin:0 0 8px">Isi kolom "Hasil" dengan OK apabila kondisi sesuai parameter, atau NOK apabila tidak sesuai. Isi kolom "Keterangan" dengan catatan, hasil ukur, atau tindak lanjut yang diperlukan.</p>
    @foreach ($groups as $g)
        @if ($g['name'])<div class="sec">{{ $g['number'] }}. {{ $g['name'] }}</div>@endif
        <table class="grid">
            <thead><tr><th style="width:34px">No</th><th style="width:24%">Item Pemeriksaan</th><th>Parameter / Standar Pengecekan</th><th style="width:48px">Hasil<br>(OK/NOK)</th><th style="width:20%">Keterangan</th></tr></thead>
            <tbody>
            @foreach ($g['rows'] as $r)
                @php $i = $r['row']; @endphp
                <tr>
                    <td class="no">{{ $r['no'] }}</td>
                    <td><b>{{ $i->title ?: '' }}</b></td>
                    <td>{{ $i->parameter ?: $i->step_text }}</td>
                    <td class="ck">{{ $i->result === 'OK' ? 'OK' : ($i->result === 'NOK' ? 'NOK' : '') }}</td>
                    <td>{{ $i->note }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endforeach

    @if ($showSign ?? true)
    <div class="pengesahan">
        <div class="sec" style="margin-top:14px">{{ ($multi ?? false) ? '' : ((collect($groups)->max('number') ?: 0) + 1).'. ' }}LEMBAR HASIL &amp; PENGESAHAN</div>
        <table class="head">
            <tr><td class="l" style="width:130px">Nama Site / PoP</td><td style="width:8px">:</td><td class="line">{{ $location }}@if ($region) ({{ $region }})@endif</td></tr>
            <tr><td class="l">Tanggal Pelaksanaan PM</td><td>:</td><td class="line">{{ $date }}</td></tr>
            <tr><td class="l">Nama Site Engineer</td><td>:</td><td class="line">{{ $officer }}</td></tr>
            <tr><td class="l">Kesimpulan Umum</td><td>:</td><td class="line" style="height:34px">{{ $conclusion }}</td></tr>
        </table>
        <table class="sign">
            <tr>
                <td><div>Dibuat oleh,</div><div class="box"></div><div class="nm">( Site Engineer )@if ($officer)<br>{{ $officer }}@endif</div></td>
                <td><div>Diperiksa/Disetujui oleh,</div><div class="box"></div><div class="nm">( Coordinator / SPV )</div></td>
            </tr>
        </table>
    </div>
    @endif
</div>
