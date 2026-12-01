<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') · BengkelSiaga</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
<main class="error-wrap">
    <div class="bs-card error-card text-center">
        <span class="brand-logo mx-auto mb-3" style="width:46px;height:46px;font-size:1.3rem"><i class="bi bi-wrench-adjustable"></i></span>
        <div class="error-code">@yield('code')</div>
        <h1 class="h5 fw-bold mt-2">@yield('title')</h1>
        <p class="text-muted mb-0">@yield('message')</p>
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
            <a href="{{ url('/') }}" class="btn-bs">Ke Beranda</a>
            <button type="button" class="btn-ghost" onclick="history.back()">Kembali</button>
        </div>
    </div>
</main>
</body>
</html>