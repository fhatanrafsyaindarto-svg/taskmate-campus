{{-- Banner tugas terlambat (Aturan #4) --}}
@if ($stats['overdue'] > 0)
    <div class="overdue-banner d-flex align-items-center gap-3 mb-3" role="alert">
        <span class="overdue-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
        <div class="flex-grow-1 min-w-0">
            <div class="fw-bold">{{ $stats['overdue'] }} Tugas Terlambat</div>
            <div class="small text-truncate opacity-75">{{ $stats['overdue_tasks']->pluck('title')->implode(', ') }}</div>
        </div>
        <a href="{{ route('tasks.index', ['status' => 'terlambat']) }}" class="btn btn-sm btn-light flex-shrink-0 fw-semibold">Perlu Cek</a>
    </div>
@endif
