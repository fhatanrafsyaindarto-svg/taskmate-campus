<x-app-layout>
    <x-slot name="title">Tambah Tugas</x-slot>

    <div class="card border-0 form-narrow">
        <div class="card-body p-4">
            <span class="badge rounded-pill text-bg-light text-primary mb-2"><i class="bi bi-plus-circle"></i> Tugas Baru</span>
            <h1 class="h5 fw-bold mb-1">Tambah Tugas Baru</h1>
            <p class="small text-secondary mb-4">Isi data tugas kuliah dan tanggal deadline pengumpulan dengan benar.</p>

            @if ($courses->isEmpty())
                <div class="alert alert-warning small">
                    <i class="bi bi-info-circle me-1"></i>
                    Kamu belum punya mata kuliah. <a href="{{ route('courses.index') }}" class="alert-link">Tambahkan mata kuliah dulu</a>, lalu kembali ke sini.
                </div>
            @endif

            <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data">
                @csrf
                @include('tasks._form')

                <button type="submit" class="btn btn-primary w-100 py-2 mb-2">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Tugas
                </button>
                <a href="{{ route('tasks.index') }}" class="btn btn-light w-100">Batal</a>
            </form>
        </div>
    </div>
</x-app-layout>
