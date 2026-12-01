@extends('layouts.staff')
@section('title', 'Ubah Kata Sandi')

@section('content')
<div class="mb-3">
    <h1 class="section-title">Ubah Kata Sandi</h1>
    <div class="text-muted small">Akun: {{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}</div>
</div>

<form method="POST" action="{{ route('staff.password.update') }}" class="bs-card" style="max-width:480px" novalidate>
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="alert alert-bs danger py-2">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="mb-3">
        <label class="form-label" for="current_password">Kata Sandi Saat Ini</label>
        <input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Kata Sandi Baru</label>
        <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" required>
        <div class="text-muted small mt-1">Minimal 8 karakter, mengandung huruf dan angka.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirmation">Ulangi Kata Sandi Baru</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
    </div>
    <button type="submit" class="btn-bs">Simpan</button>
</form>
@endsection