<x-app-layout>
    <x-slot name="title">Profil</x-slot>

    @php
        $shareText = "Saya sudah menyelesaikan {$stats['done']} dari {$stats['total']} tugas kuliah "
            . "({$stats['on_time_pct']}% tepat waktu) di TaskMate Campus 🎓";
    @endphp

    {{-- Laptop: 2 kolom (kiri = identitas & statistik, kanan = pengaturan) · HP/tablet: 1 kolom --}}
    <div class="row g-3 g-lg-4">
    <div class="col-lg-6">

    {{-- ============ Kartu mahasiswa ============ --}}
    <div class="card border-0 mb-3">
        <div class="card-body">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="position-relative flex-shrink-0">
                    <div class="brand-mark rounded-circle" style="width:4rem;height:4rem;font-size:1.4rem;">{{ $user->initials }}</div>
                    <span class="position-absolute bottom-0 end-0 bg-success text-white rounded-circle border border-2 border-white d-flex align-items-center justify-content-center"
                          style="width:1.35rem;height:1.35rem;font-size:.7rem;" title="Akun aktif">
                        <i class="bi bi-check-lg"></i>
                    </span>
                </div>
                <div class="min-w-0">
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle mb-1">
                        <i class="bi bi-circle-fill" style="font-size:.45rem;vertical-align:middle;"></i> Aktif · {{ $semester }}
                    </span>
                    <div class="fw-bold fs-5 lh-sm text-break">{{ $user->name }}</div>
                    <div class="small text-secondary">NIM: {{ $user->nim ?? '—' }}</div>
                    <div class="small">{{ $user->prodi ?? 'Program studi belum diisi' }}</div>
                    <div class="small text-secondary">UIN Sunan Gunung Djati Bandung</div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('profile.edit') }}" class="btn btn-light border flex-grow-1">
                    <i class="bi bi-pencil-square me-1"></i> Edit Info Mahasiswa
                </a>
                <button type="button" class="btn btn-light border" title="Bagikan progres" data-share-text="{{ $shareText }}">
                    <i class="bi bi-share"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- ============ Statistik + banner terlambat ============ --}}
    @include('partials.task-stats')
    @include('partials.overdue-banner')

    {{-- ============ Mata kuliah aktif ============ --}}
    <div class="card border-0 mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-semibold mb-0"><i class="bi bi-mortarboard text-primary me-1"></i> Mata Kuliah Aktif</h2>
                <a href="{{ route('courses.index') }}" class="small fw-semibold text-decoration-none">{{ $courses->count() }} Mata Kuliah</a>
            </div>
            <div class="small text-secondary mb-2">
                {{ $user->semester ? 'Semester ' . $user->semester . ' · ' : '' }}Rencana Studi Mahasiswa
            </div>
            <div class="d-flex flex-column align-items-start gap-2">
                @forelse ($courses as $course)
                    <a href="{{ route('tasks.index', ['course' => $course->id]) }}"
                       class="badge rounded-pill bg-primary-subtle text-primary-emphasis text-decoration-none fw-medium py-2 px-3">
                        <i class="bi bi-book me-1"></i> {{ $course->name }}
                    </a>
                @empty
                    <a href="{{ route('courses.index') }}" class="small">+ Tambah mata kuliah</a>
                @endforelse
            </div>
        </div>
    </div>

    </div>{{-- /kolom kiri --}}
    <div class="col-lg-6">

    {{-- ============ Pengaturan Aplikasi ============ --}}
    <section id="pengaturan" class="card border-0 mb-3">
        <div class="card-body">
            <h2 class="h6 fw-semibold mb-3"><i class="bi bi-sliders text-primary me-1"></i> Pengaturan Aplikasi</h2>

            {{-- data-autosubmit: form otomatis tersimpan setiap ada perubahan (lihat resources/js/app.js) --}}
            <form method="POST" action="{{ route('settings.update') }}" data-autosubmit>
                @csrf
                @method('PATCH')

                @php
                    $row = 'd-flex align-items-center gap-2 py-2';
                    $iconBox = 'rounded-3 bg-body-tertiary d-flex align-items-center justify-content-center flex-shrink-0';
                @endphp

                {{-- Pengurutan default --}}
                <div class="{{ $row }}">
                    <div class="{{ $iconBox }}" style="width:2.2rem;height:2.2rem;"><i class="bi bi-sort-down"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <label for="task_sort" class="fw-medium d-block">Pengurutan Default</label>
                        <div class="small text-secondary">Prioritas tampilan tugas</div>
                    </div>
                    <select id="task_sort" name="task_sort" class="form-select form-select-sm flex-shrink-0" style="width:auto;max-width:8.75rem;">
                        @foreach (\App\Models\User::SORT_OPTIONS as $value => $label)
                            <option value="{{ $value }}" @selected($user->task_sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Ringkasan dashboard --}}
                <div class="{{ $row }}">
                    <div class="{{ $iconBox }}" style="width:2.2rem;height:2.2rem;"><i class="bi bi-grid-1x2"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <label for="show_summary" class="fw-medium d-block">Ringkasan Dashboard</label>
                        <div class="small text-secondary">Tampilkan kartu statistik di beranda</div>
                    </div>
                    <div class="form-check form-switch fs-5 mb-0">
                        <input type="hidden" name="show_summary" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="show_summary" name="show_summary" value="1" @checked($user->show_summary)>
                    </div>
                </div>

                {{-- Pengingat deadline --}}
                <div class="{{ $row }}">
                    <div class="{{ $iconBox }}" style="width:2.2rem;height:2.2rem;"><i class="bi bi-bell"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <label for="reminder_days" class="fw-medium d-block">Pengingat Deadline</label>
                        <div class="small text-secondary">Mulai diingatkan sebelum deadline</div>
                    </div>
                    <select id="reminder_days" name="reminder_days" class="form-select form-select-sm flex-shrink-0" style="width:auto;max-width:8.75rem;">
                        @foreach ([1, 2, 3] as $days)
                            <option value="{{ $days }}" @selected($user->reminder_days === $days)>H-{{ $days }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Pop-up pengingat --}}
                <div class="{{ $row }}">
                    <div class="{{ $iconBox }}" style="width:2.2rem;height:2.2rem;"><i class="bi bi-chat-square-dots"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <label for="reminder_popup" class="fw-medium d-block">Pop-up Pengingat</label>
                        <div class="small text-secondary">Tampil sekali setelah login</div>
                    </div>
                    <div class="form-check form-switch fs-5 mb-0">
                        <input type="hidden" name="reminder_popup" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="reminder_popup" name="reminder_popup" value="1" @checked($user->reminder_popup)>
                    </div>
                </div>

                {{-- Bahasa (informasi saja) --}}
                <div class="{{ $row }}">
                    <div class="{{ $iconBox }}" style="width:2.2rem;height:2.2rem;"><i class="bi bi-translate"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-medium">Bahasa Tampilan</div>
                        <div class="small text-secondary">Lokalisasi istilah antarmuka</div>
                    </div>
                    <span class="badge text-bg-light border fw-medium py-2">Bahasa Indonesia</span>
                </div>

                {{-- Mode tampilan --}}
                <div class="{{ $row }}">
                    <div class="{{ $iconBox }}" style="width:2.2rem;height:2.2rem;"><i class="bi bi-circle-half"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <label for="theme" class="fw-medium d-block">Mode Tampilan</label>
                        <div class="small text-secondary">Kenyamanan visual membaca</div>
                    </div>
                    <select id="theme" name="theme" class="form-select form-select-sm flex-shrink-0" style="width:auto;max-width:8.75rem;">
                        @foreach (\App\Models\User::THEME_OPTIONS as $value => $label)
                            <option value="{{ $value }}" @selected($user->theme === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <noscript><button type="submit" class="btn btn-primary btn-sm mt-2">Simpan Pengaturan</button></noscript>
                <x-input-error :messages="$errors->all()" class="mt-2" />
            </form>
        </div>
    </section>

    {{-- ============ Pengingat WhatsApp ============ --}}
    @php $waErrors = $errors->whatsapp; @endphp
    <section id="whatsapp" class="card border-0 mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <h2 class="h6 fw-semibold mb-0"><i class="bi bi-whatsapp text-success me-1"></i> Pengingat WhatsApp</h2>
                @if ($user->whatsapp_reminder)
                    <span class="badge rounded-pill text-bg-success" data-testid="wa-status">Aktif</span>
                @else
                    <span class="badge rounded-pill text-bg-light border text-secondary" data-testid="wa-status">Nonaktif</span>
                @endif
            </div>
            <p class="small text-secondary mb-3">
                Satu pesan ringkasan berisi tugas yang belum selesai, dikirim pada hari yang kamu pilih
                sebelum deadline. Tugas yang sudah selesai tidak diingatkan.
            </p>

            <form method="POST" action="{{ route('whatsapp.update') }}">
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label for="whatsapp_number" class="form-label small fw-medium">Nomor WhatsApp</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-phone"></i></span>
                        <input id="whatsapp_number" type="tel" name="whatsapp_number" inputmode="tel" maxlength="20"
                               value="{{ $waErrors->any() ? old('whatsapp_number') : $user->whatsapp_local }}"
                               placeholder="081234567890" autocomplete="tel"
                               class="form-control {{ $waErrors->has('whatsapp_number') ? 'is-invalid' : '' }}">
                    </div>
                    <x-input-error :messages="$waErrors->get('whatsapp_number')" />
                </div>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="flex-grow-1">
                        <label for="whatsapp_hour" class="small fw-medium d-block">Jam Kirim</label>
                        <div class="small text-secondary">Waktu Indonesia Barat (WIB)</div>
                    </div>
                    <select id="whatsapp_hour" name="whatsapp_hour" class="form-select form-select-sm" style="width:auto;">
                        @foreach (range(0, 23) as $hour)
                            <option value="{{ $hour }}" @selected((int) ($waErrors->any() ? old('whatsapp_hour') : $user->whatsapp_hour) === $hour)>
                                {{ sprintf('%02d.00', $hour) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <x-input-error :messages="$waErrors->get('whatsapp_hour')" />

                @php
                    $checkedDays = $waErrors->any()
                        ? array_map('intval', (array) old('whatsapp_days', []))
                        : $user->whatsapp_days;
                @endphp
                <fieldset class="mb-3">
                    <legend class="small fw-medium mb-1 fs-6">Ingatkan saya pada</legend>
                    <div class="d-flex flex-wrap gap-2" data-testid="wa-days">
                        @foreach (\App\Models\User::WHATSAPP_DAY_OPTIONS as $day => $label)
                            <input type="checkbox" class="btn-check" name="whatsapp_days[]" value="{{ $day }}"
                                   id="whatsapp_day_{{ $day }}" autocomplete="off" @checked(in_array($day, $checkedDays, true))>
                            <label class="btn btn-sm btn-outline-success" for="whatsapp_day_{{ $day }}">{{ $label }}</label>
                        @endforeach
                    </div>
                    <div class="form-text">
                        Hari-H hanya dikirim jika deadline belum lewat saat jam kirim. Pilih jam pagi jika memakai Hari-H.
                    </div>
                    <x-input-error :messages="$waErrors->get('whatsapp_days')" />
                    <x-input-error :messages="collect($waErrors->get('whatsapp_days.*'))->flatten()->all()" />
                </fieldset>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="flex-grow-1">
                        <label for="whatsapp_reminder" class="small fw-medium d-block">Kirim Pengingat ke WhatsApp</label>
                        <div class="small text-secondary">Bisa dimatikan kapan saja</div>
                    </div>
                    <div class="form-check form-switch fs-5 mb-0">
                        <input type="hidden" name="whatsapp_reminder" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="whatsapp_reminder" name="whatsapp_reminder" value="1"
                               @checked($waErrors->any() ? old('whatsapp_reminder') : $user->whatsapp_reminder)>
                    </div>
                </div>

                <button type="submit" class="btn btn-success btn-sm w-100">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Pengaturan WhatsApp
                </button>
            </form>

            {{-- Form terpisah (form tidak boleh bersarang di dalam form lain) --}}
            <form method="POST" action="{{ route('whatsapp.test') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-outline-success btn-sm w-100" @disabled(! $user->whatsapp_number)
                        @unless ($user->whatsapp_number) title="Simpan nomor WhatsApp dulu" @endunless>
                    <i class="bi bi-send me-1"></i> Kirim Pesan Uji
                </button>
            </form>

            <p class="small text-secondary mt-2 mb-0">
                <i class="bi bi-shield-lock"></i> Nomormu hanya dipakai untuk mengirim pengingat dan tidak ditampilkan ke orang lain.
            </p>
        </div>
    </section>

    {{-- ============ Keluar ============ --}}
    <form method="POST" action="{{ route('logout') }}" class="mb-3">
        @csrf
        <button type="submit" class="btn btn-light border w-100 py-2 text-danger">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar dari Akun
        </button>
    </form>

    {{-- ============ Tentang aplikasi ============ --}}
    <div class="card border-0 mb-3">
        <div class="card-body text-center p-4">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary-emphasis mb-2" style="width:3rem;height:3rem;font-size:1.4rem;">
                <i class="bi bi-mortarboard"></i>
            </span>
            <h2 class="h6 fw-bold mb-0">
                TaskMate Campus <span class="badge rounded-pill text-bg-light border text-secondary fw-normal">v1.0.0</span>
            </h2>
            <div class="small text-primary-emphasis fw-semibold mb-2">UIN SGD Bandung Edition</div>
            <p class="small text-secondary mb-3">
                Sistem Manajemen Tugas Mandiri Mahasiswa UIN Sunan Gunung Djati Bandung.
                Membantu disiplin belajar tanpa terlambat deadline.
            </p>
            <hr>
            <p class="text-secondary mb-0" style="font-size:.75rem;">
                © {{ date('Y') }} Kelompok 5 · Computational Thinking · UIN SGD Bandung<br>
                Fhatan Rafsya Indarto · Khaira Hanifah Ramadhina · M. Faris Adam Sumakerti Al-Hakim
            </p>
        </div>
    </div>
    </div>{{-- /kolom kanan --}}
    </div>{{-- /.row --}}
</x-app-layout>
