<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1b365d">
{{-- Semua aset lokal (folder public). Website berjalan tanpa internet. --}}
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
<script src="{{ asset('js/icons.js') }}?v={{ @filemtime(public_path('js/icons.js')) }}"></script>
<script defer src="{{ asset('js/alpine.min.js') }}"></script>
<script>
window.addEventListener('load', function () {
    setTimeout(function () {
        if (window.Alpine) return;
        var d = document.createElement('div');
        d.setAttribute('role', 'alert');
        d.style.cssText = 'position:fixed;left:16px;right:16px;bottom:16px;z-index:99;max-width:520px;margin:auto;padding:14px 16px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font:14px/1.5 Inter,system-ui,sans-serif';
        d.innerHTML = '<b>File public/js/alpine.min.js belum ada.</b><br>Tombol dan jendela belum berfungsi. Jalankan <b>unduh-aset-offline.bat</b> satu kali (butuh internet), lalu muat ulang halaman.';
        document.body.appendChild(d);
    }, 400);
});
</script>
