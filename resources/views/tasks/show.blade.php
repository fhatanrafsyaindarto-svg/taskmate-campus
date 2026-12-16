<x-app-layout>
    <x-slot name="title">Detail Tugas</x-slot>

    <div class="form-narrow">
        <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-light mb-3">
            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Tugas
        </a>

        {{-- ============ Info tugas ============ --}}
        <div class="card border-0 border-start border-4 border-{{ $task->status_style['color'] }} mb-3">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="badge rounded-pill text-bg-light text-primary border">{{ $task->course->name }}</span>
                    <span class="small text-secondary">#TM-{{ str_pad($task->id, 3, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h1 class="h5 fw-bold mb-1 text-break {{ $task->is_done ? 'text-decoration-line-through text-secondary' : '' }}">
                        {{ $task->title }}
                    </h1>
                    <x-status-badge :task="$task" class="flex-shrink-0" />
                </div>

                <div class="small text-secondary mb-3">
                    <i class="bi bi-calendar-event"></i>
                    Deadline: {{ $task->deadline->translatedFormat('l, d F Y · H:i') }} WIB
                </div>

                @if ($task->description)
                    <div class="bg-light rounded p-3 small mb-3 text-break">{!! nl2br(e($task->description)) !!}</div>
                @endif

                @if ($task->attachments->isNotEmpty())
                    <div class="small fw-semibold mb-1"><i class="bi bi-paperclip"></i> Lampiran</div>
                    <ul class="list-group mb-3" data-testid="attachment-list">
                        @foreach ($task->attachments as $attachment)
                            <li class="list-group-item d-flex align-items-center gap-2 py-2">
                                <i class="bi {{ $attachment->icon }} fs-5"></i>
                                <a href="{{ route('attachments.show', $attachment) }}" target="_blank" rel="noopener"
                                   class="flex-grow-1 text-truncate small fw-semibold">{{ $attachment->original_name }}</a>
                                <span class="small text-secondary text-nowrap">{{ $attachment->readable_size }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="d-flex flex-wrap gap-2">
                    {{-- Tombol cepat tandai selesai (Aturan #3) --}}
                    <form method="POST" action="{{ route('tasks.toggle', $task) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm {{ $task->is_done ? 'btn-light' : 'btn-success' }}">
                            <i class="bi {{ $task->is_done ? 'bi-arrow-counterclockwise' : 'bi-check2-circle' }}"></i>
                            {{ $task->is_done ? 'Batalkan Selesai' : 'Tandai Selesai' }}
                        </button>
                    </form>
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
            </div>
        </div>

        {{-- ============ Rekomendasi Sumber Belajar ============ --}}
        <div class="card border-0" id="sumber-belajar">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1"><i class="bi bi-book text-primary"></i> Sumber Belajar yang Disarankan</h2>
                <p class="small text-secondary mb-3">
                    Kata kunci diambil otomatis dari judul tugas. Ganti jika hasilnya kurang pas.
                </p>

                <form method="GET" action="{{ route('tasks.show', $task) }}#sumber-belajar" class="d-flex gap-2 mb-3">
                    <label for="q" class="visually-hidden">Kata kunci</label>
                    <input id="q" type="search" name="q" value="{{ $keyword }}" maxlength="150"
                           class="form-control form-control-sm" placeholder="Kata kunci pencarian">
                    <button type="submit" class="btn btn-sm btn-primary text-nowrap">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </form>

                @if ($keyword !== $autoKeyword)
                    <a href="{{ route('tasks.show', $task) }}#sumber-belajar" class="small d-inline-block mb-3">
                        <i class="bi bi-arrow-counterclockwise"></i> Kembali ke kata kunci otomatis: "{{ $autoKeyword }}"
                    </a>
                @endif

                <div class="list-group" data-testid="learning-sources">
                    @foreach ($sources as $source)
                        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer"
                           class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-2">
                            <i class="bi {{ $source['icon'] }} fs-4 text-{{ $source['color'] }}"></i>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold small">{{ $source['name'] }}</div>
                                <div class="small text-secondary">{{ $source['about'] }}</div>
                            </div>
                            <i class="bi bi-box-arrow-up-right text-secondary"></i>
                        </a>
                    @endforeach
                </div>

                <p class="small text-secondary mt-3 mb-0">
                    <i class="bi bi-info-circle"></i>
                    Tautan membuka hasil pencarian di situs aslinya. Selalu cek kembali sumbernya dan cantumkan di daftar pustaka.
                </p>
            </div>
        </div>
    </div>
</x-app-layout>
