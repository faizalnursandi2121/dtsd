@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
<h2 class="mb-1 text-lg font-semibold text-navy-900">Lupa password</h2>
<p class="mb-5 text-sm text-slate-500">Masukkan email Anda. Permintaan reset akan dikirim ke Super Admin, yang kemudian memberi Anda password baru.</p>
<form method="POST" action="{{ route('password.forgot') }}" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
    @csrf
    <div>
        <label for="email" class="mb-1 block text-sm font-medium">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-navy-600 focus:outline-none focus:ring-2 focus:ring-navy-200">
    </div>
    <button :disabled="loading" class="w-full rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-900 disabled:opacity-60"><i data-lucide="file-up" class="ui-action-icon" aria-hidden="true"></i>Kirim permintaan</button>
    <a href="{{ route('login') }}" class="block text-center text-sm font-medium text-navy-600 hover:underline"><i data-lucide="arrow-left" class="ui-action-icon" aria-hidden="true"></i>Kembali ke halaman masuk</a>
</form>
@endsection
