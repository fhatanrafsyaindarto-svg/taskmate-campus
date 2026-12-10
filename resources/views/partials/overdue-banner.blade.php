{{-- Banner tugas terlambat (Aturan #4) --}}
@if ($stats['overdue'] > 0)
    <div class="alert alert-danger d-flex align-items-center gap-3 mb-3">
        <i class="bi bi-exclamation-triangle-fill fs-3"></i>
        <div class="flex-grow-1 min-w-0">
            <div class="fw-semibold">{{ $stats['overdue'] }} Tugas Terlambat</div>
            <div class="small text-truncate">{{ $stats['overdue_tasks']->pluck('title')->implode(', ') }}</div>
        </div>
        <a href="{{ route('tasks.index', ['status' => 'terlambat']) }}" class="btn btn-sm btn-danger flex-shrink-0">Perlu Cek</a>
    </div>
@endif
