<x-app-layout>
    <x-slot name="title">Edit Tugas</x-slot>

    <div class="card border-0 form-narrow">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge rounded-pill text-bg-light text-primary"><i class="bi bi-pencil-square"></i> Mode Edit</span>
                <span class="small text-secondary">#TM-{{ str_pad($task->id, 3, '0', STR_PAD_LEFT) }}</span>
            </div>
            <h1 class="h5 fw-bold mb-1">Edit Data Tugas</h1>
            <p class="small text-secondary mb-4">
                Perbarui detail tugas atau sesuaikan tanggal deadline.<br>
                <i class="bi bi-clock-history"></i> Terakhir diubah: {{ $task->updated_at->translatedFormat('l, d F Y · H:i') }} WIB
            </p>

            <form method="POST" action="{{ route('tasks.update', $task) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('tasks._form')

                <button type="submit" class="btn btn-primary w-100 py-2 mb-2">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                </button>
                <a href="{{ route('tasks.index') }}" class="btn btn-light w-100 mb-3">
                    <i class="bi bi-arrow-left"></i> Batal / Kembali
                </a>
            </form>

            <button type="button" class="btn btn-outline-danger w-100"
                    data-confirm-delete
                    data-action="{{ route('tasks.destroy', $task) }}"
                    data-message="Tugas &quot;{{ $task->title }}&quot; akan dihapus permanen.">
                <i class="bi bi-trash me-1"></i> Hapus Tugas Ini
            </button>
        </div>
    </div>
</x-app-layout>
