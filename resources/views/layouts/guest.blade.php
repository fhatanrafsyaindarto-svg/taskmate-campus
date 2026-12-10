<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'TaskMate Campus') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-wrapper">
        <div class="w-100" style="max-width: 420px;">
            <div class="text-center mb-4">
                <a href="/" class="text-decoration-none">
                    <span class="brand-mark mb-2" style="width:3rem;height:3rem;font-size:1.5rem;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </span>
                    <h1 class="h4 fw-bold text-primary mb-0">TaskMate Campus</h1>
                </a>
                <p class="text-secondary small mb-0">Manajemen Tugas Mahasiswa UIN SGD Bandung</p>
            </div>

            <div class="card border-0">
                <div class="card-body p-4">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
