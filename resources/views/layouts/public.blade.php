@extends('layouts.base')

@section('body')
<header class="topbar">
    <div class="container-xl d-flex align-items-center justify-content-between py-2">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-logo"><i class="bi bi-wrench-adjustable"></i></span> BengkelSiaga
        </a>
        <nav class="d-flex align-items-center gap-2">
            <a href="{{ route('home') }}" class="btn-ghost btn-sm d-none d-sm-inline-block">Pesan Bantuan</a>
            <a href="{{ route('staff.login') }}" class="btn-ghost btn-sm">Masuk Staf</a>
        </nav>
    </div>
</header>
<main class="container-xl py-4">
    <x-flash />
    @yield('content')
</main>
@endsection