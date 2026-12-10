{{-- Statistik --}}
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 fw-semibold mb-0"><i class="bi bi-bar-chart text-primary"></i> Statistik Tugas</h2>
    <span class="badge rounded-pill text-bg-light border">Semester Berjalan</span>
</div>

<div class="card border-0 bg-primary text-white mb-2">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="small text-white-50 text-uppercase fw-semibold">Total Tugas Tercatat</div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="display-5 fw-bold">{{ $stats['total'] }}</span>
                <span class="text-white-50">Tugas Akademik</span>
            </div>
            <div class="small text-white-50">{{ $stats['done_pct'] }}% sudah diselesaikan</div>
        </div>
        <i class="bi bi-clipboard-check" style="font-size:2.75rem;opacity:.5;"></i>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6">
        <div class="card border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between small text-secondary fw-semibold text-uppercase">
                    Tepat Waktu <i class="bi bi-check-circle text-success"></i>
                </div>
                <div class="fs-3 fw-bold">{{ $stats['on_time'] }} <span class="fs-6 text-secondary fw-normal">({{ $stats['on_time_pct'] }}%)</span></div>
                <div class="progress" style="height:6px;" role="progressbar" aria-valuenow="{{ $stats['on_time_pct'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-success" style="width: {{ $stats['on_time_pct'] }}%"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6">
        <div class="card border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between small text-secondary fw-semibold text-uppercase">
                    Aktif / Berjalan <i class="bi bi-hourglass-split text-info"></i>
                </div>
                <div class="fs-3 fw-bold">{{ $stats['active'] }} <span class="fs-6 text-secondary fw-normal">Tugas</span></div>
                <div class="small text-warning-emphasis">
                    <i class="bi bi-alarm"></i> {{ $stats['soon'] }} mendekati deadline
                </div>
            </div>
        </div>
    </div>
</div>
