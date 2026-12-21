@extends('layouts.guest')
@section('title', 'Setup awal')
@section('content')
<div class="card-header">
    <h2>Siapkan Super Admin</h2>
    <p>Buat akun pertama untuk mengelola aplikasi.</p>
</div>
<form method="POST" action="{{ route('setup.store') }}">
    @csrf
    <div class="form-group">
        <label for="name" class="form-label">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" class="form-control" required maxlength="150" autofocus autocomplete="name">
    </div>
    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" required maxlength="190" autocomplete="username">
    </div>
    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input id="password" name="password" type="password" class="form-control" required minlength="12" autocomplete="new-password">
    </div>
    <div class="form-group">
        <label for="password_confirmation" class="form-label">Konfirmasi password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required minlength="12" autocomplete="new-password">
    </div>
    <div class="form-group">
        <label for="setup_code" class="form-label">Kode setup</label>
        <input id="setup_code" name="setup_code" type="text" class="form-control" required minlength="64" maxlength="64" autocomplete="off" spellcheck="false">
        <small>Minta kode setup kepada pengelola server.</small>
    </div>
    <button type="submit" class="btn-submit">Buat akun Super Admin</button>
</form>
@endsection
