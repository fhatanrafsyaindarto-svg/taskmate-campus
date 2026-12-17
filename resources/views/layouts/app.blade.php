<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="{{ Auth::user()?->theme === 'dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ config('app.name', 'TaskMate Campus') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
@php
    // Menu navigasi: dipakai bersama oleh sidebar (laptop) dan navbar bawah (HP/tablet).
    $menu = [
        ['route' => 'dashboard',           'active' => ['dashboard'],                'icon' => 'bi-grid-1x2',        'label' => 'Dashboard',   'short' => 'Dashboard'],
        ['route' => 'tasks.index',         'active' => ['tasks.index', 'tasks.show', 'tasks.edit'],'icon' => 'bi-list-check',     'label' => 'Daftar Tugas', 'short' => 'Tugas'],
        ['route' => 'tasks.create',        'active' => ['tasks.create'],             'icon' => 'bi-plus-lg',         'label' => 'Tambah Tugas', 'short' => 'Tambah', 'add' => true],
        ['route' => 'calendar',            'active' => ['calendar'],                 'icon' => 'bi-calendar3',       'label' => 'Kalender',    'short' => 'Kalender'],
        ['route' => 'courses.index',       'active' => ['courses.*'],                'icon' => 'bi-journal-bookmark', 'label' => 'Mata Kuliah', 'short' => null],
        ['route' => 'statistics',          'active' => ['statistics'],               'icon' => 'bi-bar-chart-line',  'label' => 'Statistik',   'short' => 'Statistik'],
        ['route' => 'notifications.index', 'active' => ['notifications.*'],          'icon' => 'bi-bell',            'label' => 'Notifikasi',  'short' => null],
        ['route' => 'profile.show',        'active' => ['profile.*'],                'icon' => 'bi-person',          'label' => 'Profil',      'short' => null],
    ];
@endphp

    {{-- ============ Sidebar (hanya laptop/PC, ≥ 992px) ============ --}}
    <aside class="app-sidebar d-none d-lg-flex flex-column">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none px-3 py-3 mb-2">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="lh-sm">
                <span class="d-block fw-bold text-primary">TaskMate Campus</span>
                <span class="d-block small text-secondary">UIN SGD Bandung</span>
            </span>
        </a>

        <nav class="nav flex-column gap-1 px-2">
            @foreach ($menu as $item)
                @if ($item['add'] ?? false)
                    <a href="{{ route($item['route']) }}" class="btn btn-primary my-2 text-start">
                        <i class="bi {{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
                    </a>
                @else
                    <a href="{{ route($item['route']) }}"
                       class="sidebar-link {{ request()->routeIs(...$item['active']) ? 'active' : '' }}">
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span class="flex-grow-1">{{ $item['label'] }}</span>
                        @if ($item['route'] === 'notifications.index' && $reminders->isNotEmpty())
                            <span class="badge rounded-pill bg-danger">{{ $reminders->count() }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="mt-auto p-3 border-top d-flex align-items-center gap-2">
            <div class="brand-mark rounded-circle flex-shrink-0" style="width:2.25rem;height:2.25rem;font-size:.85rem;">{{ Auth::user()->initials }}</div>
            <div class="min-w-0 flex-grow-1 lh-sm">
                <div class="small fw-semibold text-truncate">{{ Auth::user()->name }}</div>
                <div class="small text-secondary text-truncate">{{ Auth::user()->nim ?? Auth::user()->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Keluar"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </aside>

    <div class="app-main">
    {{-- Header atas --}}
    <header class="app-header sticky-top">
        <div class="app-container d-flex align-items-center justify-content-between px-3 px-lg-4 py-2">
            {{-- HP/tablet: logo --}}
            <a href="{{ route('dashboard') }}" class="d-flex d-lg-none align-items-center gap-2 text-decoration-none">
                <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="lh-sm">
                    <span class="d-block fw-bold text-primary">TaskMate Campus</span>
                    <span class="d-block small text-secondary">UIN SGD Bandung</span>
                </span>
            </a>
            {{-- Laptop: sapaan + tanggal (logo sudah ada di sidebar) --}}
            <div class="d-none d-lg-block lh-sm">
                <div class="fw-semibold">Halo, {{ strtok(Auth::user()->name, ' ') }} 👋</div>
                <div class="small text-secondary">{{ now()->translatedFormat('l, d F Y') }}</div>
            </div>

            <div class="d-flex align-items-center gap-2">
            {{-- Lonceng notifikasi --}}
            <div class="dropdown">
                <button class="btn btn-light rounded-circle position-relative" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false" title="Notifikasi" data-bs-auto-close="outside">
                    <i class="bi {{ $reminders->isNotEmpty() ? 'bi-bell-fill text-warning' : 'bi-bell text-primary' }}"></i>
                    @if ($reminders->isNotEmpty())
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" data-testid="bell-count">
                            {{ $reminders->count() }}
                            <span class="visually-hidden">notifikasi</span>
                        </span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width: min(20rem, 90vw);">
                    <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Notifikasi</span>
                        <span class="small text-secondary">{{ $reminders->count() }} pengingat</span>
                    </div>
                    @forelse ($reminders->take(5) as $reminder)
                        <a href="{{ route('tasks.show', $reminder) }}" class="dropdown-item py-2 border-bottom text-wrap">
                            <div class="d-flex gap-2">
                                <i class="bi {{ $reminder->status_style['icon'] }} text-{{ $reminder->status_style['color'] }}"></i>
                                <div class="min-w-0">
                                    <div class="small fw-semibold text-truncate">{{ $reminder->title }}</div>
                                    <div class="small text-secondary">
                                        {{ $reminder->course->name }} ·
                                        <span class="text-{{ $reminder->status_style['color'] }}-emphasis">{{ $reminder->status_label }}</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center text-secondary small py-4">
                            <i class="bi bi-bell-slash fs-4 d-block mb-1"></i>
                            Tidak ada deadline dekat. Aman!
                        </div>
                    @endforelse
                    <a href="{{ route('notifications.index') }}" class="d-block text-center small py-2 fw-semibold">
                        Lihat semua notifikasi <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="dropdown">
                <button class="btn btn-light rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Akun">
                    <i class="bi bi-person-fill text-primary"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">{{ Auth::user()->name }}</h6></li>
                    <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><a class="dropdown-item" href="{{ route('courses.index') }}"><i class="bi bi-journal-bookmark me-2"></i>Mata Kuliah</a></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifikasi</a></li>
                    <li><a class="dropdown-item" href="{{ route('profile.show') }}#pengaturan"><i class="bi bi-sliders me-2"></i>Pengaturan Aplikasi</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
            </div>
        </div>
    </header>

    {{-- Isi halaman --}}
    <main class="app-shell px-3 px-lg-4 pt-3 pt-lg-4">
        {{-- Pesan sukses / gagal setelah aksi --}}
        @foreach (['success' => 'success', 'error' => 'danger'] as $key => $type)
            @if (session($key))
                <div class="alert alert-{{ $type }} alert-dismissible fade show small py-2" role="alert">
                    <i class="bi {{ $type === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle' }} me-1"></i>
                    {{ session($key) }}
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
        @endforeach

        @isset($header)
            <div class="mb-3">{{ $header }}</div>
        @endisset

        {{ $slot }}
    </main>
    </div>{{-- /.app-main --}}

    @include('partials.confirm-delete-modal')

    {{-- Pop-up pengingat: muncul sekali setelah login --}}
    @if ($showReminderPopup)
        @php
            $overdueCount = $reminders->where('status', \App\Models\Task::STATUS_OVERDUE)->count();
            $soonCount = $reminders->count() - $overdueCount;
            // Susun kalimat: "Ada 1 tugas terlambat dan 2 tugas mendekati deadline."
            $parts = array_filter([
                $overdueCount ? "<strong class=\"text-danger\">{$overdueCount} tugas terlambat</strong>" : null,
                $soonCount ? "<strong class=\"text-warning-emphasis\">{$soonCount} tugas mendekati deadline</strong>" : null,
            ]);
        @endphp
        <div class="toast-container app-toast position-fixed start-50 translate-middle-x p-3">
            <div class="toast border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true"
                 data-autoshow data-bs-delay="10000" id="reminderToast">
                <div class="toast-header bg-warning-subtle">
                    <i class="bi bi-bell-fill text-warning me-2"></i>
                    <strong class="me-auto">Pengingat Deadline</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
                <div class="toast-body">
                    Halo <strong>{{ strtok(Auth::user()->name, ' ') }}</strong>!
                    Ada {!! implode(' dan ', $parts) !!}.
                    <div class="mt-2">
                        <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-primary">Lihat Notifikasi</a>
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="toast">Nanti</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ Alarm deadline (dibaca oleh resources/js/alarm.js) ============ --}}
    @if ($alarm)
        <script type="application/json" id="alarm-data">@json($alarm)</script>
    @endif

    {{-- ============ Navbar bawah (HP & tablet, < 992px) ============ --}}
    <nav class="bottom-nav d-lg-none">
        <div class="nav-inner">
            @foreach ($menu as $item)
                @continue($item['short'] === null) {{-- Mata Kuliah, Notifikasi & Profil lewat lonceng & menu avatar di header --}}
                <a href="{{ route($item['route']) }}"
                   class="{{ ($item['add'] ?? false) ? 'nav-add' : '' }} {{ request()->routeIs(...$item['active']) ? 'active' : '' }}">
                    <i class="bi {{ $item['icon'] }}"></i>{{ $item['short'] }}
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
