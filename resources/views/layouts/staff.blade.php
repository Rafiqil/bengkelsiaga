@extends('layouts.base')

@php
    $user = auth()->user();
    // [label, nama rute, peran yang boleh, pola rute aktif]
    $menu = $user->isMechanic()
        ? [['Beranda', 'mechanic.dashboard', ['mechanic'], ['mechanic.*']]]
        : [
            ['Transaksi', 'admin.dashboard', ['admin', 'cashier'], ['admin.dashboard', 'admin.orders.*']],
            ['Laporan', 'admin.reports', ['admin', 'cashier'], ['admin.reports*']],
            ['Rekap Mekanik', 'admin.recap', ['admin', 'cashier'], ['admin.recap']],
            ['Akun Mekanik', 'admin.mechanics.index', ['admin'], ['admin.mechanics.*']],
            ['Inventori', 'admin.inventory.index', ['admin', 'cashier'], ['admin.inventory.*', 'admin.services.*']],
        ];
@endphp

@section('body')
<header class="topbar">
    <div class="container-xl d-flex align-items-center gap-3 py-2">
        <a href="{{ $user->homeUrl() }}" class="brand flex-shrink-0">
            <span class="brand-logo"><i class="bi bi-wrench-adjustable"></i></span>
            <span class="d-none d-sm-inline">BengkelSiaga</span>
        </a>
        <nav class="tabs-nav flex-grow-1">
            @foreach ($menu as [$label, $route, $roles, $patterns])
                @if (in_array($user->role, $roles, true) && Route::has($route))
                    <a href="{{ route($route) }}" class="{{ request()->routeIs(...$patterns) ? 'active' : '' }}">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span class="text-muted d-none d-md-inline small">{{ $user->name }} · {{ $user->roleLabel() }}</span>
            <a href="{{ route('staff.password.edit') }}" class="btn-ghost btn-sm" title="Ubah kata sandi">
                <i class="bi bi-key"></i><span class="d-none d-lg-inline"> Kata Sandi</span>
            </a>
            <form method="POST" action="{{ route('staff.logout') }}">
                @csrf
                <button class="btn-ghost btn-sm" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
            </form>
        </div>
    </div>
</header>
<main class="container-xl py-4">
    <x-flash />
    @yield('content')
</main>
@endsection