{{--
    Kartu satu tugas. Dipakai di Daftar Tugas dan Dashboard.
    Variabel: $task, $compact (opsional, true = tanpa tombol Edit/Hapus)
--}}
@php
    $compact = $compact ?? false;
    $grid = $grid ?? false;   // true = dipakai di dalam grid (.row), kartu setinggi kolom
    $hint = match ($task->status) {
        'selesai'   => $task->finished_on_time ? 'Diselesaikan tepat waktu' : 'Diselesaikan setelah deadline',
        'terlambat' => 'Lewat batas waktu',
        'segera'    => 'Segera kumpulkan',
        default     => 'Tugas aktif berjalan',
    };
@endphp

<div class="card border-0 border-start border-4 border-{{ $task->status_style['color'] }} {{ $grid ? 'h-100' : 'mb-2' }} {{ $task->is_done ? 'opacity-75' : '' }}">
    <div class="card-body py-3">
        <div class="d-flex gap-3">
            {{-- Tombol cepat tandai selesai (Aturan #3) --}}
            <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-link p-0 fs-4 lh-1 {{ $task->is_done ? 'text-success' : 'text-secondary' }}"
                        title="{{ $task->is_done ? 'Batalkan selesai' : 'Tandai selesai' }}">
                    <i class="bi {{ $task->is_done ? 'bi-check-square-fill' : 'bi-square' }}"></i>
                </button>
            </form>

            <div class="flex-grow-1 min-w-0">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <a href="{{ route('tasks.show', $task) }}" title="Lihat detail & sumber belajar"
                       class="fw-semibold text-break text-reset text-decoration-none {{ $task->is_done ? 'text-decoration-line-through text-secondary' : '' }}">
                        {{ $task->title }}
                    </a>
                    <x-status-badge :task="$task" class="flex-shrink-0" />
                </div>

                <span class="badge rounded-pill text-bg-light text-primary border">{{ $task->course->name }}</span>

                <div class="small text-secondary mt-1">
                    <i class="bi bi-calendar-event"></i>
                    {{ $task->deadline->translatedFormat('l, d M Y · H:i') }}
                    @if (($task->steps_count ?? 0) > 0)
                        <span class="ms-2 text-nowrap" title="Langkah selesai" data-testid="step-count">
                            <i class="bi bi-diagram-3"></i> {{ $task->steps_done_count }}/{{ $task->steps_count }} langkah
                        </span>
                    @endif
                    @if (($task->attachments_count ?? 0) > 0)
                        <span class="ms-2 text-nowrap" title="Lampiran" data-testid="attachment-count">
                            <i class="bi bi-paperclip"></i> {{ $task->attachments_count }} lampiran
                        </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                    <span class="small text-{{ $task->status_style['color'] }}-emphasis">
                        <i class="bi {{ $task->status_style['icon'] }}"></i> {{ $hint }}
                    </span>

                    @unless ($compact)
                        <div class="d-flex gap-1 ms-auto text-nowrap">
                            <a href="{{ route('tasks.edit', $task) }}" class="btn btn-sm btn-light">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <button type="button" class="btn btn-sm btn-light text-danger"
                                    data-confirm-delete
                                    data-action="{{ route('tasks.destroy', $task) }}"
                                    data-message="Tugas &quot;{{ $task->title }}&quot; akan dihapus permanen.">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>
                    @endunless
                </div>
            </div>
        </div>
    </div>
</div>
