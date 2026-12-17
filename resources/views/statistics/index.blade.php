<x-app-layout>
    <x-slot name="title">Statistik</x-slot>

    <x-slot name="header">
        <div class="small text-secondary text-uppercase fw-semibold">Laporan Belajar</div>
        <h1 class="h5 fw-bold mb-0">Statistik Tugas</h1>
    </x-slot>

    @if ($summary['total'] === 0)
        <div class="card border-0">
            <div class="card-body text-center text-secondary py-5">
                <i class="bi bi-bar-chart-line fs-1 d-block mb-2"></i>
                Belum ada data. Statistik akan muncul setelah kamu mencatat tugas.
                <a href="{{ route('tasks.create') }}" class="d-block mt-2">Tambah tugas pertama</a>
            </div>
        </div>
    @else
        {{-- ============ 1. Angka ringkas ============ --}}
        @php
            $tiles = [
                ['Total Tugas', $summary['total'], $summary['active'] . ' masih berjalan', 'bi-collection', 'primary'],
                ['Selesai', $summary['done'], $summary['done_pct'] . '% dari semua tugas', 'bi-check2-circle', 'success'],
                ['Tepat Waktu', $summary['on_time'], $summary['done'] ? $summary['on_time_pct'] . '% dari yang selesai' : 'Belum ada yang selesai', 'bi-alarm', 'info'],
                ['Terlambat', $summary['overdue'], $summary['overdue'] ? 'Segera kumpulkan' : 'Tidak ada, mantap!', 'bi-exclamation-octagon', 'danger'],
            ];
        @endphp
        <div class="row row-cols-2 row-cols-lg-4 g-2 mb-3" data-testid="stat-tiles">
            @foreach ($tiles as [$label, $value, $note, $icon, $color])
                <div class="col">
                    <div class="card border-0 h-100 stat-tile">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center gap-2 small text-secondary fw-semibold">
                                <span class="stat-tile-icon bg-{{ $color }}-subtle text-{{ $color }}-emphasis"><i class="bi {{ $icon }}"></i></span>
                                {{ $label }}
                            </div>
                            <div class="display-6 fw-bold mt-2 lh-1">{{ $value }}</div>
                            <div class="small text-secondary mt-1">{{ $note }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- ============ 5. Catatan untukmu (di atas agar langsung terbaca) ============ --}}
        @if ($insights)
            <div class="card border-0 mb-3" data-testid="insights">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3"><i class="bi bi-lightbulb text-warning"></i> Catatan untukmu</h2>
                    <ul class="list-unstyled mb-0 d-grid gap-2">
                        @foreach ($insights as $note)
                            <li class="d-flex align-items-start gap-2 small">
                                <span class="stat-tile-icon bg-{{ $note['color'] }}-subtle text-{{ $note['color'] }}-emphasis flex-shrink-0"><i class="bi {{ $note['icon'] }}"></i></span>
                                <span class="pt-1">{{ $note['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="row g-3 mb-3">
            {{-- ============ 2. Selesai per minggu ============ --}}
            <div class="col-12 col-lg-8">
                <div class="card border-0 h-100">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-1"><i class="bi bi-bar-chart text-primary"></i> Tugas Selesai per Minggu</h2>
                        <p class="small text-secondary mb-3">{{ \App\Support\TaskStatistics::WEEKS }} minggu terakhir, berdasarkan kapan tugas ditandai selesai.</p>

                        @php $max = max(1, max(array_column($weekly, 'count'))); @endphp
                        <div class="week-chart" role="img"
                             aria-label="Grafik tugas selesai per minggu: {{ collect($weekly)->map(fn ($w) => $w['range'] . ' ' . $w['count'])->implode(', ') }}">
                            @foreach ($weekly as $week)
                                <div class="week-col {{ $week['current'] ? 'is-current' : '' }}" tabindex="0"
                                     title="{{ $week['range'] }}: {{ $week['count'] }} tugas selesai">
                                    <span class="week-value">{{ $week['count'] ?: '' }}</span>
                                    <div class="week-bar" style="height: {{ $week['count'] ? max(4, round($week['count'] / $max * 100)) : 0 }}%"></div>
                                    <span class="week-label">
                                        <span class="d-none d-sm-inline">{{ $week['current'] ? 'Minggu ini' : $week['label'] }}</span>
                                        <span class="d-sm-none">{{ $week['current'] ? 'Kini' : $week['start']->format('d/m') }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ 4. Ketepatan waktu ============ --}}
            <div class="col-12 col-lg-4">
                <div class="card border-0 h-100">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-1"><i class="bi bi-stopwatch text-primary"></i> Ketepatan Waktu</h2>
                        <p class="small text-secondary mb-3">Dari tugas yang sudah selesai.</p>

                        @if ($punctuality['total'] === 0)
                            <p class="small text-secondary mb-0">Belum ada tugas yang selesai.</p>
                        @else
                            @php
                                $r = 42; $circ = 2 * M_PI * $r;
                                $onLen = $circ * $punctuality['on_time'] / $punctuality['total'];
                                $gap = ($punctuality['on_time'] && $punctuality['late']) ? 3 : 0; // celah 2-3px antar potongan
                            @endphp
                            <div class="d-flex align-items-center gap-3">
                                <svg viewBox="0 0 100 100" class="donut flex-shrink-0" role="img"
                                     aria-label="{{ $punctuality['on_time'] }} tepat waktu, {{ $punctuality['late'] }} terlambat">
                                    <circle cx="50" cy="50" r="{{ $r }}" class="donut-track"/>
                                    @if ($punctuality['late'])
                                        <circle cx="50" cy="50" r="{{ $r }}" class="donut-late"
                                                stroke-dasharray="{{ max(0, $circ - $onLen - $gap) }} {{ $circ }}"
                                                stroke-dashoffset="{{ -($onLen + $gap / 2) }}">
                                            <title>Terlambat: {{ $punctuality['late'] }} tugas</title>
                                        </circle>
                                    @endif
                                    @if ($punctuality['on_time'])
                                        <circle cx="50" cy="50" r="{{ $r }}" class="donut-on"
                                                stroke-dasharray="{{ max(0, $onLen - $gap) }} {{ $circ }}"
                                                stroke-dashoffset="{{ -$gap / 2 }}">
                                            <title>Tepat waktu: {{ $punctuality['on_time'] }} tugas</title>
                                        </circle>
                                    @endif
                                    <text x="50" y="50" class="donut-pct">{{ $punctuality['pct'] }}%</text>
                                    <text x="50" y="64" class="donut-sub">tepat waktu</text>
                                </svg>
                                <ul class="list-unstyled small mb-0 d-grid gap-2">
                                    <li><span class="legend-dot bg-success"></span> Tepat waktu <strong>{{ $punctuality['on_time'] }}</strong></li>
                                    <li><span class="legend-dot bg-danger"></span> Terlambat <strong>{{ $punctuality['late'] }}</strong></li>
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ 3. Per mata kuliah ============ --}}
        <div class="card border-0" data-testid="per-course">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-journal-bookmark text-primary"></i> Per Mata Kuliah</h2>
                    <div class="d-flex flex-wrap gap-3 small text-secondary">
                        <span><span class="legend-dot bg-success"></span> Selesai</span>
                        <span><span class="legend-dot bg-info"></span> Berjalan</span>
                        <span><span class="legend-dot bg-danger"></span> Terlambat</span>
                    </div>
                </div>

                @php $maxCourse = max(1, $courses->max('total')); @endphp
                <div class="d-grid gap-3">
                    @foreach ($courses as $course)
                        <div>
                            <div class="d-flex flex-wrap justify-content-between small mb-1 column-gap-2">
                                <span class="fw-semibold text-truncate">{{ $course['name'] }}</span>
                                <span class="text-secondary text-nowrap">
                                    {{ $course['done'] }} selesai · {{ $course['active'] }} berjalan
                                    @if ($course['overdue'])
                                        · <span class="text-danger-emphasis fw-semibold">{{ $course['overdue'] }} terlambat</span>
                                    @endif
                                </span>
                            </div>
                            <div class="course-bar" style="width: {{ round($course['total'] / $maxCourse * 100) }}%">
                                @foreach (['done' => ['success', 'selesai'], 'active' => ['info', 'berjalan'], 'overdue' => ['danger', 'terlambat']] as $key => [$color, $word])
                                    @if ($course[$key])
                                        <span class="bg-{{ $color }}" style="flex-grow: {{ $course[$key] }}" title="{{ $course['name'] }}: {{ $course[$key] }} {{ $word }}"></span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</x-app-layout>
