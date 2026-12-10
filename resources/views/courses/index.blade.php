<x-app-layout>
    <x-slot name="title">Mata Kuliah</x-slot>

    <x-slot name="header">
        <h1 class="h5 fw-bold mb-0"><i class="bi bi-journal-bookmark text-primary me-1"></i> Mata Kuliah Aktif</h1>
        <p class="small text-secondary mb-0">Daftar mata kuliah yang kamu ambil semester ini.</p>
    </x-slot>

    {{-- Laptop: form di kiri, daftar di kanan · HP/tablet: bertumpuk --}}
    <div class="row g-3 g-lg-4 align-items-start">
    <div class="col-lg-4">

    {{-- Form tambah --}}
    <div class="card border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('courses.store') }}">
                @csrf
                <label for="name" class="form-label fw-semibold">Tambah Mata Kuliah</label>
                <div class="input-group">
                    <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="100"
                           class="form-control @error('name') is-invalid @enderror"
                           placeholder="Contoh: Struktur Data" required>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah</button>
                </div>
                <x-input-error :messages="$errors->get('name')" />
            </form>
        </div>
    </div>

    </div>
    <div class="col-lg-8">

    {{-- Daftar --}}
    <div class="card border-0">
        <ul class="list-group list-group-flush">
            @forelse ($courses as $course)
                <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                    <div>
                        <div class="fw-semibold"><i class="bi bi-book text-primary me-1"></i> {{ $course->name }}</div>
                        <div class="small text-secondary">{{ $course->tasks_count }} tugas</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light text-danger"
                            data-confirm-delete
                            data-action="{{ route('courses.destroy', $course) }}"
                            data-message="Mata kuliah &quot;{{ $course->name }}&quot;{{ $course->tasks_count ? ' beserta ' . $course->tasks_count . ' tugas di dalamnya' : '' }} akan dihapus permanen.">
                        <i class="bi bi-trash"></i>
                    </button>
                </li>
            @empty
                <li class="list-group-item text-center text-secondary py-5">
                    <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                    Belum ada mata kuliah. Tambahkan lewat form Tambah Mata Kuliah.
                </li>
            @endforelse
        </ul>
    </div>
    </div>
    </div>{{-- /.row --}}
</x-app-layout>
