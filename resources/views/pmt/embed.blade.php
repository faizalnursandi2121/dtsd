<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pratinjau</title>
<style>
body{margin:0;background:#e5e7eb;font-family:DejaVu Sans,Arial,sans-serif;font-size:11px}
.sheet{background:#fff;margin:10px;padding:14px;box-shadow:0 1px 6px rgba(0,0,0,.2)}
.sech[data-si],.sech[data-cs],[data-p]{outline:1px dashed transparent;cursor:text}
.sech[data-si]:hover,.sech[data-cs]:hover,[data-p]:hover{outline-color:#3b82f6;background:#eff6ff !important;color:#0f172a !important}
[contenteditable]:focus{outline:2px solid #2563eb !important;background:#fff !important;color:#0f172a !important}
#xtb{position:absolute;display:none;z-index:50;gap:4px}
#xtb button{border:0;border-radius:4px;color:#fff;font:600 11px Arial,sans-serif;padding:3px 7px;cursor:pointer}
.xdel{background:#dc2626}.xadd{background:#059669}
.xadd.block{display:block;margin:4px 0;position:static}
.hintbar{position:sticky;top:0;z-index:40;background:#fef9c3;color:#713f12;font:12px Arial,sans-serif;padding:6px 10px;border-bottom:1px solid #fde68a}
</style>
{!! '<style>'.$css.'</style>' !!}
</head><body data-form="{{ $form }}">
<div class="hintbar">Klik teks judul bagian atau item untuk mengubahnya langsung. Arahkan kursor lalu klik <b>Hapus</b> untuk menghapus. Perubahan masuk ke editor di kiri, lalu klik <b>Simpan template</b>.</div>
<div class="sheet">{!! $html !!}</div>
<div id="xtb"><button type="button" class="xdel">Hapus</button></div>
<script>
(function () {
  var FORM = document.body.getAttribute('data-form'), tb = document.getElementById('xtb'), cur = null, timer = null;
  function send(m) { m.form = FORM; parent.postMessage(m, location.origin); }
  function ident(el) { return el.hasAttribute('data-p') ? { p: el.getAttribute('data-p') } : (el.hasAttribute('data-cs') ? { cs: +el.getAttribute('data-cs') } : { si: +el.getAttribute('data-si') }); }
  var els = document.querySelectorAll('.sech[data-si],.sech[data-cs],[data-p]');
  els.forEach(function (el) {
    el.contentEditable = 'true'; el.spellcheck = false;
    el.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); el.blur(); } });
    el.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { var m = ident(el); m.t = 'rename'; m.v = el.textContent.replace(/\s+/g, ' ').trim(); send(m); }, 250); });
    el.addEventListener('mouseenter', function () { show(el); });
    el.addEventListener('focus', function () { show(el); });
  });
  function show(el) {
    cur = el;
    var r = el.getBoundingClientRect(), locked = el.hasAttribute('data-lock');
    tb.style.display = locked ? 'none' : 'flex';
    tb.style.top = Math.max(window.scrollY + 2, window.scrollY + r.top - 22) + 'px';
    tb.style.left = Math.max(4, window.scrollX + Math.min(r.right, document.documentElement.clientWidth) - 60) + 'px';
  }
  document.addEventListener('mouseleave', function () { setTimeout(function () { if (!tb.matches(':hover')) tb.style.display = 'none'; }, 400); });
  tb.querySelector('.xdel').addEventListener('click', function () {
    if (!cur) return;
    var m = ident(cur); m.t = 'delete'; m.label = cur.textContent.trim(); tb.style.display = 'none'; send(m);
  });
  // tombol tambah item di akhir tiap bagian + tambah bagian baru
  document.querySelectorAll('.sec').forEach(function (sec) {
    var h = sec.querySelector('.sech[data-si],.sech[data-cs]');
    if (!h) return;
    var b = document.createElement('button'); b.type = 'button'; b.className = 'xadd block'; b.textContent = '+ Tambah item';
    b.style.cssText = 'border:0;border-radius:4px;background:#059669;color:#fff;font:600 11px Arial,sans-serif;padding:4px 9px;cursor:pointer';
    b.addEventListener('click', function () { var m = ident(h); m.t = 'additem'; send(m); });
    sec.appendChild(b);
  });
  var ab = document.createElement('button'); ab.type = 'button'; ab.textContent = '+ Tambah bagian baru';
  ab.style.cssText = 'display:block;margin:10px 0;border:1px dashed #1d4ed8;background:#eff6ff;color:#1e3a8a;font:600 12px Arial,sans-serif;padding:7px 12px;border-radius:6px;cursor:pointer';
  ab.addEventListener('click', function () { send({ t: 'addsection' }); });
  document.querySelector('.sheet').appendChild(ab);
  try { window.scrollTo(0, parent.__pvScroll || 0); } catch (e) {}
})();
</script>
</body></html>
