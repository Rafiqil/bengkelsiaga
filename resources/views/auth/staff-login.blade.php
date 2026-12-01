@extends('layouts.public')
@section('title', 'Masuk Staf')

@section('content')
<div class="login-wrap" style="min-height:auto;padding:2rem 0">
    <div class="bs-card login-card">
        <h1 class="section-title mb-1" style="color:var(--accent)">Masuk Staf</h1>
        <p class="text-muted small mb-3">Untuk Kasir/Admin dan Mekanik. Pelanggan tidak perlu login.</p>

        @if ($errors->any())
            <div class="alert alert-bs danger py-2">
                @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('staff.login.submit') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label" for="login">Email atau Username</label>
                <input id="login" name="login" type="text" class="form-control" value="{{ old('login') }}"
                       autocomplete="username" autofocus required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Kata Sandi</label>
                <input id="password" name="password" type="password" class="form-control"
                       autocomplete="current-password" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
            </div>
            <button type="submit" class="btn-bs w-100">Masuk</button>
        </form>
    </div>
</div>
@endsection