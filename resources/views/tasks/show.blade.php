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

        {{-- ============ Pecah Tugas (checklist langkah / dekomposisi) ============ --}}
        @php
            $steps = $task->steps;
            $stepsDone = $steps->where('is_done', true)->count();
            $stepsPct = $steps->count() ? (int) round($stepsDone / $steps->count() * 100) : 0;
        @endphp
        <div class="card border-0 mb-3" id="pecah-tugas">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-diagram-3 text-primary"></i> Pecah Tugas</h2>
                    @if ($steps->isNotEmpty())
                        <span class="small fw-semibold text-secondary" data-testid="step-progress">{{ $stepsDone }}/{{ $steps->count() }} langkah</span>
                    @endif
                </div>
                <p class="small text-secondary mb-3">
                    Tugas besar terasa ringan jika dipecah menjadi langkah kecil (dekomposisi).
                </p>

                @if ($steps->isNotEmpty())
                    <div class="progress mb-3" role="progressbar" aria-label="Progres langkah" aria-valuenow="{{ $stepsPct }}" aria-valuemin="0" aria-valuemax="100" style="height:.5rem;">
                        <div class="progress-bar bg-success" style="width: {{ $stepsPct }}%"></div>
                    </div>

                    <ul class="list-group mb-3" data-testid="step-list">
                        @foreach ($steps as $step)
                            <li class="list-group-item d-flex align-items-center gap-2 py-2">
                                <form method="POST" action="{{ route('steps.toggle', $step) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-link p-0 fs-5 lh-1 {{ $step->is_done ? 'text-success' : 'text-secondary' }}"
                                            title="{{ $step->is_done ? 'Batalkan' : 'Tandai selesai' }}">
                                        <i class="bi {{ $step->is_done ? 'bi-check-circle-fill' : 'bi-circle' }}"></i>
                                    </button>
                                </form>
                                <span class="flex-grow-1 small text-break {{ $step->is_done ? 'text-decoration-line-through text-secondary' : 'fw-medium' }}">{{ $step->title }}</span>
                                <form method="POST" action="{{ route('steps.destroy', $step) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-link text-secondary p-0" title="Hapus langkah" aria-label="Hapus langkah {{ $step->title }}">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>

                    @if ($stepsDone === $steps->count() && ! $task->is_done)
                        <div class="alert alert-success small py-2 d-flex flex-wrap align-items-center gap-2" data-testid="steps-complete">
                            <i class="bi bi-stars"></i> Semua langkah selesai! Sudah dikumpulkan?
                            <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="ms-auto">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> Tandai Tugas Selesai</button>
                            </form>
                        </div>
                    @endif
                @endif

                @if ($steps->count() < \App\Models\TaskStep::MAX_PER_TASK)
                    <form method="POST" action="{{ route('steps.store', $task) }}" class="d-flex gap-2">
                        @csrf
                        <label for="step-title" class="visually-hidden">Langkah baru</label>
                        <input id="step-title" type="text" name="title" maxlength="150" required
                               class="form-control form-control-sm @error('title', 'steps') is-invalid @enderror"
                               placeholder="Tambah langkah, mis. Cari 3 jurnal">
                        <button type="submit" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-plus-lg"></i> Tambah</button>
                    </form>
                    @error('title', 'steps')
                        <div class="small text-danger mt-1">{{ $message }}</div>
                    @enderror
                @endif

                @if ($steps->isEmpty())
                    <form method="POST" action="{{ route('steps.template', $task) }}" class="mt-2">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light">
                            <i class="bi bi-magic"></i> Pakai langkah standar
                        </button>
                        <span class="small text-secondary ms-1">Pahami soal → referensi → kerangka → kerjakan → cek → kumpulkan</span>
                    </form>
                @endif
            </div>
        </div>

        {{-- ============ Pasang alarm di HP (file kalender .ics) ============ --}}
        @if (! $task->is_done && $task->deadline->isFuture())
            <div class="card border-0 mb-3" id="pasang-alarm">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-1"><i class="bi bi-alarm text-primary"></i> Pasang Alarm di HP</h2>
                    <p class="small text-secondary mb-3">
                        Alarm tetap berbunyi walaupun website TaskMate tidak dibuka.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle"><i class="bi bi-bell"></i> H-3 santai</span>
                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-alarm"></i> H-1 waspada</span>
                        <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle"><i class="bi bi-alarm-fill"></i> 3 jam sebelum darurat</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('tasks.alarm', $task) }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-calendar-plus"></i> Unduh Alarm (.ics)
                        </a>
                        <a href="{{ \App\Support\CalendarAlarm::googleUrl($task) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light">
                            <i class="bi bi-google"></i> Tambah ke Google Calendar
                        </a>
                    </div>
                    <p class="small text-secondary mt-3 mb-0">
                        <i class="bi bi-info-circle"></i>
                        <strong>Unduh Alarm</strong> berisi 3 alarm sekaligus: buka filenya lalu pilih aplikasi Kalender (iPhone, Samsung, Outlook, Google Calendar di laptop).
                        Jika HP tidak bisa membukanya, pakai <strong>Tambah ke Google Calendar</strong> (memakai pengingat bawaan Google Calendar).
                    </p>
                </div>
            </div>
        @endif

        {{-- ============ Teks Pengumpulan Tugas (siap salin) ============ --}}
        <div class="card border-0 mb-3" id="teks-pengumpulan">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1"><i class="bi bi-envelope-paper text-primary"></i> Teks Pengumpulan Tugas</h2>
                <p class="small text-secondary mb-3">
                    Kalimat sopan siap tempel di WhatsApp, email, atau kolom komentar e-learning.
                    @if (! $task->is_done && $task->deadline->isPast())
                        <span class="text-danger-emphasis">Tugas ini sudah lewat deadline, jadi teks memuat permohonan maaf.</span>
                    @endif
                </p>

                @unless (auth()->user()->nim)
                    <div class="alert alert-warning small py-2 d-flex align-items-center gap-2" data-testid="nim-missing">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>NIM belum diisi. <a href="{{ route('profile.edit') }}" class="alert-link">Lengkapi di Profil</a> agar teksnya lengkap.</span>
                    </div>
                @endunless

                <div class="btn-group btn-group-sm mb-2" role="group" aria-label="Gaya teks">
                    @foreach (\App\Support\SubmissionMessage::STYLES as $style => $label)
                        <input type="radio" class="btn-check" name="submission_style" id="style-{{ $style }}"
                               value="{{ $style }}" data-submission-style @checked($loop->first)>
                        <label class="btn btn-outline-primary" for="style-{{ $style }}">{{ $label }}</label>
                    @endforeach
                </div>

                @foreach ($submission as $style => $text)
                    <textarea id="submission-{{ $style }}" class="form-control small submission-text {{ $loop->first ? '' : 'd-none' }}"
                              rows="{{ substr_count($text, "\n") + 4 }}" readonly
                              aria-label="Teks pengumpulan gaya {{ \App\Support\SubmissionMessage::STYLES[$style] }}">{{ $text }}</textarea>
                @endforeach

                <button type="button" class="btn btn-sm btn-primary mt-2" data-copy-submission>
                    <i class="bi bi-clipboard"></i> Salin Teks
                </button>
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
