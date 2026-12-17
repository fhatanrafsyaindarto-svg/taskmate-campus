<x-app-layout>
    <x-slot name="title">Kalender Tugas</x-slot>

    <x-slot name="header">
        <div class="small text-secondary text-uppercase fw-semibold">Jadwal Deadline</div>
        <h1 class="h5 fw-bold mb-0">Kalender Tugas</h1>
    </x-slot>

    @php
        $statusColor = ['terlambat' => 'danger', 'segera' => 'warning', 'aktif' => 'info', 'selesai' => 'success'];
        $link = fn (string $bulan, ?string $tanggal = null) => route('calendar', array_filter(['bulan' => $bulan, 'tanggal' => $tanggal]));
    @endphp

    <div class="card border-0 mb-3">
        <div class="card-body p-3 p-md-4">
            {{-- Navigasi bulan --}}
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <a href="{{ $link($prevMonth) }}" class="btn btn-sm btn-light" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
                <h2 class="h5 fw-bold mb-0 text-center cal-month" data-testid="calendar-month">{{ $month->translatedFormat('F Y') }}</h2>
                <a href="{{ $link($nextMonth) }}" class="btn btn-sm btn-light" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
                @unless (now()->isSameMonth($month))
                    <a href="{{ route('calendar') }}" class="btn btn-sm btn-outline-primary">Hari ini</a>
                @endunless
                <div class="ms-auto small text-secondary">
                    <strong class="text-body">{{ $monthCount }}</strong> deadline bulan ini
                    @if ($monthOpen) · <strong class="text-body">{{ $monthOpen }}</strong> belum selesai @endif
                </div>
            </div>

            @if ($busiestDay)
                <div class="small mb-3 text-warning-emphasis" data-testid="busiest-day">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Hari terpadat: <strong>{{ $busiestDay['date']->translatedFormat('l, d F') }}</strong> ({{ $busiestDay['count'] }} deadline). Cicil dari jauh hari ya!
                </div>
            @endif

            {{-- Kisi kalender (Senin–Minggu) --}}
            <div class="cal-grid" role="grid" aria-label="Kalender {{ $month->translatedFormat('F Y') }}">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                    <div class="cal-head" role="columnheader">{{ $dayName }}</div>
                @endforeach

                @foreach ($days as $day)
                    @php
                        $count = $day['tasks']->count();
                        $isSelected = $selected && $day['date']->isSameDay($selected);
                        $hasLate = $day['tasks']->contains(fn ($t) => $t->status === 'terlambat');
                    @endphp
                    <a href="{{ $link($day['date']->format('Y-m'), $day['date']->toDateString()) }}#hari"
                       role="gridcell"
                       class="cal-day {{ $day['inMonth'] ? '' : 'is-out' }} {{ $day['isToday'] ? 'is-today' : '' }} {{ $isSelected ? 'is-selected' : '' }} {{ $count ? 'has-task' : '' }} {{ $hasLate ? 'has-late' : '' }}"
                       aria-label="{{ $day['date']->translatedFormat('l, d F Y') }}{{ $count ? ", {$count} deadline" : '' }}"
                       @if ($isSelected) aria-current="date" @endif>
                        <span class="cal-num">{{ $day['date']->day }}</span>

                        @if ($count)
                            {{-- Laptop: judul singkat · HP: titik warna --}}
                            <span class="cal-items d-none d-md-flex">
                                @foreach ($day['tasks']->take(2) as $t)
                                    <span class="cal-pill cal-pill-{{ $statusColor[$t->status] }}" title="{{ $t->title }} · {{ $t->course->name }}">{{ $t->title }}</span>
                                @endforeach
                                @if ($count > 2)
                                    <span class="cal-more">+{{ $count - 2 }} lagi</span>
                                @endif
                            </span>
                            <span class="cal-dots d-md-none">
                                @foreach ($day['tasks']->take(3) as $t)
                                    <span class="bg-{{ $statusColor[$t->status] }}"></span>
                                @endforeach
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Keterangan warna --}}
            <div class="d-flex flex-wrap gap-3 small text-secondary mt-3">
                <span><span class="legend-dot bg-danger"></span> Terlambat</span>
                <span><span class="legend-dot bg-warning"></span> Segera (≤ 2 hari)</span>
                <span><span class="legend-dot bg-info"></span> Aktif</span>
                <span><span class="legend-dot bg-success"></span> Selesai</span>
            </div>
        </div>
    </div>

    {{-- Daftar tugas di tanggal terpilih --}}
    <div id="hari" data-testid="selected-day">
        @if ($selected)
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-semibold mb-0">
                    <i class="bi bi-calendar-event text-primary"></i>
                    {{ $selected->translatedFormat('l, d F Y') }}
                    @if ($selected->isToday()) <span class="badge rounded-pill text-bg-primary ms-1">Hari ini</span> @endif
                </h2>
                <span class="small text-secondary">{{ $selectedTasks->count() }} deadline</span>
            </div>

            @if ($selectedTasks->isNotEmpty())
                <div class="row row-cols-1 row-cols-md-2 g-2">
                    @foreach ($selectedTasks as $task)
                        <div class="col">@include('tasks._card', ['task' => $task, 'grid' => true, 'compact' => true])</div>
                    @endforeach
                </div>
            @else
                <div class="card border-0">
                    <div class="card-body text-center text-secondary py-4 small">
                        <i class="bi bi-cup-hot fs-3 d-block mb-1"></i>
                        Tidak ada deadline di tanggal ini.
                        <a href="{{ route('tasks.create') }}" class="d-block mt-1">Tambah tugas</a>
                    </div>
                </div>
            @endif
        @else
            <p class="small text-secondary text-center mb-0">
                <i class="bi bi-hand-index"></i> Klik salah satu tanggal untuk melihat daftar tugasnya.
            </p>
        @endif
    </div>
</x-app-layout>
