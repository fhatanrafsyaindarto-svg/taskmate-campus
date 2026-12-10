<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    {{--
        Tata letak:
          HP/tablet : semua bagian bertumpuk 1 kolom
          Laptop    : kiri  = kartu mahasiswa + statistik
                      kanan = banner terlambat + prioritas + mata kuliah
    --}}
    <div class="row g-3 g-lg-4">
        {{-- ============ Kolom kiri ============ --}}
        <div class="col-lg-5">
            {{-- Kartu profil mahasiswa --}}
            <div class="card border-0 mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="brand-mark rounded-circle flex-shrink-0" style="width:3.5rem;height:3.5rem;font-size:1.3rem;">
                            {{ $user->initials }}
                        </div>
                        <div class="min-w-0">
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle mb-1">
                                <i class="bi bi-circle-fill" style="font-size:.5rem;vertical-align:middle;"></i>
                                Aktif{{ $user->semester ? ' · Semester ' . $user->semester : '' }}
                            </span>
                            <div class="fw-bold fs-5 text-truncate">{{ $user->name }}</div>
                            <div class="small text-secondary">
                                @if ($user->nim) NIM: {{ $user->nim }} @endif
                                @if ($user->prodi) <br>{{ $user->prodi }} @endif
                                <br>UIN Sunan Gunung Djati Bandung
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="btn btn-light border w-100 btn-sm">
                        <i class="bi bi-pencil-square me-1"></i> Edit Info Mahasiswa
                    </a>
                </div>
            </div>

            {{-- Statistik (bisa disembunyikan lewat Pengaturan Aplikasi > Ringkasan Dashboard) --}}
            @if ($user->show_summary)
                @include('partials.task-stats')
            @endif
        </div>

        {{-- ============ Kolom kanan ============ --}}
        <div class="col-lg-7">
            {{-- Banner tugas terlambat (Aturan #4) — selalu tampil --}}
            @include('partials.overdue-banner')

            {{-- Prioritas (Aturan #1 & #2) --}}
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-semibold mb-0"><i class="bi bi-lightning-charge text-warning"></i> Prioritas Kerjakan Dulu</h2>
                <a href="{{ route('tasks.index') }}" class="small">Lihat semua</a>
            </div>

            @if ($priorities->isNotEmpty())
                {{-- tablet: 2 kolom · laptop (kolom kanan lebih sempit): 1 kolom --}}
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-1 g-2">
                    @foreach ($priorities as $task)
                        <div class="col">@include('tasks._card', ['task' => $task, 'compact' => true, 'grid' => true])</div>
                    @endforeach
                </div>
            @else
                <div class="card border-0">
                    <div class="card-body text-center text-secondary py-4">
                        <i class="bi bi-emoji-smile fs-2 d-block mb-1"></i>
                        Tidak ada tugas aktif. Saatnya istirahat!
                    </div>
                </div>
            @endif

            {{-- Mata kuliah aktif --}}
            <div class="card border-0 mt-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-semibold mb-0"><i class="bi bi-mortarboard text-primary"></i> Mata Kuliah Aktif</h2>
                        <span class="small text-primary fw-semibold">{{ $courses->count() }} Mata Kuliah</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @forelse ($courses as $course)
                            <a href="{{ route('tasks.index', ['course' => $course->id]) }}"
                               class="badge rounded-pill text-bg-light text-primary border text-decoration-none py-2 px-3">
                                <i class="bi bi-book"></i> {{ $course->name }}
                                @if ($course->active_tasks_count)
                                    <span class="badge rounded-pill text-bg-primary ms-1">{{ $course->active_tasks_count }}</span>
                                @endif
                            </a>
                        @empty
                            <span class="small text-secondary">Belum ada. <a href="{{ route('courses.index') }}">Tambah mata kuliah</a></span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
