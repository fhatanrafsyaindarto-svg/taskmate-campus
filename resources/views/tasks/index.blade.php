<x-app-layout>
    <x-slot name="title">Daftar Tugas</x-slot>

    <x-slot name="header">
        <div class="small text-secondary text-uppercase fw-semibold">UIN Sunan Gunung Djati Bandung</div>
        <h1 class="h5 fw-bold mb-0">Manajemen Tugas Perkuliahan</h1>
    </x-slot>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('tasks.index') }}" class="mb-3">
        @if (! empty($filters['status']))
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
        @endif

        {{-- HP: bertumpuk ke bawah · tablet/laptop: sejajar dalam satu baris --}}
        <div class="row g-2">
            <div class="col-12 col-md">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control"
                           placeholder="Cari nama tugas…">
                </div>
            </div>

            <div class="col-12 col-md-4">
                <select name="course" class="form-select" onchange="this.form.submit()" aria-label="Filter mata kuliah">
                    <option value="">Semua Mata Kuliah</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected(($filters['course'] ?? '') == $course->id)>{{ $course->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-auto">
                <a href="{{ route('tasks.create') }}" class="btn btn-primary w-100">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Tugas
                </a>
            </div>
        </div>
    </form>

    {{-- Ringkasan status (bisa diklik untuk menyaring) --}}
    @php
        $chips = [
            ''          => ['Total: ' . $total . ' Tugas', 'secondary'],
            'terlambat' => [($summary['terlambat'] ?? 0) . ' Terlambat', 'danger'],
            'segera'    => [($summary['segera'] ?? 0) . ' Segera', 'warning'],
            'aktif'     => [($summary['aktif'] ?? 0) . ' Aktif', 'info'],
            'selesai'   => [($summary['selesai'] ?? 0) . ' Selesai', 'success'],
        ];
        $currentStatus = $filters['status'] ?? '';
    @endphp
    <div class="d-flex flex-wrap gap-1 mb-3">
        @foreach ($chips as $status => [$label, $color])
            <a href="{{ route('tasks.index', array_filter(['q' => $filters['q'] ?? null, 'course' => $filters['course'] ?? null, 'status' => $status])) }}"
               class="badge rounded-pill text-decoration-none border {{ $currentStatus === $status ? "text-bg-{$color}" : "bg-{$color}-subtle text-{$color}-emphasis border-{$color}-subtle" }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="d-flex align-items-center gap-2">
            <h2 class="h6 fw-semibold mb-0"><i class="bi bi-sort-down text-primary"></i> Daftar Tugas</h2>
            <a href="{{ route('tasks.alarm-all') }}" class="btn btn-sm btn-light py-0" title="Unduh alarm semua tugas aktif ke kalender HP (.ics)">
                <i class="bi bi-alarm"></i> Alarm Semua
            </a>
        </div>
        <a href="{{ route('profile.show') }}#pengaturan" class="small text-secondary text-decoration-none" title="Ubah di Pengaturan Aplikasi">
            Urut: {{ \App\Models\User::SORT_OPTIONS[auth()->user()->task_sort] ?? 'Deadline Terdekat' }} <i class="bi bi-chevron-down"></i>
        </a>
    </div>

    {{-- Tugas dikelompokkan (lihat App\Support\TaskGroups). HP: 1 kolom · tablet ke atas: 2 kolom --}}
    @if ($tasks->isNotEmpty())
        @foreach ($groups as $group)
            @php
                $cards = $group['tasks'];
            @endphp

            @if ($group['title'] === '')
                <div class="row row-cols-1 row-cols-md-2 g-2 mb-3">
                    @foreach ($cards as $task)
                        <div class="col">@include('tasks._card', ['task' => $task, 'grid' => true])</div>
                    @endforeach
                </div>
            @else
                <details class="task-group task-group-{{ $group['color'] }} mb-3" data-group="{{ $group['key'] }}" @unless ($group['collapsed']) open @endunless>
                    <summary class="task-group-head">
                        <span class="task-group-icon"><i class="bi {{ $group['icon'] }}"></i></span>
                        <span class="task-group-title">{{ $group['title'] }}</span>
                        <span class="task-group-count">{{ $cards->count() }}</span>
                        <i class="bi bi-chevron-down task-group-caret ms-auto"></i>
                    </summary>
                    <div class="row row-cols-1 row-cols-md-2 g-2 pt-2">
                        @foreach ($cards as $task)
                            <div class="col">@include('tasks._card', ['task' => $task, 'grid' => true])</div>
                        @endforeach
                    </div>
                </details>
            @endif
        @endforeach
    @else
        <div class="card border-0">
            <div class="card-body text-center text-secondary py-5">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                @if (array_filter($filters))
                    Tidak ada tugas yang cocok dengan pencarian/filter.
                    <a href="{{ route('tasks.index') }}" class="d-block mt-1">Tampilkan semua tugas</a>
                @else
                    Belum ada tugas. Yuk, catat tugas pertamamu!
                @endif
            </div>
        </div>
    @endif
</x-app-layout>
