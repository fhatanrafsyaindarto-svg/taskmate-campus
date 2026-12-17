<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="TaskMate Campus — catat tugas kuliah dari berbagai sumber, urutkan prioritas otomatis berdasarkan deadline, dan dapatkan pengingat sebelum terlambat.">

    <title>TaskMate Campus · Manajemen Tugas Mahasiswa UIN SGD Bandung</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="landing">

    {{-- ============ Navbar ============ --}}
    <nav class="navbar landing-nav sticky-top">
        <div class="container flex-nowrap">
            <a href="{{ route('home') }}" class="navbar-brand d-flex align-items-center gap-2 me-2">
                <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="fw-bold text-primary">TaskMate<span class="d-none d-sm-inline"> Campus</span></span>
            </a>
            <div class="d-none d-md-flex gap-4 small fw-medium">
                <a href="#masalah" class="landing-link">Masalah</a>
                <a href="#fitur" class="landing-link">Fitur</a>
                <a href="#cara-kerja" class="landing-link">Cara Kerja</a>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm px-3">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm px-3">Daftar</a>
            </div>
        </div>
    </nav>

    {{-- ============ Hero ============ --}}
    <header class="landing-hero">
        <div class="container py-5">
            <div class="row align-items-center g-5 py-lg-4">
                <div class="col-lg-7 text-center text-lg-start">
                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle px-3 py-2 mb-3">
                        <i class="bi bi-mortarboard me-1"></i> Untuk Mahasiswa UIN Sunan Gunung Djati Bandung
                    </span>
                    <h1 class="display-5 fw-bold lh-sm mb-3">
                        Semua deadline kuliah,<br><span class="text-primary">di satu tempat.</span>
                    </h1>
                    <p class="lead text-secondary mb-4">
                        Berhenti mencari info tugas di grup WhatsApp, buku catatan, atau sekadar mengandalkan ingatan.
                        TaskMate Campus mencatat semua tugasmu, <strong>mengurutkan prioritas otomatis</strong>,
                        dan <strong>mengingatkan sebelum terlambat</strong>.
                    </p>
                    <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center justify-content-lg-start">
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">
                            <i class="bi bi-person-plus me-1"></i> Daftar Gratis
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-light border btn-lg px-4">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </a>
                    </div>
                    <div class="small text-secondary mt-3">
                        <i class="bi bi-shield-check text-success"></i> Datamu hanya bisa dilihat oleh dirimu sendiri.
                    </div>
                </div>

                {{-- Mockup HP: dibuat dengan HTML, contoh tampilan aplikasi --}}
                <div class="col-lg-5">
                    <div class="phone-mockup" aria-hidden="true">
                        <div class="phone-notch"></div>
                        <div class="p-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="brand-mark" style="width:1.8rem;height:1.8rem;font-size:.9rem;"><i class="bi bi-mortarboard-fill"></i></span>
                                    <span class="fw-bold text-primary small">TaskMate</span>
                                </div>
                                <span class="position-relative">
                                    <i class="bi bi-bell-fill text-warning"></i>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.55rem;">2</span>
                                </span>
                            </div>

                            <div class="rounded-3 bg-primary text-white p-3 mb-2">
                                <div class="text-white-50 fw-semibold" style="font-size:.6rem;">TOTAL TUGAS TERCATAT</div>
                                <div class="d-flex align-items-baseline gap-1">
                                    <span class="fs-3 fw-bold">7</span><span class="small text-white-50">Tugas</span>
                                </div>
                            </div>

                            @foreach ([
                                ['Tugas Kalkulus: Limit', 'Kalkulus', 'danger', 'bi-exclamation-triangle-fill', 'Terlambat 2 hari'],
                                ['Tugas Algoritma', 'Pemrograman Dasar', 'warning', 'bi-alarm-fill', 'Besok'],
                                ['Laporan Praktikum', 'Jaringan Komputer', 'info', 'bi-hourglass-split', '4 hari lagi'],
                                ['Resume Materi', 'Computational Thinking', 'success', 'bi-check-circle-fill', 'Selesai'],
                            ] as [$title, $course, $color, $icon, $label])
                                <div class="mockup-card border-start border-3 border-{{ $color }}">
                                    <div class="d-flex justify-content-between align-items-start gap-1">
                                        <span class="fw-semibold {{ $color === 'success' ? 'text-decoration-line-through text-secondary' : '' }}">{{ $title }}</span>
                                        <span class="badge rounded-pill bg-{{ $color }}-subtle text-{{ $color }}-emphasis flex-shrink-0"><i class="bi {{ $icon }}"></i> {{ $label }}</span>
                                    </div>
                                    <span class="text-secondary">{{ $course }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- ============ Masalah ============ --}}
    <section id="masalah" class="py-5">
        <div class="container py-lg-4">
            <div class="text-center mb-5">
                <div class="landing-eyebrow">Akar Masalah</div>
                <h2 class="fw-bold">Info tugas yang tersebar di mana-mana</h2>
                <p class="text-secondary mx-auto" style="max-width: 40rem;">
                    Mahasiswa mencatat tugas dengan cara yang berbeda-beda. Akibatnya sulit menentukan
                    tugas mana yang harus dikerjakan lebih dulu.
                </p>
            </div>

            <div class="row g-3 align-items-stretch justify-content-center">
                <div class="col-lg-4">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4">
                            <div class="small fw-semibold text-secondary text-uppercase mb-3">Input tersebar</div>
                            @foreach ([['bi-whatsapp', 'Grup WhatsApp'], ['bi-journal-text', 'Buku catatan'], ['bi-lightbulb', 'Ingatan semata']] as [$icon, $text])
                                <div class="d-flex align-items-center gap-3 mb-2 p-2 rounded-3 bg-warning-subtle">
                                    <i class="bi {{ $icon }} fs-4 text-warning-emphasis"></i>
                                    <span class="fw-medium">{{ $text }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-1 d-flex align-items-center justify-content-center text-secondary fs-2">
                    <i class="bi bi-arrow-right d-none d-lg-block"></i><i class="bi bi-arrow-down d-lg-none"></i>
                </div>
                <div class="col-lg-3">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4 d-flex flex-column justify-content-center text-center">
                            <i class="bi bi-question-circle fs-1 text-warning mb-2"></i>
                            <div class="fw-semibold">Bingung menentukan prioritas</div>
                            <div class="small text-secondary">Deadline berdekatan, tidak tahu mana yang lebih dulu.</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-1 d-flex align-items-center justify-content-center text-secondary fs-2">
                    <i class="bi bi-arrow-right d-none d-lg-block"></i><i class="bi bi-arrow-down d-lg-none"></i>
                </div>
                <div class="col-lg-3">
                    <div class="card border-0 h-100 bg-danger-subtle">
                        <div class="card-body p-4 d-flex flex-column justify-content-center text-center">
                            <i class="bi bi-exclamation-octagon fs-1 text-danger mb-2"></i>
                            <div class="fw-semibold text-danger-emphasis">Terlambat mengumpulkan tugas</div>
                            <div class="small text-danger-emphasis">Waktu pengerjaan berantakan dan tidak terstruktur.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ Fitur ============ --}}
    <section id="fitur" class="py-5 bg-white">
        <div class="container py-lg-4">
            <div class="text-center mb-5">
                <div class="landing-eyebrow">Solusi</div>
                <h2 class="fw-bold">Yang bisa dilakukan TaskMate Campus</h2>
            </div>

            <div class="row g-3">
                @foreach ([
                    ['bi-collection', 'Pencatatan Terpusat', 'Semua tugas dari berbagai mata kuliah tercatat di satu tempat: nama tugas, mata kuliah, dan deadline.'],
                    ['bi-sort-down', 'Prioritas Otomatis', 'Tugas diurutkan otomatis berdasarkan deadline terdekat, lengkap dengan hitungan sisa hari.'],
                    ['bi-bell', 'Notifikasi Pengingat', 'Lonceng dan pop-up mengingatkan tugas yang terlambat atau mendekati deadline (H-1 sampai H-3).'],
                    ['bi-bar-chart', 'Statistik Tepat Waktu', 'Pantau berapa tugas yang sudah selesai dan berapa persen yang dikumpulkan tepat waktu.'],
                ] as [$icon, $title, $text])
                    <div class="col-sm-6 col-lg-3">
                        <div class="card border-0 h-100 landing-feature">
                            <div class="card-body p-4">
                                <div class="feature-icon mb-3"><i class="bi {{ $icon }}"></i></div>
                                <h3 class="h6 fw-bold">{{ $title }}</h3>
                                <p class="small text-secondary mb-0">{{ $text }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Penanda status --}}
            <div class="text-center mt-4">
                <div class="small text-secondary mb-2">Setiap tugas otomatis diberi penanda status:</div>
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle px-3 py-2"><i class="bi bi-exclamation-triangle-fill"></i> Terlambat</span>
                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2"><i class="bi bi-alarm-fill"></i> Segera (≤ 2 hari)</span>
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2"><i class="bi bi-hourglass-split"></i> Aktif</span>
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2"><i class="bi bi-check-circle-fill"></i> Selesai</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ Cara kerja ============ --}}
    <section id="cara-kerja" class="py-5">
        <div class="container py-lg-4">
            <div class="text-center mb-5">
                <div class="landing-eyebrow">Cara Kerja</div>
                <h2 class="fw-bold">Empat langkah sederhana</h2>
                <p class="text-secondary">Dirancang dengan pendekatan <em>Computational Thinking</em>: masalah besar dipecah menjadi langkah kecil.</p>
            </div>

            <div class="row g-4">
                @foreach ([
                    ['Catat', 'Masukkan tugas dari mana pun sumbernya: nama tugas, mata kuliah, dan deadline.'],
                    ['Urutkan otomatis', 'Sistem menyusun tugas dari deadline terdekat dan menghitung sisa hari.'],
                    ['Pantau', 'Dashboard menampilkan prioritas hari ini dan memberi tanda tugas yang terlambat.'],
                    ['Tandai selesai', 'Centang tugas yang sudah dikumpulkan, dan statistik tepat waktu ikut diperbarui.'],
                ] as $i => [$title, $text])
                    <div class="col-sm-6 col-lg-3 text-center">
                        <div class="step-number mx-auto mb-3">{{ $i + 1 }}</div>
                        <h3 class="h6 fw-bold">{{ $title }}</h3>
                        <p class="small text-secondary mb-0">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Target (KPI) ============ --}}
    <section class="py-5 bg-primary text-white">
        <div class="container py-lg-3">
            <div class="row align-items-center g-4">
                <div class="col-md-5 text-center">
                    <div class="kpi-number">80%</div>
                </div>
                <div class="col-md-7 text-center text-md-start">
                    <h2 class="h3 fw-bold">Target pengurangan keterlambatan pengumpulan tugas</h2>
                    <p class="text-white-50 mb-0">
                        Diukur dengan membandingkan jumlah tugas yang terlambat sebelum dan sesudah
                        menggunakan TaskMate Campus dalam periode evaluasi yang sama.
                    </p>
                </div>
            </div>
        </div>
    </section>


    {{-- ============ Ajakan + footer ============ --}}
    <section class="py-5">
        <div class="container">
            <div class="card border-0 landing-cta text-center">
                <div class="card-body p-5">
                    <h2 class="fw-bold mb-2">Mulai atur tugasmu sekarang</h2>
                    <p class="text-secondary mb-4">Fokus pada belajar, bukan pada mengingat tenggat waktu.</p>
                    <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4">Daftar Gratis</a>
                        <a href="{{ route('login') }}" class="btn btn-light border btn-lg px-4">Saya sudah punya akun</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="border-top py-4">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-secondary">
            <div class="d-flex align-items-center gap-2">
                <span class="brand-mark" style="width:1.6rem;height:1.6rem;font-size:.8rem;"><i class="bi bi-mortarboard-fill"></i></span>
                <span><strong class="text-primary">TaskMate Campus</strong> v1.0.0 · UIN SGD Bandung Edition</span>
            </div>
            <div>© {{ date('Y') }} Kelompok 5 · Computational Thinking</div>
        </div>
    </footer>
</body>
</html>
