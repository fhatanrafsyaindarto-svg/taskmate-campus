<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'TaskMate Campus') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-split">
            {{-- Panel kiri bergradien (hanya laptop) --}}
            <aside class="auth-aside d-none d-lg-flex flex-column">
                <a href="/" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-5">
                    <span class="brand-mark" style="background:#c6f16b;color:#0a3d2b;"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="fw-bold fs-5">TaskMate Campus</span>
                </a>

                <h2 class="display-6 fw-bold lh-sm mb-3">
                    Semua deadline kuliah,<br><span style="color:#c6f16b;">di satu tempat.</span>
                </h2>
                <p class="mb-4" style="color:rgba(255,255,255,.8);">
                    Catat tugas, lihat prioritas otomatis, dan dapat pengingat sebelum terlambat.
                </p>

                <div class="auth-point">
                    <i class="bi bi-sort-down"></i>
                    <div><div class="fw-semibold">Prioritas otomatis</div><div class="small" style="color:rgba(255,255,255,.7);">Deadline terdekat selalu di atas.</div></div>
                </div>
                <div class="auth-point">
                    <i class="bi bi-whatsapp"></i>
                    <div><div class="fw-semibold">Pengingat WhatsApp</div><div class="small" style="color:rgba(255,255,255,.7);">Diingatkan H-2 dan H-1 lewat WA.</div></div>
                </div>
                <div class="auth-point">
                    <i class="bi bi-shield-lock"></i>
                    <div><div class="fw-semibold">Data milikmu sendiri</div><div class="small" style="color:rgba(255,255,255,.7);">Hanya kamu yang bisa melihatnya.</div></div>
                </div>

                <div class="mt-auto small" style="color:rgba(255,255,255,.6);">UIN Sunan Gunung Djati Bandung</div>
            </aside>

            {{-- Form --}}
            <div class="auth-card">
                {{-- Logo (HP/tablet; di laptop sudah ada di panel kiri) --}}
                <div class="text-center mb-4 d-lg-none">
                    <a href="/" class="text-decoration-none">
                        <span class="brand-mark mb-2" style="width:3rem;height:3rem;font-size:1.5rem;">
                            <i class="bi bi-mortarboard-fill"></i>
                        </span>
                        <h1 class="h4 fw-bold text-gradient mb-0">TaskMate Campus</h1>
                    </a>
                    <p class="text-secondary small mb-0">Manajemen Tugas Mahasiswa UIN SGD Bandung</p>
                </div>

                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
