@extends('layouts.app')
@section('title', 'Profil')
@section('heading', 'Profil')
@section('content')
@php $in = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200'; @endphp
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 bento-card p-5 " x-data="{ loading: false }" @submit="loading = true">
        @csrf @method('PUT')
        <h2 class="font-semibold text-navy-900">Data profil</h2>
        <div><label class="mb-1 block text-sm font-medium" for="name">Nama</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="{{ $in }}"></div>
        <div><label class="mb-1 block text-sm font-medium" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="{{ $in }}"></div>
        <dl class="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3 text-sm">
            <div><dt class="text-slate-500">Peran</dt><dd class="font-medium">{{ $user->roleLabel() }}</dd></div>
            <div><dt class="text-slate-500">Wilayah</dt><dd class="font-medium">{{ $user->region?->name ?? 'Semua wilayah' }}</dd></div>
        </dl>
        <button :disabled="loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="save" class="ui-action-icon" aria-hidden="true"></i>Simpan profil</button>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 bento-card p-5 " x-data="{ loading: false }" @submit="loading = true">
        @csrf @method('PUT')
        <h2 class="font-semibold text-navy-900">Ganti password</h2>
        <div><label class="mb-1 block text-sm font-medium" for="current_password">Password saat ini</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $in }}"></div>
        <div><label class="mb-1 block text-sm font-medium" for="password">Password baru</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $in }}">
            <p class="mt-1 text-xs text-slate-500">Minimal 12 karakter, mengandung huruf dan angka.</p></div>
        <div><label class="mb-1 block text-sm font-medium" for="password_confirmation">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $in }}"></div>
        <button :disabled="loading" class="rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="key-round" class="ui-action-icon" aria-hidden="true"></i>Ganti password</button>
    </form>
</div>
@endsection
