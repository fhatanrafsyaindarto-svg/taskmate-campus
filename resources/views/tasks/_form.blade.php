{{--
    Form tugas yang DIPAKAI BERSAMA oleh halaman Tambah dan Edit.
    Variabel: $task (Task baru atau yang diedit), $courses (mata kuliah milik user)
--}}
<div class="mb-3">
    <div class="d-flex justify-content-between">
        <label for="title" class="form-label">Nama Tugas <span class="text-danger">*</span></label>
        <span class="small text-secondary"><span id="titleCount">{{ mb_strlen(old('title', $task->title ?? '')) }}</span>/100</span>
    </div>
    <input id="title" type="text" name="title" maxlength="100"
           value="{{ old('title', $task->title) }}"
           oninput="document.getElementById('titleCount').textContent = this.value.length"
           class="form-control @error('title') is-invalid @enderror"
           placeholder="Contoh: Tugas Algoritma Pemrograman Bab 3" required autofocus>
    <x-input-error :messages="$errors->get('title')" />
    <div class="form-text">Gunakan judul yang ringkas dan jelas agar mudah dicari.</div>
</div>

<div class="mb-3">
    <div class="d-flex justify-content-between">
        <label for="course_id" class="form-label">Mata Kuliah <span class="text-danger">*</span></label>
        <a href="{{ route('courses.index') }}" class="small"><i class="bi bi-plus-circle"></i> Kelola mata kuliah</a>
    </div>
    <select id="course_id" name="course_id" data-course-select
            class="form-select @error('course_id') is-invalid @enderror" required>
        <option value="">Pilih mata kuliah…</option>
        @foreach ($courses as $course)
            <option value="{{ $course->id }}" @selected(old('course_id', $task->course_id) == $course->id)>{{ $course->name }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('course_id')" />

    @if ($courses->isNotEmpty())
        <div class="small text-secondary mt-2 mb-1">Pilihan cepat:</div>
        <div class="d-flex flex-wrap gap-1">
            @foreach ($courses->take(6) as $course)
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill"
                        data-pick-course="{{ $course->id }}" data-target="course_id">{{ $course->name }}</button>
            @endforeach
        </div>
    @endif
</div>

<div class="mb-3">
    <label for="deadline" class="form-label">Tanggal & Waktu Deadline <span class="text-danger">*</span></label>
    <input id="deadline" type="datetime-local" name="deadline"
           value="{{ old('deadline', $task->deadline?->format('Y-m-d\TH:i')) }}"
           class="form-control @error('deadline') is-invalid @enderror" required>
    <x-input-error :messages="$errors->get('deadline')" />
</div>

<div class="mb-3">
    <label for="description" class="form-label">Catatan <span class="text-secondary small">(opsional)</span></label>
    <textarea id="description" name="description" rows="3" maxlength="1000"
              class="form-control @error('description') is-invalid @enderror"
              placeholder="Contoh: dikumpulkan lewat e-Knows, format PDF">{{ old('description', $task->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" />
</div>

<div class="card border bg-light mb-4">
    <div class="card-body py-2">
        <div class="form-check">
            {{-- hidden input: jika checkbox tidak dicentang, tetap terkirim nilai 0 --}}
            <input type="hidden" name="is_done" value="0">
            <input id="is_done" type="checkbox" name="is_done" value="1" class="form-check-input"
                   @checked(old('is_done', $task->is_done))>
            <label for="is_done" class="form-check-label">
                <span class="fw-semibold">Tandai sebagai selesai</span>
                <span class="d-block small text-secondary">Centang jika tugas ini sudah dikumpulkan.</span>
            </label>
        </div>
    </div>
</div>
