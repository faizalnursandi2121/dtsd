@extends('layouts.app')
@php
    $edit = (bool) $tpl;
    $label = $type === 'harian' ? 'PM Harian' : 'PM Bulanan';
    $in = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200';
    $cfg = $tpl?->config ?? [];
    $names = ['harian' => 'Form PM Harian', 'dok_harian' => 'Dokumentasi Harian', 'bulanan' => 'Form PM Bulanan', 'dok_bulanan' => 'Dokumentasi Bulanan'];
    $mainForm = array_key_first($sections);
    $selected = old('location_ids', $selected);
@endphp
@section('title', ($edit ? 'Ubah' : 'Buat').' Template '.$label)
@section('heading', ($edit ? 'Ubah' : 'Buat').' Template '.$label)
@section('content')
@php $split = $split ?? false; $startDoc = $startDoc ?? 'form'; @endphp
<style>
 #pmt-wrap.open { padding-right: calc(50% + .5rem); }
 #pmt-wrap.open #tplform { display: block !important; }
 #pmt-wrap.open #tplform > div { margin-bottom: 1rem; }
 #pvpane { position: fixed; right: 0; top: 3rem; bottom: 0; width: 50%; background: #fff; border-left: 1px solid #cbd5e1; box-shadow: -4px 0 12px rgba(0,0,0,.08); z-index: 30; display: none; flex-direction: column; }
 #pmt-wrap.open + #pvpane { display: flex; }
 #pvpane iframe { flex: 1; width: 100%; border: 0; background: #f1f5f9; }
</style>
<div id="pmt-wrap" class="{{ $split ? 'open' : '' }}">
<div class="mb-3 flex flex-wrap items-center gap-2"><a href="{{ route('pmt.index') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke daftar template</a>
    <button type="button" id="pvtoggle" class="inline-flex items-center gap-1 rounded-lg bg-navy-800 px-3 py-2 text-sm font-semibold text-white hover:bg-navy-900"><i data-lucide="eye" class="h-4 w-4"></i> <span>Pratinjau berdampingan</span></button></div>
@if ($errors->any())<div class="mb-3 rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700">@foreach ($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
<form method="POST" id="tplform" autocomplete="off" action="{{ $edit ? route('pmt.update', $tpl) : route('pmt.store') }}" class="grid gap-4 lg:grid-cols-3">
    @csrf
    @if ($edit) @method('PUT') @endif
    <input type="hidden" name="type" value="{{ $type }}">
    <input type="hidden" name="doc" id="pvdoc" value="{{ $startDoc }}" disabled>

    <div class="space-y-4 lg:col-span-1">
        <div class="bento-card space-y-3 p-4">
            <p class="text-sm font-semibold text-navy-900">Informasi template ({{ $label }})</p>
            <div><label class="mb-1 block text-sm font-medium">Nama template</label><input name="name" required maxlength="150" value="{{ old('name', $tpl?->name) }}" class="{{ $in }}" placeholder="mis. PM Harian Sekolah Rakyat - tanpa FO"></div>
            <div><label class="mb-1 block text-sm font-medium">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label><textarea name="description" rows="3" maxlength="1000" class="{{ $in }}">{{ old('description', $tpl?->description) }}</textarea></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $tpl ? $tpl->is_active : false))> Tampilkan untuk Admin</label>
            <p class="text-xs text-slate-500">Template yang tidak ditampilkan tidak dapat dipilih Admin saat membuat laporan baru.</p>
        </div>
        <div class="bento-card p-4">
            <p class="text-sm font-semibold text-navy-900">Berlaku untuk pelanggan</p>
            <p class="mb-2 text-xs text-slate-500">Kosongkan semua centang = berlaku untuk <b>semua pelanggan</b>.</p>
            <input type="search" id="locq" placeholder="Cari pelanggan..." class="{{ $in }} mb-2">
            <div class="max-h-72 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2 text-sm" id="loclist">
                @foreach ($locations as $l)
                    <label class="flex items-center gap-2" data-t="{{ strtolower($l->name.' '.$l->region->name) }}"><input type="checkbox" name="location_ids[]" value="{{ $l->id }}" class="rounded border-slate-300" @checked(in_array($l->id, array_map('intval', (array) $selected), true))> <span>{{ $l->name }} <span class="text-xs text-slate-400">· {{ $l->region->name }}</span></span></label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="space-y-4 lg:col-span-2">
        @unless ($edit)<div class="rounded-md border border-sky-200 bg-sky-50 px-4 py-2 text-xs text-sky-900">Template baru dimulai <b>kosong</b>: hanya bagian wajib (identitas dan pengesahan) yang aktif. Centang bagian bawaan yang dibutuhkan, atau buat bagian sendiri dengan <b>+ Tambah bagian baru</b>. Aktifkan "Tampilkan untuk Admin" bila sudah siap.</div>@endunless
        @foreach ($sections as $form => $list)
            @php $hidden = array_map('intval', (array) ($cfg['hide'][$form] ?? [])); @endphp
            <div class="bento-card p-4">
                <div class="mb-2 flex items-center justify-between"><p class="text-sm font-semibold text-navy-900">{{ $names[$form] }} — bagian yang ditampilkan</p>
                    <span class="text-xs"><a href="#" data-all="{{ $form }}" class="text-navy-700 hover:underline">Pilih semua</a> · <a href="#" data-none="{{ $form }}" class="text-navy-700 hover:underline">Kosongkan</a></span></div>
                <div class="space-y-2" data-form="{{ $form }}">
                    <details @if ($edit) open @endif class="rounded-lg border border-slate-200 bg-slate-50/60 p-2">
                        <summary class="cursor-pointer text-sm font-medium text-navy-800">Bagian bawaan form ({{ count($list) }} bagian){{ $edit ? '' : ' — buka bila ingin memakai bagian bawaan' }}</summary>
                        <div class="mt-2 space-y-2">
                    @foreach ($list as $i => $s)
                        @php
                            $its = $editable[$form][$i]['items'] ?? [];
                            $ttl = $cfg['title'][$form][$i] ?? $s['title'];
                            // Template baru dimulai kosong: bagian tidak wajib tidak tercentang.
                            $on = $s['locked'] || (old('show') ? in_array($i, array_map('intval', (array) old("show.$form", [])), true) : ($edit && ! in_array($i, $hidden, true)));
                        @endphp
                        <div class="sec-card rounded-lg border border-slate-200 p-2 {{ $on ? '' : 'opacity-50' }}">
                            <div class="flex items-start gap-2">
                                <input type="checkbox" name="show[{{ $form }}][]" value="{{ $i }}" class="mt-2 rounded border-slate-300" @if ($s['locked']) checked disabled @else @checked($on) @endif>
                                <div class="min-w-0 flex-1">
                                    <input type="text" name="st[{{ $form }}][{{ $i }}]" value="{{ $ttl }}" maxlength="250" class="w-full rounded border border-slate-300 px-2 py-1.5 text-sm font-medium" title="Judul bagian (dapat diubah)">
                                    @if ($s['locked'])<span class="mt-0.5 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">wajib tampil</span>@endif
                                    @php $adTxt = collect($cfg['add'][$form][$editable[$form][$i]['addable']['p'] ?? ''] ?? [])->map(fn ($a) => $a['l'].(($a['d'] ?? '') !== '' ? ' | '.$a['d'] : ''))->implode("\n"); @endphp
                                    @if ($its)
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-xs font-medium text-navy-700">Edit isi bagian ({{ count($its) }} item)</summary>
                                            <div class="mt-2 space-y-1 border-l-2 border-slate-200 pl-3">
                                                @php $lastG = null; @endphp
                                                @foreach ($its as $path => $it)
                                                    @php $ov = $cfg['items'][$form][$path] ?? []; @endphp
                                                    @if ($it['g'] !== '' && $it['g'] !== $lastG)<p class="pt-2 text-[11px] font-bold uppercase text-slate-500">{{ $it['g'] }}</p>@php $lastG = $it['g']; @endphp @endif
                                                    <div class="flex items-start gap-2">
                                                        <input type="checkbox" name="it[{{ $form }}][{{ $path }}][s]" value="1" class="mt-2 rounded border-slate-300" title="Tampilkan item" @checked(empty($ov['x']))>
                                                        <button type="button" class="it-del mt-1 text-xs text-red-600 hover:underline" title="Hapus item">Hapus</button>
                                                        <div class="grid flex-1 gap-1 {{ $it['d'] !== null ? 'sm:grid-cols-2' : '' }}">
                                                            <input type="text" name="it[{{ $form }}][{{ $path }}][l]" value="{{ $ov['l'] ?? $it['l'] }}" maxlength="250" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                            @if ($it['d'] !== null)<input type="text" name="it[{{ $form }}][{{ $path }}][d]" value="{{ $ov['d'] ?? $it['d'] }}" maxlength="500" placeholder="Kriteria / petunjuk" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">@endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                    @if (! empty($editable[$form][$i]['addable']))
                                        <details class="mt-1" @if ($adTxt !== '') open @endif>
                                            <summary class="cursor-pointer text-xs font-medium text-navy-700">+ Tambah item pada bagian ini</summary>
                                            <textarea name="ad[{{ $form }}][{{ $i }}]" rows="3" class="mt-1 w-full rounded border border-slate-300 px-2 py-1 text-xs" placeholder="Satu item per baris{{ in_array($editable[$form][$i]['addable']['kind'], ['ck', 'ph'], true) ? '. Boleh: nama item | kriteria / petunjuk' : '' }}">{{ $adTxt }}</textarea>
                                        </details>
                                    @endif
                                </div>
                                @unless ($s['locked'])<button type="button" class="btn-del mt-1 rounded border border-red-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50" data-label="Hapus bagian">{{ $on ? 'Hapus bagian' : 'Pulihkan' }}</button>@endunless
                            </div>
                        </div>
                    @endforeach
                        </div>
                    </details>
                    <div class="customs" data-form="{{ $form }}-custom">
                        @foreach ($customs[$form] as $ci => $c)
                            <div class="cs-card rounded-lg border border-emerald-200 bg-emerald-50/40 p-2">
                                <div class="mb-1 flex items-center gap-2"><span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">Bagian baru</span>
                                    <button type="button" class="cs-del ml-auto rounded border border-red-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50">Hapus bagian</button></div>
                                <input type="text" name="cs[{{ $form }}][c{{ $ci }}][t]" value="{{ $c['title'] }}" maxlength="250" placeholder="Judul bagian" class="mb-1 w-full rounded border border-slate-300 px-2 py-1.5 text-sm font-medium">
                                <textarea name="cs[{{ $form }}][c{{ $ci }}][i]" rows="4" class="w-full rounded border border-slate-300 px-2 py-1 text-xs" placeholder="{{ in_array($form, ['harian', 'bulanan'], true) ? 'Item pemeriksaan, satu per baris' : 'Judul foto, satu per baris' }}">{{ implode("\n", $c['items']) }}</textarea>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="cs-add rounded-lg border border-dashed border-navy-400 px-3 py-2 text-sm font-medium text-navy-800 hover:bg-navy-50" data-form="{{ $form }}" data-photo="{{ in_array($form, ['harian', 'bulanan'], true) ? 0 : 1 }}">+ Tambah bagian baru</button>
                </div>
            </div>
        @endforeach

        <div class="flex flex-wrap justify-end gap-2">
            <button type="button" data-open-pane="form" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Pratinjau &amp; Edit Form</button>
            <button type="button" data-open-pane="dok" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Pratinjau &amp; Edit Dokumentasi</button>
            <a href="{{ route('pmt.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900">Simpan template</button>
        </div>
    </div>
</form>
</div>
<div id="pvpane">
    <div class="flex items-center gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2">
        <button type="button" class="pvtab rounded-md px-3 py-1.5 text-sm font-medium" data-doc="form">{{ $type === 'harian' ? 'Form PM Harian' : 'Form PM Bulanan' }}</button>
        <button type="button" class="pvtab rounded-md px-3 py-1.5 text-sm font-medium" data-doc="dok">{{ $type === 'harian' ? 'Dokumentasi Harian' : 'Dokumentasi Bulanan' }}</button>
        <span id="pvstat" class="ml-auto text-xs text-slate-500">Pratinjau otomatis diperbarui saat Anda mengubah isian</span>
        <button type="button" id="pvrefresh" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs hover:bg-slate-100">Perbarui</button>
        <button type="button" id="pvclose" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs hover:bg-slate-100" title="Tutup">Tutup</button>
    </div>
    <iframe name="pv" title="Pratinjau template"></iframe>
</div>
<script>
(function () {
  var wrap = document.getElementById('pmt-wrap'), form = document.getElementById('tplform'), docIn = document.getElementById('pvdoc'), timer = null, cur = '{{ $startDoc }}', DRAFT = '{{ route('pmt.preview.draft', ['embed' => 1]) }}';
  function tabs() { document.querySelectorAll('.pvtab').forEach(function (t) { var on = t.getAttribute('data-doc') === cur; t.className = 'pvtab rounded-md px-3 py-1.5 text-sm font-medium ' + (on ? 'bg-navy-800 text-white' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'); }); }
  function refresh() {
    if (!wrap.classList.contains('open')) return;
    var oa = form.action, ot = form.target, fr = document.querySelector('#pvpane iframe');
    try { window.__pvScroll = fr.contentWindow.scrollY || 0; } catch (e) {}
    docIn.disabled = false; docIn.value = cur; form.action = DRAFT; form.target = 'pv'; form.submit();
    form.action = oa; form.target = ot; docIn.disabled = true;
    document.getElementById('pvstat').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID');
  }
  function later() { clearTimeout(timer); timer = setTimeout(refresh, 900); }
  document.querySelectorAll('[data-open-pane]').forEach(function (b) { b.addEventListener('click', function () { cur = b.getAttribute('data-open-pane'); if (!wrap.classList.contains('open')) { setOpen(true); } else { tabs(); refresh(); } }); });
  function setOpen(on) { wrap.classList.toggle('open', on); if (on) { tabs(); refresh(); } }
  document.getElementById('pvtoggle').addEventListener('click', function () { setOpen(!wrap.classList.contains('open')); });
  document.getElementById('pvclose').addEventListener('click', function () { setOpen(false); });
  document.getElementById('pvrefresh').addEventListener('click', refresh);
  document.querySelectorAll('.pvtab').forEach(function (t) { t.addEventListener('click', function () { cur = t.getAttribute('data-doc'); tabs(); refresh(); }); });
  form.addEventListener('input', later); form.addEventListener('change', later);
  document.addEventListener('click', function (e) { if (e.target.closest('.btn-del,.it-del,.cs-del,.cs-add,[data-all],[data-none]')) setTimeout(later, 50); });

  // ===== edit langsung dari pratinjau (pesan dari iframe) =====
  function q(sel) { return form.querySelector(sel); }
  function nm(n) { return '[name="' + n.replace(/"/g, '\\"') + '"]'; }
  function validCards(f) {
    return Array.prototype.filter.call(document.querySelectorAll('[data-form="' + f + '-custom"] .cs-card'), function (c) {
      var t = c.querySelector('input[type=text]').value.trim(), i = c.querySelector('textarea').value.split(/\r?\n/).some(function (x) { return x.trim() !== ''; });
      return t !== '' && i;
    });
  }
  function lines(ta) { return ta.value.split(/\r?\n/); }
  function nonEmptyIdx(ta, n) { var c = -1, L = lines(ta); for (var i = 0; i < L.length; i++) { if (L[i].trim() !== '') { c++; if (c === n) return i; } } return -1; }
  function setLine(ta, n, fn) { var L = lines(ta), i = nonEmptyIdx(ta, n); if (i < 0) return; var r = fn(L[i]); if (r === null) L.splice(i, 1); else L[i] = r; ta.value = L.join('\n'); }
  function ask(label) { var v = prompt(label); return v ? v.trim() : ''; }
  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin) return;
    var m = e.data; if (!m || !m.t || !m.form) return;
    var F = m.form, redo = false, mm;
    if (m.t === 'rename') {
      if (m.si !== undefined) { var inp = q(nm('st[' + F + '][' + m.si + ']')); if (inp) inp.value = m.v; }
      else if (m.cs !== undefined) { var cd = validCards(F)[m.cs]; if (cd) cd.querySelector('input[type=text]').value = m.v; }
      else if ((mm = /^cs_(\d+)_(\d+)$/.exec(m.p))) { var c2 = validCards(F)[+mm[1]]; if (c2) { var ta = c2.querySelector('textarea'), L = lines(ta), real = -1, k = -1; for (var i = 0; i < L.length; i++) { if (L[i].trim() !== '') { k++; if (k === +mm[2]) { real = i; break; } } } if (real > -1) { L[real] = m.v; ta.value = L.join('\n'); } } }
      else if ((mm = /^s(\d+)_b\d+_add_(\d+)$/.exec(m.p))) { var ta2 = q(nm('ad[' + F + '][' + mm[1] + ']')); if (ta2) setLine(ta2, +mm[2], function (ln) { var d = ln.indexOf('|'); return m.v + (d > -1 ? ' |' + ln.slice(d + 1) : ''); }); }
      else if (m.p) { var li = q(nm('it[' + F + '][' + m.p + '][l]')); if (li) li.value = m.v; }
      return; // ketik tidak perlu muat ulang pratinjau
    }
    if (m.t === 'delete') {
      if (!confirm('Hapus "' + (m.label || '').slice(0, 80) + '"?')) return;
      if (m.si !== undefined) { var cb = q('input[name="show[' + F + '][]"][value="' + m.si + '"]'); if (cb && cb.checked) { var btn = cb.closest('.sec-card').querySelector('.btn-del'); if (btn) btn.click(); } }
      else if (m.cs !== undefined) { var cd2 = validCards(F)[m.cs]; if (cd2) cd2.remove(); }
      else if ((mm = /^cs_(\d+)_(\d+)$/.exec(m.p))) { var c3 = validCards(F)[+mm[1]]; if (c3) setLine(c3.querySelector('textarea'), +mm[2], function () { return null; }); }
      else if ((mm = /^s(\d+)_b\d+_add_(\d+)$/.exec(m.p))) { var ta3 = q(nm('ad[' + F + '][' + mm[1] + ']')); if (ta3) setLine(ta3, +mm[2], function () { return null; }); }
      else if (m.p) { var ck = q(nm('it[' + F + '][' + m.p + '][s]')); if (ck && ck.checked) { var db = ck.parentNode.querySelector('.it-del'); if (db) db.click(); else ck.checked = false; } }
      redo = true;
    } else if (m.t === 'additem') {
      var lab = ask('Nama item baru (untuk checklist/foto boleh: nama | kriteria):'); if (!lab) return;
      if (m.cs !== undefined) { var c4 = validCards(F)[m.cs]; if (c4) { var t4 = c4.querySelector('textarea'); t4.value = (t4.value.replace(/\s+$/, '') + '\n' + lab).replace(/^\n/, ''); } }
      else { var t5 = q(nm('ad[' + F + '][' + m.si + ']')); if (!t5) { alert('Bagian ini tidak mendukung penambahan item. Gunakan "+ Tambah bagian baru".'); return; } t5.value = (t5.value.replace(/\s+$/, '') + '\n' + lab).replace(/^\n/, ''); var dd = t5.closest('details'); if (dd) dd.open = true; }
      redo = true;
    } else if (m.t === 'addsection') {
      var ttl = ask('Judul bagian baru:'); if (!ttl) return;
      var items = ask('Item pertama (nama item / judul foto):'); if (!items) return;
      var add = document.querySelector('.cs-add[data-form="' + F + '"]'); add.click();
      var cards = document.querySelectorAll('[data-form="' + F + '-custom"] .cs-card'), last = cards[cards.length - 1];
      last.querySelector('input[type=text]').value = ttl; last.querySelector('textarea').value = items; redo = true;
    }
    if (redo) setTimeout(refresh, 60);
  });
  if (wrap.classList.contains('open')) { tabs(); setTimeout(refresh, 100); }
})();
(function () {
  document.querySelectorAll('[data-all],[data-none]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault(); var f = a.getAttribute('data-all') || a.getAttribute('data-none'), on = a.hasAttribute('data-all');
      document.querySelectorAll('[data-form="' + f + '"] input[name^="show["]:not(:disabled)').forEach(function (c) { c.checked = on; });
    });
  });
  var q = document.getElementById('locq');
  q.addEventListener('input', function () { var v = q.value.toLowerCase(); document.querySelectorAll('#loclist label').forEach(function (l) { l.style.display = l.getAttribute('data-t').indexOf(v) > -1 ? '' : 'none'; }); });

  // Hapus / pulihkan bagian bawaan (= tidak ditampilkan)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.btn-del');
    if (b) {
      var card = b.closest('.sec-card'), cb = card.querySelector('input[name^="show["]'), off = card.classList.toggle('opacity-50');
      cb.checked = !off; b.textContent = off ? 'Pulihkan' : 'Hapus bagian'; return;
    }
    var d = e.target.closest('.it-del');
    if (d) {
      var row = d.parentNode, c = row.querySelector('input[type=checkbox]'), off2 = row.classList.toggle('opacity-40');
      c.checked = !off2; d.textContent = off2 ? 'Pulihkan' : 'Hapus'; row.querySelectorAll('input[type=text]').forEach(function (t) { t.classList.toggle('line-through', off2); }); return;
    }
    var x = e.target.closest('.cs-del');
    if (x) { if (confirm('Hapus bagian baru ini?')) x.closest('.cs-card').remove(); return; }
    var a = e.target.closest('.cs-add');
    if (a) {
      var form = a.getAttribute('data-form'), photo = a.getAttribute('data-photo') === '1', box = document.querySelector('[data-form="' + form + '-custom"]');
      var k = 'n' + Date.now().toString(36) + Math.floor(Math.random() * 99), div = document.createElement('div');
      div.className = 'cs-card rounded-lg border border-emerald-200 bg-emerald-50/40 p-2';
      div.innerHTML = '<div class="mb-1 flex items-center gap-2"><span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">Bagian baru</span><button type="button" class="cs-del ml-auto rounded border border-red-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50">Hapus bagian</button></div>'
        + '<input type="text" name="cs[' + form + '][' + k + '][t]" maxlength="250" placeholder="Judul bagian" class="mb-1 w-full rounded border border-slate-300 px-2 py-1.5 text-sm font-medium">'
        + '<textarea name="cs[' + form + '][' + k + '][i]" rows="4" class="w-full rounded border border-slate-300 px-2 py-1 text-xs" placeholder="' + (photo ? 'Judul foto, satu per baris' : 'Item pemeriksaan, satu per baris') + '"></textarea>';
      box.appendChild(div); div.querySelector('input').focus();
    }
  });
})();
</script>
@endsection
