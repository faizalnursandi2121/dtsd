<!doctype html>
<html lang="id">
<head>
    @include('layouts.head')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ @filemtime(public_path('css/login.css')) }}">
    <title>@yield('title') · Data Teknis Service Delivery</title>
</head>
<body class="auth-body">

    {{-- Sisi kiri: branding & informasi sistem --}}
    <div class="left-panel">
        <div class="glow-orb-1"></div>
        <div class="glow-orb-2"></div>

        <div class="top-badge">
            <span class="status-dot"></span>
            <span>Data Teknis Service Delivery</span>
        </div>

        <div class="brand-hero">
            <div class="logo-wrapper">
                <img src="{{ asset('images/logo-comtronics.png') }}" alt="Logo Comtronics">
            </div>
            <h1>Satu tempat untuk data karyawan, asset, work instruction, dan checklist.</h1>
            <p>Pantau stok per wilayah dan pelanggan, catat barang masuk dan keluar, jadwalkan preventive maintenance, serta isi form checklist dengan rapi.</p>
            <div class="feature-pills">
                <span class="pill">Manajemen Asset</span>
                <span class="pill">Stok Wilayah</span>
                <span class="pill">Work Instruction</span>
                <span class="pill">Form Checklist</span>
                <span class="pill">Preventive Maintenance</span>
            </div>
        </div>

        <div class="left-footer">
            <span>&copy; {{ date('Y') }} Comtronics</span>
        </div>
    </div>

    {{-- Sisi kanan: form --}}
    <div class="right-panel">
        <div class="login-card">
            @if (session('success'))
                <div class="auth-alert ok">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="auth-alert err" role="alert">
                    @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
                </div>
            @endif
            @yield('content')
        </div>
    </div>
</body>
</html>
