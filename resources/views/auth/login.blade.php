@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<div class="card-header">
    <h2>Selamat datang</h2>
    <p>Masuk ke akun Anda untuk melanjutkan.</p>
</div>
<form method="POST" action="{{ route('login.attempt') }}" x-data="{ loading: false, show: false }" @submit="loading = true">
    @csrf
    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <div class="input-wrapper">
            <svg class="input-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" placeholder="nama@comtronics.co.id" required autofocus autocomplete="username">
        </div>
    </div>
    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <div class="input-wrapper">
            <svg class="input-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            <input id="password" name="password" :type="show ? 'text' : 'password'" class="form-control" placeholder="••••••••" required autocomplete="current-password">
            <button type="button" class="toggle-password" @click="show = !show" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'" :aria-pressed="show.toString()" title="Tampilkan/Sembunyikan Password">
                <svg x-show="!show" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                <svg x-show="show" x-cloak width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
            </button>
        </div>
    </div>
    <div class="form-options">
        <label class="remember-me"><input type="checkbox" name="remember" value="1"><span>Ingat saya</span></label>
        <a href="{{ route('password.request') }}" class="forgot-link">Lupa password?</a>
    </div>
    <button type="submit" class="btn-submit" :disabled="loading">
        <span x-show="loading" x-cloak class="spinner"></span>
        <span x-text="loading ? 'Memverifikasi...' : 'Masuk ke Sistem'"></span>
        <svg x-show="!loading" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
    </button>
</form>
@endsection
